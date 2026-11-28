<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/vnpay_helpers.php';

header('Content-Type: application/json; charset=utf-8');

if (!vnpay_request_is_valid($_GET)) {
    http_response_code(400);
    echo json_encode(['RspCode' => '97', 'Message' => 'Invalid signature']);
    exit;
}

$order_id = (int) ($_GET['vnp_TxnRef'] ?? 0);
$order = vnpay_order_matches($conn, $order_id, $_GET);
if (!$order) {
    http_response_code(404);
    echo json_encode(['RspCode' => '01', 'Message' => 'Order not found or invalid']);
    exit;
}

$success = ($_GET['vnp_ResponseCode'] ?? '') === '00'
    && ($_GET['vnp_TransactionStatus'] ?? '') === '00';
if ($success && !vnpay_mark_paid($conn, $order_id, $_GET)) {
    http_response_code(500);
    echo json_encode(['RspCode' => '99', 'Message' => 'Unable to update order']);
    exit;
}

echo json_encode(['RspCode' => '00', 'Message' => 'Confirm success']);
?>
