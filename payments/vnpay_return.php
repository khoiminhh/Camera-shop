<?php
require_once __DIR__ . '/../config/payment.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$vnp_SecureHash = $_GET['vnp_SecureHash'] ?? '';
$inputData = [];
foreach ($_GET as $key => $value) {
    if (substr($key, 0, 4) === "vnp_") {
        $inputData[$key] = $value;
    }
}

unset($inputData['vnp_SecureHash']);
ksort($inputData);
$hashdata = "";
$i = 0;
foreach ($inputData as $key => $value) {
    if ($i === 1) {
        $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
    } else {
        $hashdata .= urlencode($key) . "=" . urlencode($value);
        $i = 1;
    }
}

$secureHash = hash_hmac('sha512', $hashdata, VNP_HASHSECRET);
$order_id = (int) ($_GET['vnp_TxnRef'] ?? 0);
$error = '';

if ($secureHash === $vnp_SecureHash && ($_GET['vnp_ResponseCode'] ?? '') === '00' && $order_id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT id FROM orders WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($order) {
        $stmt = mysqli_prepare($conn, "UPDATE orders SET order_status = 'confirmed' WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);

        header("Location: ../invoice.php?id=" . $order_id);
        exit;
    }

    $error = "Không tìm thấy đơn hàng để xuất hóa đơn.";
} elseif ($secureHash !== $vnp_SecureHash) {
    $error = "Chữ ký VNPay không hợp lệ.";
} else {
    $error = "Giao dịch không thành công hoặc đã bị hủy.";
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kết quả thanh toán</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/shop-modern.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5">
    <div class="alert alert-danger shadow-sm"><?= e($error) ?></div>
    <a href="../index.php" class="btn btn-primary">Về cửa hàng</a>
</main>
</body>
</html>
