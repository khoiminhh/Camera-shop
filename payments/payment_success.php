<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

$order_id = (int) ($_GET['order_id'] ?? $_GET['vnp_TxnRef'] ?? $_GET['orderId'] ?? 0);
$code = trim($_GET['code'] ?? $_GET['vnp_TransactionNo'] ?? $_GET['transId'] ?? '');

if ($order_id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT id FROM orders WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($order) {
        if ($code !== '') {
            $stmt = mysqli_prepare($conn, "UPDATE payments SET payment_status = 'paid', payment_date = NOW() WHERE order_id = ? AND payment_code = ?");
            mysqli_stmt_bind_param($stmt, "is", $order_id, $code);
            mysqli_stmt_execute($stmt);
        }

        $stmt = mysqli_prepare($conn, "UPDATE orders SET order_status = 'confirmed' WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);

        header("Location: ../invoice.php?id=" . $order_id);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thanh toán thành công</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/shop-modern.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5">
    <div class="alert alert-warning shadow-sm">Không tìm thấy đơn hàng để xuất hóa đơn.</div>
    <a href="../index.php" class="btn btn-primary">Về cửa hàng</a>
</main>
</body>
</html>
