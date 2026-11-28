<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_login();

$order_id = (int) ($_GET['id'] ?? 0);
$invoice = null;
$details = [];

if ($order_id > 0) {
    if (is_admin()) {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT orders.*, users.fullname, users.email
             FROM orders
             LEFT JOIN users ON users.id = orders.user_id
             WHERE orders.id = ?"
        );
        mysqli_stmt_bind_param($stmt, "i", $order_id);
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT orders.*, users.fullname, users.email
             FROM orders
             LEFT JOIN users ON users.id = orders.user_id
             WHERE orders.id = ? AND orders.user_id = ?"
        );
        mysqli_stmt_bind_param($stmt, "ii", $order_id, $_SESSION['user_id']);
    }

    mysqli_stmt_execute($stmt);
    $invoice = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if (!$invoice) {
    header("Location: index.php");
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT order_details.*, products.product_name, products.brand
     FROM order_details
     LEFT JOIN products ON products.id = order_details.product_id
     WHERE order_details.order_id = ?
     ORDER BY order_details.id ASC"
);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$detail_result = mysqli_stmt_get_result($stmt);
while ($detail = mysqli_fetch_assoc($detail_result)) {
    $details[] = $detail;
}
$invoice_subtotal = array_reduce($details, function ($sum, $detail) {
    return $sum + ((float) $detail['price'] * (int) $detail['quantity']);
}, 0.0);
$invoice_discount = (float) ($invoice['discount_amount'] ?? 0);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hóa đơn #<?= (int) $order_id ?> - Camera Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
    <style>
        .invoice { max-width: 920px; margin: 28px auto; background: #fff; border-radius: 8px; padding: 32px; }
        .brand { letter-spacing: .06em; }
        @media print {
            body { background: #fff !important; }
            .invoice { margin: 0; max-width: none; box-shadow: none !important; border-radius: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<div class="invoice shadow-sm">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
        <div>
            <div class="brand fw-bold fs-4">CAMERA SHOP</div>
            <div class="text-muted">Hệ thống kinh doanh camera</div>
        </div>
        <div class="text-end">
            <h1 class="h3 fw-bold mb-1">Hóa đơn bán hàng</h1>
            <div class="text-muted">Mã hóa đơn: #<?= (int) $order_id ?></div>
            <div class="text-muted">Ngày: <?= e($invoice['created_at']) ?></div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="text-muted small">Khách hàng</div>
            <div class="fw-semibold"><?= e($invoice['fullname'] ?? $_SESSION['fullname'] ?? 'Khách hàng') ?></div>
            <div><?= e($invoice['email'] ?? '') ?></div>
            <div><?= e($invoice['phone']) ?></div>
        </div>
        <div class="col-md-6">
            <div class="text-muted small">Thông tin đơn</div>
            <div>Thanh toán: <strong><?= e($invoice['payment_method']) ?></strong></div>
            <div>Trạng thái: <strong><?= e($invoice['order_status']) ?></strong></div>
            <div><?= e($invoice['shipping_address']) ?></div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
            <tr>
                <th>Sản phẩm</th>
                <th class="text-end">Đơn giá</th>
                <th class="text-end">Số lượng</th>
                <th class="text-end">Thành tiền</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($details as $detail): ?>
                <?php $line_total = (float) $detail['price'] * (int) $detail['quantity']; ?>
                <tr>
                    <td>
                        <strong><?= e($detail['product_name'] ?? 'Sản phẩm đã xóa') ?></strong>
                        <div class="text-muted small"><?= e($detail['brand'] ?? '') ?></div>
                    </td>
                    <td class="text-end"><?= money($detail['price']) ?></td>
                    <td class="text-end"><?= (int) $detail['quantity'] ?></td>
                    <td class="text-end fw-semibold"><?= money($line_total) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr>
                <td colspan="3" class="text-end">Tạm tính</td>
                <td class="text-end"><?= money($invoice_subtotal) ?></td>
            </tr>
            <?php if ($invoice_discount > 0): ?>
                <tr>
                    <td colspan="3" class="text-end text-success">Ưu đãi<?= !empty($invoice['promotion_name']) ? ': ' . e($invoice['promotion_name']) : '' ?></td>
                    <td class="text-end text-success">-<?= money($invoice_discount) ?></td>
                </tr>
            <?php endif; ?>
            <tr>
                <td colspan="3" class="text-end fs-5 fw-bold">Tổng thanh toán</td>
                <td class="text-end fs-5 fw-bold text-danger"><?= money($invoice['total_price']) ?></td>
            </tr>
            </tfoot>
        </table>
    </div>

    <div class="row mt-5 text-center">
        <div class="col-6">
            <div class="fw-semibold mb-5">Người lập phiếu</div>
            <div class="text-muted">Ký và ghi rõ họ tên</div>
        </div>
        <div class="col-6">
            <div class="fw-semibold mb-5">Khách hàng</div>
            <div class="text-muted">Ký và ghi rõ họ tên</div>
        </div>
    </div>

    <div class="no-print d-flex justify-content-between mt-4">
        <a href="index.php" class="btn btn-outline-secondary">Về cửa hàng</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">In hóa đơn</button>
    </div>
</div>
</body>
</html>
