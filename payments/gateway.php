<?php
require_once __DIR__ . '/../config/payment.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$order_id = (int) ($_POST['order_id'] ?? $_GET['order_id'] ?? 0);
$method = strtoupper(trim($_POST['method'] ?? $_GET['method'] ?? 'VNPAY'));

if ($method !== 'VNPAY') {
    header("Location: ../invoice.php?id=" . $order_id);
    exit;
}
$stmt = mysqli_prepare($conn, "SELECT total_price FROM orders WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $order_id, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$order) {
    header("Location: ../cart.php");
    exit;
}

$total_amount = (int) $order['total_price'];
$order_desc = "Thanh toan don hang camera #" . $order_id;

$vnp_TxnRef = $order_id;
$vnp_Amount = $total_amount * 100;
$vnp_Locale = 'vn';
$vnp_BankCode = '';
$vnp_IpAddr = $_SERVER['REMOTE_ADDR'];

$inputData = [
    "vnp_Version" => "2.1.0",
    "vnp_TmnCode" => VNP_TMNCODE,
    "vnp_Amount" => $vnp_Amount,
    "vnp_Command" => "pay",
    "vnp_CreateDate" => date('YmdHis'),
    "vnp_CurrCode" => "VND",
    "vnp_IpAddr" => $vnp_IpAddr,
    "vnp_Locale" => $vnp_Locale,
    "vnp_OrderInfo" => $order_desc,
    "vnp_OrderType" => "other",
    "vnp_ReturnUrl" => VNP_RETURNURL,
    "vnp_TxnRef" => $vnp_TxnRef,
];

ksort($inputData);
$query = "";
$hashdata = "";
$i = 0;

foreach ($inputData as $key => $value) {
    if ($i === 1) {
        $query .= '&' . urlencode($key) . "=" . urlencode($value);
        $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
    } else {
        $query .= urlencode($key) . "=" . urlencode($value);
        $hashdata .= urlencode($key) . "=" . urlencode($value);
        $i = 1;
    }
}

$vnp_Url = VNP_URL . "?" . $query;
$vnpSecureHash = hash_hmac('sha512', $hashdata, VNP_HASHSECRET);
$vnp_Url .= '&vnp_SecureHash=' . $vnpSecureHash;

header('Location: ' . $vnp_Url);
exit;
