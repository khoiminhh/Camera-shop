<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
require_admin();
ensure_admin_invoice_tables($conn);

$type = $_GET['type'] ?? 'sale';
$id = (int) ($_GET['id'] ?? 0);
$title = '';
$invoice = null;
$details = [];

if ($type === 'purchase') {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT purchase_invoices.*, users.fullname AS admin_name
         FROM purchase_invoices
         LEFT JOIN users ON users.id = purchase_invoices.created_by
         WHERE purchase_invoices.id = ?"
    );
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $invoice = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $title = 'Hóa đơn nhập hàng';

    $stmt = mysqli_prepare(
        $conn,
        "SELECT purchase_invoice_details.*, products.product_name, products.brand
         FROM purchase_invoice_details
         LEFT JOIN products ON products.id = purchase_invoice_details.product_id
         WHERE purchase_invoice_details.purchase_invoice_id = ?
         ORDER BY purchase_invoice_details.id ASC"
    );
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $detail_result = mysqli_stmt_get_result($stmt);
} else {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT orders.*, users.fullname, users.email
         FROM orders
         LEFT JOIN users ON users.id = orders.user_id
         WHERE orders.id = ?"
    );
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $invoice = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $title = 'Hóa đơn bán hàng';

    $stmt = mysqli_prepare(
        $conn,
        "SELECT order_details.*, products.product_name, products.brand
         FROM order_details
         LEFT JOIN products ON products.id = order_details.product_id
         WHERE order_details.order_id = ?
         ORDER BY order_details.id ASC"
    );
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $detail_result = mysqli_stmt_get_result($stmt);
}

if (!$invoice) {
    header("Location: index.php");
    exit;
}

while ($detail = mysqli_fetch_assoc($detail_result)) {
    $details[] = $detail;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> #<?= (int) $id ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
    <style>
        body { background: #f4f7fb; }
        .invoice { max-width: 920px; margin: 28px auto; background: #fff; border-radius: 8px; padding: 32px; }
        .brand { letter-spacing: .06em; }
        @media print {
            body { background: #fff; }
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
            <h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1>
            <div class="text-muted">Mã hóa đơn: #<?= (int) $id ?></div>
            <div class="text-muted">Ngày: <?= e($invoice['created_at']) ?></div>
        </div>
    </div>

    <?php if ($type === 'purchase'): ?>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="text-muted small">Nhà cung cấp</div>
                <div class="fw-semibold"><?= e($invoice['supplier_name']) ?></div>
                <div><?= e($invoice['supplier_phone']) ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Người nhập</div>
                <div class="fw-semibold"><?= e($invoice['admin_name'] ?? 'Admin') ?></div>
                <div><?= e($invoice['note'] ?? '') ?></div>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="text-muted small">Khách hàng</div>
                <div class="fw-semibold"><?= e($invoice['fullname'] ?? 'Khách mua tại quầy') ?></div>
                <div><?= e($invoice['email'] ?? '') ?></div>
                <div><?= e($invoice['phone']) ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Thông tin đơn</div>
                <div>Thanh toán: <strong><?= e($invoice['payment_method']) ?></strong></div>
                <div>Trạng thái: <strong><?= e(admin_status_label($invoice['order_status'])) ?></strong></div>
                <div><?= e($invoice['shipping_address']) ?></div>
            </div>
        </div>
    <?php endif; ?>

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
                <td colspan="3" class="text-end fs-5 fw-bold">Tổng cộng</td>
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
            <div class="fw-semibold mb-5"><?= $type === 'purchase' ? 'Nhà cung cấp' : 'Khách hàng' ?></div>
            <div class="text-muted">Ký và ghi rõ họ tên</div>
        </div>
    </div>

    <div class="no-print d-flex justify-content-between mt-4">
        <a href="<?= $type === 'purchase' ? 'purchase_invoice.php' : 'orders.php' ?>" class="btn btn-outline-secondary">Quay lại</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">In hóa đơn</button>
    </div>
</div>
</body>
</html>
