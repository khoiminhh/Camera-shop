<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/membership.php';
require_login();

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, total_price, payment_method, order_status, shipping_address, phone, created_at
     FROM orders
     WHERE user_id = ?
     ORDER BY id DESC"
);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$orders_result = mysqli_stmt_get_result($stmt);

$spend_query = mysqli_prepare(
    $conn,
    'SELECT total_spend FROM (' . membership_spend_sql() . ') AS member_spending WHERE user_id = ?'
);
mysqli_stmt_bind_param($spend_query, 'i', $_SESSION['user_id']);
mysqli_stmt_execute($spend_query);
$spend_row = mysqli_fetch_assoc(mysqli_stmt_get_result($spend_query)) ?: ['total_spend' => 0];
$total_spend = (float) $spend_row['total_spend'];
$membership = membership_tier($total_spend);

$status_labels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'shipping' => 'Đang giao',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];

$status_classes = [
    'pending' => 'text-bg-warning',
    'confirmed' => 'text-bg-info',
    'shipping' => 'text-bg-primary',
    'completed' => 'text-bg-success',
    'cancelled' => 'text-bg-secondary',
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đơn hàng của tôi - Camera Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="../index.php">CAMERA SHOP</a>
        <div class="d-flex gap-2">
            <?php if (is_admin()): ?>
                <a href="../admin/index.php" class="btn btn-primary btn-sm">Quản trị</a>
            <?php endif; ?>
            <a href="../index.php" class="btn btn-outline-light btn-sm">Mua hàng</a>
            <a href="../cart.php" class="btn btn-outline-light btn-sm">Giỏ hàng</a>
        </div>
    </div>
</nav>

<main class="container py-5">
    <div class="page-hero d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="text-white-50 fw-semibold mb-2">Camera Shop</div>
            <h2 class="fw-bold mb-2">Đơn hàng của tôi</h2>
            <p class="mb-0">Theo dõi trạng thái, thông tin giao hàng và hóa đơn của các đơn đã đặt.</p>
        </div>
        <a href="../index.php" class="btn btn-outline-light">Tiếp tục mua</a>
    </div>

    <section class="membership-card mb-4">
        <div class="membership-card-main">
            <div class="membership-card-icon">★</div>
            <div>
                <div class="membership-kicker">HẠNG THÀNH VIÊN</div>
                <div class="membership-name <?= e($membership['class']) ?>">Hạng <?= e($membership['name']) ?></div>
                <p class="membership-note mb-0">Tính từ đơn đã hoàn thành hoặc thanh toán thành công; không tính đơn đã hủy.</p>
            </div>
        </div>
        <div class="membership-card-progress">
            <div class="membership-spend-label">Tổng chi tiêu hợp lệ <strong><?= money($total_spend) ?></strong></div>
            <div class="progress membership-progress" role="progressbar" aria-valuenow="<?= (int) $membership['progress'] ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar <?= e($membership['class']) ?>" style="width: <?= (int) $membership['progress'] ?>%"></div>
            </div>
            <div class="membership-next-step">
                <?php if ($membership['next']): ?>
                    Còn <strong><?= money($membership['next']['minimum'] - $total_spend) ?></strong> để lên hạng <?= e($membership['next']['name']) ?>
                <?php else: ?>
                    Bạn đang ở hạng thành viên cao nhất.
                <?php endif; ?>
            </div>
            <div class="membership-scale">Đồng: 0đ · Bạc: 5 triệu · Vàng: 20 triệu · Kim cương: 50 triệu</div>
        </div>
    </section>

    <?php if (mysqli_num_rows($orders_result) === 0): ?>
        <div class="alert alert-info">Bạn chưa có đơn hàng nào.</div>
    <?php else: ?>
        <div class="accordion" id="ordersAccordion">
            <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
                <?php
                $order_id = (int) $order['id'];
                $detail_stmt = mysqli_prepare(
                    $conn,
                    "SELECT order_details.quantity, order_details.price, products.product_name, products.brand
                     FROM order_details
                     LEFT JOIN products ON products.id = order_details.product_id
                     WHERE order_details.order_id = ?
                     ORDER BY order_details.id ASC"
                );
                mysqli_stmt_bind_param($detail_stmt, "i", $order_id);
                mysqli_stmt_execute($detail_stmt);
                $details_result = mysqli_stmt_get_result($detail_stmt);

                $status = $order['order_status'] ?? 'pending';
                $status_label = $status_labels[$status] ?? $status;
                $status_class = $status_classes[$status] ?? 'text-bg-light';
                ?>
                <div class="accordion-item border-0 shadow-sm mb-3">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#order<?= $order_id ?>">
                            <span class="fw-bold me-3">#<?= $order_id ?></span>
                            <span class="me-3"><?= e($order['created_at']) ?></span>
                            <span class="badge <?= e($status_class) ?> me-3"><?= e($status_label) ?></span>
                            <span class="ms-auto me-3 text-danger fw-bold"><?= money($order['total_price']) ?></span>
                        </button>
                    </h2>
                    <div id="order<?= $order_id ?>" class="accordion-collapse collapse" data-bs-parent="#ordersAccordion">
                        <div class="accordion-body bg-white">
                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <div class="text-muted small">Thanh toán</div>
                                    <div class="fw-semibold"><?= e($order['payment_method']) ?></div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-muted small">Số điện thoại</div>
                                    <div class="fw-semibold"><?= e($order['phone']) ?></div>
                                </div>
                                <div class="col-md-4">
                                    <div class="text-muted small">Giao đến</div>
                                    <div class="fw-semibold"><?= e($order['shipping_address']) ?></div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end mb-3">
                                <a href="../invoice.php?id=<?= $order_id ?>" class="btn btn-primary btn-sm">Xem hóa đơn</a>
                            </div>

                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead class="table-light">
                                    <tr>
                                        <th>Sản phẩm</th>
                                        <th>Đơn giá</th>
                                        <th>Số lượng</th>
                                        <th class="text-end">Thành tiền</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php while ($detail = mysqli_fetch_assoc($details_result)): ?>
                                        <?php $line_total = (float) $detail['price'] * (int) $detail['quantity']; ?>
                                        <tr>
                                            <td>
                                                <strong><?= e($detail['product_name'] ?? 'Sản phẩm đã xóa') ?></strong>
                                                <div class="text-muted small"><?= e($detail['brand'] ?? '') ?></div>
                                            </td>
                                            <td><?= money($detail['price']) ?></td>
                                            <td><?= (int) $detail['quantity'] ?></td>
                                            <td class="text-end fw-semibold"><?= money($line_total) ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
