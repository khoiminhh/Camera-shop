<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/vnpay_helpers.php';
require_login();

$order_id = (int) ($_GET['vnp_TxnRef'] ?? 0);
$error = 'Giao dịch không thành công hoặc đã bị hủy.';

if (!vnpay_request_is_valid($_GET)) {
    $error = 'Chữ ký phản hồi VNPay không hợp lệ.';
} elseif (!vnpay_order_matches($conn, $order_id, $_GET)) {
    $error = 'Thông tin giao dịch không khớp đơn hàng.';
} else {
    $stmt = mysqli_prepare($conn, 'SELECT id FROM orders WHERE id = ? AND user_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $order_id, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $owned_order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$owned_order) {
        http_response_code(403);
        $error = 'Bạn không có quyền xem đơn hàng này.';
    } elseif (($_GET['vnp_ResponseCode'] ?? '') === '00' && ($_GET['vnp_TransactionStatus'] ?? '') === '00') {
        if (vnpay_mark_paid($conn, $order_id, $_GET)) {
            header('Location: ../invoice.php?id=' . $order_id);
            exit;
        }
        $error = 'Không thể cập nhật kết quả thanh toán. Vui lòng liên hệ cửa hàng.';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kết quả thanh toán - Camera Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5">
    <div class="alert alert-danger shadow-sm"><?= e($error) ?></div>
    <a href="../pages/orders.php" class="btn btn-primary">Xem đơn hàng</a>
    <a href="../index.php" class="btn btn-outline-secondary">Về cửa hàng</a>
</main>
</body>
</html>
