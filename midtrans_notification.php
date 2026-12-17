<?php
/**
 * Webhook Notification Handler untuk Midtrans (Payment Notification URL).
 * Siap dipakai apabila aplikasi di-hosting atau dijalankan lewat ngrok.
 */
require_once __DIR__ . '/config/midtrans.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data) || empty($data['order_id']) || empty($data['signature_key'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid payload']);
    exit;
}

$orderId = (string)$data['order_id'];
$statusCode = (string)($data['status_code'] ?? '');
$grossAmount = (string)($data['gross_amount'] ?? '');
$expectedSig = hash('sha512', $orderId . $statusCode . $grossAmount . MIDTRANS_SERVER_KEY);

if (!hash_equals($expectedSig, (string)$data['signature_key'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Invalid signature']);
    exit;
}

$result = midtrans_apply_status($pdo, $orderId, $data);
echo json_encode($result, JSON_UNESCAPED_UNICODE);
