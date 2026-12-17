<?php
/**
 * Endpoint cek status transaksi Midtrans langsung ke API Midtrans.
 * Memungkinkan verifikasi otomatis di localhost tanpa perlu ngrok/webhook publik.
 */
require_once __DIR__ . '/../config/midtrans.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in() || (current_user()['role'] ?? '') !== 'tenant') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Akses ditolak.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Metode tidak diizinkan.']);
    exit;
}

$raw = file_get_contents('php://input');
$body = json_decode($raw ?: '', true);
if (!is_array($body)) $body = $_POST;

$csrf = (string)($body['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
if (!$csrf || !hash_equals($_SESSION['csrf'] ?? '', $csrf)) {
    http_response_code(419);
    echo json_encode(['ok' => false, 'message' => 'Sesi tidak valid.']);
    exit;
}

$u = current_user();
$paymentId = (int)($body['payment_id'] ?? 0);

$st = $pdo->prepare("SELECT p.id FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE p.id = ? AND b.tenant_id = ?");
$st->execute([$paymentId, (int)$u['id']]);
if (!$st->fetch()) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Tagihan tidak ditemukan.']);
    exit;
}

$tx = midtrans_latest_tx($pdo, $paymentId);
if (!$tx) {
    echo json_encode(['ok' => false, 'message' => 'Belum ada transaksi Midtrans untuk tagihan ini.']);
    exit;
}

$url = midtrans_core_api_base() . '/' . rawurlencode($tx['order_id']) . '/status';
$res = midtrans_http_request('GET', $url);

if (!$res['ok']) {
    if (($res['http_code'] ?? 0) === 404) {
        echo json_encode(['ok' => true, 'state' => 'pending', 'message' => 'Transaksi belum dipilih/diselesaikan di halaman Midtrans.']);
        exit;
    }
    echo json_encode(['ok' => false, 'message' => $res['error'] ?: 'Gagal mengecek status ke Midtrans.']);
    exit;
}

$result = midtrans_apply_status($pdo, $tx['order_id'], $res['data']);
echo json_encode($result, JSON_UNESCAPED_UNICODE);
