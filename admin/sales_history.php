<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
require_admin();
ensure_admin_invoice_tables($conn);

$keyword = trim($_GET['keyword'] ?? '');
$status = trim($_GET['status'] ?? '');
$from_date = trim($_GET['from_date'] ?? '');
$to_date = trim($_GET['to_date'] ?? '');
$allowed_statuses = ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];
$conditions = [];
$types = '';
$params = [];

if ($keyword !== '') {
    $conditions[] = "(orders.id = ? OR users.fullname LIKE ? OR users.email LIKE ? OR orders.phone LIKE ? OR orders.shipping_address LIKE ?)";
    $keyword_like = '%' . $keyword . '%';
    $types .= 'issss';
    $params[] = (int) $keyword;
    $params[] = $keyword_like;
    $params[] = $keyword_like;
    $params[] = $keyword_like;
    $params[] = $keyword_like;
}

if ($status !== '' && in_array($status, $allowed_statuses, true)) {
    $conditions[] = "orders.order_status = ?";
    $types .= 's';
    $params[] = $status;
}

if ($from_date !== '') {
    $conditions[] = "DATE(orders.created_at) >= ?";
    $types .= 's';
    $params[] = $from_date;
}

if ($to_date !== '') {
    $conditions[] = "DATE(orders.created_at) <= ?";
    $types .= 's';
    $params[] = $to_date;
}

$where_sql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$summary_sql = "SELECT COUNT(*) AS invoice_count,
                       COALESCE(SUM(CASE WHEN orders.order_status <> 'cancelled' THEN orders.total_price ELSE 0 END), 0) AS revenue
                FROM orders
                LEFT JOIN users ON users.id = orders.user_id
                $where_sql";
$list_sql = "SELECT orders.*, users.fullname, users.email,
                    COALESCE(item_summary.item_count, 0) AS item_count
             FROM orders
             LEFT JOIN users ON users.id = orders.user_id
             LEFT JOIN (
                SELECT order_id, SUM(quantity) AS item_count
                FROM order_details
                GROUP BY order_id
             ) AS item_summary ON item_summary.order_id = orders.id
             $where_sql
             ORDER BY orders.id DESC";

function run_sales_history_query($conn, $sql, $types, $params)
{
    $stmt = mysqli_prepare($conn, $sql);

    if ($types !== '') {
        $bind_params = [$types];
        foreach ($params as $index => $param) {
            $bind_params[] = &$params[$index];
        }
        mysqli_stmt_bind_param($stmt, ...$bind_params);
    }

    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}

$summary = mysqli_fetch_assoc(run_sales_history_query($conn, $summary_sql, $types, $params));
$result = run_sales_history_query($conn, $list_sql, $types, $params);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lịch sử bán hàng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Lịch sử bán hàng</h2>
        <div class="d-flex gap-2">
            <a href="sale_invoice.php" class="btn btn-success">Bán tại quầy</a>
            <a href="index.php" class="btn btn-outline-secondary">Quay lại</a>
        </div>
    </div>

    <form method="GET" class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-lg-4">
                    <label class="form-label">Tìm kiếm</label>
                    <input type="text" name="keyword" class="form-control" value="<?= e($keyword) ?>" placeholder="Mã hóa đơn, khách hàng, SĐT...">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label">Trạng thái</label>
                    <select name="status" class="form-select">
                        <option value="">Tất cả</option>
                        <?php foreach ($allowed_statuses as $status_option): ?>
                            <option value="<?= e($status_option) ?>" <?= $status === $status_option ? 'selected' : '' ?>>
                                <?= e(admin_status_label($status_option)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label">Từ ngày</label>
                    <input type="date" name="from_date" class="form-control" value="<?= e($from_date) ?>">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label">Đến ngày</label>
                    <input type="date" name="to_date" class="form-control" value="<?= e($to_date) ?>">
                </div>
                <div class="col-sm-6 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">Lọc</button>
                    <a href="sales_history.php" class="btn btn-outline-secondary">Xóa</a>
                </div>
            </div>
        </div>
    </form>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Số hóa đơn</div>
                    <div class="fs-3 fw-bold"><?= (int) ($summary['invoice_count'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Doanh thu sau khi trừ đơn hủy</div>
                    <div class="fs-3 fw-bold text-danger"><?= money($summary['revenue'] ?? 0) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="table-responsive bg-white shadow-sm rounded">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
            <tr>
                <th>Mã hóa đơn</th>
                <th>Khách hàng</th>
                <th>Liên hệ</th>
                <th>Số lượng</th>
                <th>Thanh toán</th>
                <th>Tổng tiền</th>
                <th>Trạng thái</th>
                <th>Ngày bán</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php if (mysqli_num_rows($result) === 0): ?>
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">Chưa có lịch sử bán phù hợp.</td>
                </tr>
            <?php endif; ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <?php $status_value = $row['order_status'] ?? 'pending'; ?>
                <tr>
                    <td>#<?= (int) $row['id'] ?></td>
                    <td>
                        <strong><?= e($row['fullname'] ?? 'Khách mua tại quầy') ?></strong>
                        <div class="text-muted small"><?= e($row['email'] ?? '') ?></div>
                    </td>
                    <td>
                        <?= e($row['phone']) ?>
                        <div class="text-muted small"><?= e($row['shipping_address']) ?></div>
                    </td>
                    <td><?= (int) $row['item_count'] ?></td>
                    <td><?= e($row['payment_method']) ?></td>
                    <td class="fw-semibold"><?= money($row['total_price']) ?></td>
                    <td><span class="badge <?= e(admin_status_class($status_value)) ?>"><?= e(admin_status_label($status_value)) ?></span></td>
                    <td><?= e($row['created_at']) ?></td>
                    <td class="text-end">
                        <div class="d-flex flex-wrap gap-2 justify-content-end">
                            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#sale<?= (int) $row['id'] ?>">
                                Chi tiết
                            </button>
                            <a href="invoice_print.php?type=sale&id=<?= (int) $row['id'] ?>" class="btn btn-outline-dark btn-sm">In</a>
                        </div>
                    </td>
                </tr>
                <tr class="collapse" id="sale<?= (int) $row['id'] ?>">
                    <td colspan="9" class="bg-light">
                        <?php
                        $detail_stmt = mysqli_prepare(
                            $conn,
                            "SELECT order_details.quantity, order_details.price, products.product_name, products.brand
                             FROM order_details
                             LEFT JOIN products ON products.id = order_details.product_id
                             WHERE order_details.order_id = ?
                             ORDER BY order_details.id ASC"
                        );
                        $order_id = (int) $row['id'];
                        mysqli_stmt_bind_param($detail_stmt, "i", $order_id);
                        mysqli_stmt_execute($detail_stmt);
                        $details = mysqli_stmt_get_result($detail_stmt);
                        ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th>Đơn giá</th>
                                    <th>Số lượng</th>
                                    <th class="text-end">Thành tiền</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php while ($detail = mysqli_fetch_assoc($details)): ?>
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
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
