<?php
require_once __DIR__ . '/../config/payment.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$vnp_SecureHash = $_GET['vnp_SecureHash'] ?? '';
$inputData = [];

foreach ($_GET as $key => $value) {
    if (substr($key, 0, 4) === 'vnp_') {
        $inputData[$key] = $value;
    }
}

unset($inputData['vnp_SecureHash'], $inputData['vnp_SecureHashType']);
ksort($inputData);

$hashParts = [];
foreach ($inputData as $key => $value) {
    $hashParts[] = urlencode($key) . '=' . urlencode($value);
}

$secureHash = hash_hmac('sha512', implode('&', $hashParts), VNP_HASHSECRET);
$order_id = (int) ($_GET['vnp_TxnRef'] ?? 0);
$response_code = $_GET['vnp_ResponseCode'] ?? '';

if ($secureHash !== $vnp_SecureHash) {
    echo json_encode(['RspCode' => '97', 'Message' => 'Invalid signature']);
    exit;
}

if ($order_id <= 0) {
    echo json_encode(['RspCode' => '01', 'Message' => 'Order not found']);
    exit;
}

if ($response_code === '00') {
    $stmt = mysqli_prepare($conn, "UPDATE orders SET order_status = 'confirmed' WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $order_id);
    mysqli_stmt_execute($stmt);
}

echo json_encode(['RspCode' => '00', 'Message' => 'Confirm success']);
