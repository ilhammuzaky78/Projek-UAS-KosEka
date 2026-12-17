<?php
/**
 * Konfigurasi & helper Midtrans Snap (Sandbox) untuk KosEka.
 * Menggunakan cURL bawaan PHP (tanpa Composer) dan tabel bantu otomatis
 * agar tidak mengubah struktur tabel existing di database.
 */
require_once __DIR__ . '/functions.php';

const MIDTRANS_IS_PRODUCTION = false;
const MIDTRANS_SERVER_KEY    = 'SB-Mid-server-NWgtzDzw~3Ca7fZlxxB3mA.W';
// Opsional: isi Client Key (SB-Mid-client-...) jika ingin tampilan Snap Popup.
// Jika kosong, pembayaran otomatis menggunakan halaman Snap Redirect Midtrans.
const MIDTRANS_CLIENT_KEY    = '';

function midtrans_snap_api_url(): string {
    return MIDTRANS_IS_PRODUCTION
        ? 'https://app.midtrans.com/snap/v1/transactions'
        : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
}

function midtrans_core_api_base(): string {
    return MIDTRANS_IS_PRODUCTION
        ? 'https://api.midtrans.com/v2'
        : 'https://api.sandbox.midtrans.com/v2';
}

function midtrans_snap_js_url(): string {
    return MIDTRANS_IS_PRODUCTION
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js';
}

/**
 * Buat tabel bantu midtrans_transactions secara otomatis jika belum ada.
 */
function midtrans_ensure_table(PDO $pdo): void {
    static $ready = false;
    if ($ready) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS midtrans_transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        payment_id INT NOT NULL,
        order_id VARCHAR(64) NOT NULL UNIQUE,
        snap_token VARCHAR(255) DEFAULT NULL,
        redirect_url VARCHAR(500) DEFAULT NULL,
        transaction_status VARCHAR(40) NOT NULL DEFAULT 'created',
        payment_type VARCHAR(50) DEFAULT NULL,
        gross_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
        raw_response TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_mt_payment (payment_id)
    ) ENGINE=InnoDB");
    $ready = true;
}

/**
 * Helper HTTP request ke API Midtrans menggunakan cURL.
 */
function midtrans_http_request(string $method, string $url, ?array $body = null): array {
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'http_code' => 0, 'error' => 'Ekstensi PHP cURL belum aktif di server.'];
    }
    $ch = curl_init($url);
    $headers = [
        'Accept: application/json',
        'Content-Type: application/json',
        'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':'),
    ];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => false, // kompatibel dengan WAMP/XAMPP localhost
    ]);
    if (strtoupper($method) === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body ?? []));
    }
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);

    if ($raw === false) {
        return ['ok' => false, 'http_code' => $code, 'error' => 'Gagal terhubung ke Midtrans: ' . $err];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return ['ok' => false, 'http_code' => $code, 'error' => 'Respons Midtrans tidak valid (HTTP ' . $code . ').', 'raw' => $raw];
    }
    $ok = ($code >= 200 && $code < 300);
    return [
        'ok'        => $ok,
        'http_code' => $code,
        'data'      => $data,
        'raw'       => $raw,
        'error'     => $ok ? null : ($data['error_messages'][0] ?? $data['status_message'] ?? 'Midtrans mengembalikan HTTP ' . $code),
    ];
}

/**
 * Ambil transaksi Midtrans terbaru untuk sebuah payment_id.
 */
function midtrans_latest_tx(PDO $pdo, int $paymentId): ?array {
    midtrans_ensure_table($pdo);
    $st = $pdo->prepare('SELECT * FROM midtrans_transactions WHERE payment_id = ? ORDER BY id DESC LIMIT 1');
    $st->execute([$paymentId]);
    return $st->fetch() ?: null;
}

/**
 * Sinkronkan status transaksi Midtrans ke tabel payments, bookings, dan rooms.
 */
function midtrans_apply_status(PDO $pdo, string $orderId, array $statusData): array {
    midtrans_ensure_table($pdo);
    $st = $pdo->prepare('SELECT * FROM midtrans_transactions WHERE order_id = ? LIMIT 1');
    $st->execute([$orderId]);
    $tx = $st->fetch();
    if (!$tx) {
        return ['ok' => false, 'message' => 'Transaksi Midtrans tidak ditemukan.'];
    }

    $txStatus = strtolower((string)($statusData['transaction_status'] ?? ''));
    $fraudStatus = strtolower((string)($statusData['fraud_status'] ?? ''));
    $payType = (string)($statusData['payment_type'] ?? ($tx['payment_type'] ?? ''));

    $pdo->prepare('UPDATE midtrans_transactions SET transaction_status=?, payment_type=?, raw_response=? WHERE id=?')
        ->execute([$txStatus ?: $tx['transaction_status'], $payType ?: null, json_encode($statusData), (int)$tx['id']]);

    $paymentId = (int)$tx['payment_id'];
    $stPay = $pdo->prepare("SELECT p.*, b.room_id, b.tenant_id, k.owner_id
        FROM payments p
        JOIN bookings b ON b.id = p.booking_id
        JOIN kos k ON k.id = b.kos_id
        WHERE p.id = ?");
    $stPay->execute([$paymentId]);
    $p = $stPay->fetch();
    if (!$p) {
        return ['ok' => false, 'message' => 'Data tagihan tidak ditemukan.'];
    }

    $isPaid = ($txStatus === 'settlement') || ($txStatus === 'capture' && ($fraudStatus === '' || $fraudStatus === 'accept'));
    $isFailed = in_array($txStatus, ['deny', 'cancel', 'expire', 'failure'], true);

    if ($isPaid) {
        if ($p['status'] !== 'paid') {
            $methodLabel = $payType ? 'Midtrans (' . strtoupper(str_replace('_', ' ', $payType)) . ')' : 'Midtrans Online';
            $pdo->prepare("UPDATE payments SET status='paid', paid_at=NOW(), bank_info=? WHERE id=?")
                ->execute([$methodLabel, $paymentId]);
            $pdo->prepare("UPDATE bookings SET status='active' WHERE id=?")
                ->execute([(int)$p['booking_id']]);
            $pdo->prepare("UPDATE rooms SET status='occupied' WHERE id=?")
                ->execute([(int)$p['room_id']]);
            notify((int)$p['tenant_id'], 'Pembayaran Lunas (Midtrans)', "Pembayaran {$p['invoice_no']} berhasil diverifikasi via {$methodLabel}. Selamat menempati kamar!");
            notify((int)$p['owner_id'], 'Pembayaran Lunas Otomatis', "Tagihan {$p['invoice_no']} telah dibayar lunas melalui {$methodLabel}.");
            log_activity((int)$p['tenant_id'], "Pembayaran {$p['invoice_no']} lunas via {$methodLabel}");
        }
        return ['ok' => true, 'state' => 'paid', 'message' => 'Pembayaran berhasil & lunas! Kamar Anda sekarang aktif.'];
    }

    if ($isFailed) {
        if ($p['status'] !== 'paid') {
            $pdo->prepare("UPDATE payments SET status='failed' WHERE id=?")->execute([$paymentId]);
        }
        return ['ok' => true, 'state' => 'failed', 'message' => 'Transaksi Midtrans dibatalkan atau kedaluwarsa (' . $txStatus . '). Silakan buat pembayaran baru.'];
    }

    return ['ok' => true, 'state' => $txStatus ?: 'pending', 'message' => 'Pembayaran masih menunggu penyelesaian di Midtrans (' . ($txStatus ?: 'pending') . ').'];
}
