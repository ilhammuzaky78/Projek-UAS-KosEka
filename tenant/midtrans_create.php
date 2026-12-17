<?php
/**
 * Endpoint pembuat transaksi Midtrans Snap untuk tagihan penyewa.
 */
require_once __DIR__ . '/../config/midtrans.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in() || (current_user()['role'] ?? '') !== 'tenant') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Akses ditolak.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Metode tidak diizinkan.']);
    exit;
}

$raw = file_get_contents('php://input');
$body = json_decode($raw ?: '', true);
if (!is_array($body)) $body = $_POST;

$csrf = (string)($body['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
if (!$csrf || !hash_equals($_SESSION['csrf'] ?? '', $csrf)) {
    http_response_code(419);
    echo json_encode(['ok' => false, 'error' => 'Sesi tidak valid, muat ulang halaman.']);
    exit;
}

$u = current_user();
$paymentId = (int)($body['payment_id'] ?? 0);

$st = $pdo->prepare("SELECT p.*, b.code bk_code, k.name kos_name, r.name room_name
    FROM payments p
    JOIN bookings b ON b.id = p.booking_id
    JOIN kos k ON k.id = b.kos_id
    JOIN rooms r ON r.id = b.room_id
    WHERE p.id = ? AND b.tenant_id = ?");
$st->execute([$paymentId, (int)$u['id']]);
$p = $st->fetch();

if (!$p) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Tagihan tidak ditemukan.']);
    exit;
}

if ($p['status'] === 'paid') {
    echo json_encode(['ok' => false, 'error' => 'Tagihan ini sudah lunas.']);
    exit;
}

midtrans_ensure_table($pdo);

// Jika sudah ada transaksi pending yang masih aktif, gunakan kembali token/URL yang sama
$existing = midtrans_latest_tx($pdo, $paymentId);
$forceNew = !empty($body['force_new']);
if ($existing && !$forceNew && in_array($existing['transaction_status'], ['created', 'pending'], true) && !empty($existing['snap_token'])) {
    echo json_encode([
        'ok'           => true,
        'order_id'     => $existing['order_id'],
        'snap_token'   => $existing['snap_token'],
        'redirect_url' => $existing['redirect_url'],
        'reused'       => true,
    ]);
    exit;
}

$grossAmount = (int)round((float)$p['amount']);
if ($grossAmount <= 0) {
    echo json_encode(['ok' => false, 'error' => 'Nominal tagihan tidak valid.']);
    exit;
}

$orderId = preg_replace('/[^A-Za-z0-9\-]/', '', $p['invoice_no']) . '-' . time();
$scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$finishUrl = $scheme . '://' . $host . BASE_URL . 'tenant/payment_detail.php?id=' . $paymentId . '&midtrans_check=1';

$itemName = mb_substr($p['kos_name'] . ' - ' . $p['room_name'], 0, 50, 'UTF-8');

$payload = [
    'transaction_details' => [
        'order_id'     => $orderId,
        'gross_amount' => $grossAmount,
    ],
    'item_details' => [[
        'id'       => (string)$p['invoice_no'],
        'price'    => $grossAmount,
        'quantity' => 1,
        'name'     => $itemName,
    ]],
    'customer_details' => [
        'first_name' => $u['name'] ?: 'Penyewa',
        'email'      => $u['email'] ?: 'tenant@example.com',
        'phone'      => $u['phone'] ?: '081234567890',
    ],
    'callbacks' => [
        'finish' => $finishUrl,
    ],
];

$res = midtrans_http_request('POST', midtrans_snap_api_url(), $payload);
if (!$res['ok'] || empty($res['data']['token'])) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => $res['error'] ?: 'Gagal membuat transaksi Midtrans.']);
    exit;
}

$token = (string)$res['data']['token'];
$redirectUrl = (string)($res['data']['redirect_url'] ?? '');

$pdo->prepare("INSERT INTO midtrans_transactions (payment_id, order_id, snap_token, redirect_url, transaction_status, gross_amount, raw_response)
    VALUES (?, ?, ?, ?, 'pending', ?, ?)")
    ->execute([$paymentId, $orderId, $token, $redirectUrl, $grossAmount, $res['raw']]);

log_activity((int)$u['id'], "Penyewa membuat transaksi Midtrans {$orderId} untuk {$p['invoice_no']}");

echo json_encode([
    'ok'           => true,
    'order_id'     => $orderId,
    'snap_token'   => $token,
    'redirect_url' => $redirectUrl,
]);
