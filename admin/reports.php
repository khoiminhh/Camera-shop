<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once 'admin_layout.php';

require_admin();

$filter = $_GET['filter'] ?? 'day';
$allowed_filters = ['hour', 'day', 'month', 'year'];

if (!in_array($filter, $allowed_filters, true)) {
    $filter = 'day';
}

function bind_report_params($stmt, $types, array $params)
{
    if ($types === '') {
        return;
    }

    $refs = [$types];
    foreach ($params as $index => $param) {
        $refs[] = &$params[$index];
    }

    mysqli_stmt_bind_param($stmt, ...$refs);
}

function report_fetch_one($conn, $sql, $types = '', array $params = [])
{
    $stmt = mysqli_prepare($conn, $sql);
    bind_report_params($stmt, $types, $params);
    mysqli_stmt_execute($stmt);

    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: [];
}

function report_fetch_all($conn, $sql, $types = '', array $params = [])
{
    $stmt = mysqli_prepare($conn, $sql);
    bind_report_params($stmt, $types, $params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }

    return $rows;
}

function report_percent_change($current, $previous)
{
    $current = (float) $current;
    $previous = (float) $previous;

    if ($previous <= 0) {
        return $current > 0 ? 100 : 0;
    }

    return (($current - $previous) / $previous) * 100;
}

$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');
$title_chart = 'Doanh thu theo ngày';
$period_label = 'Ngày';
$group_sql = "DATE(orders.created_at)";
$label_sql = "DATE_FORMAT(orders.created_at, '%d/%m/%Y')";
$date_conditions = [];
$types = '';
$params = [];

if ($filter === 'hour') {
    $title_chart = 'Doanh thu theo giờ bán';
    $period_label = 'Giờ bán';
    $from = $from !== '' ? $from : date('Y-m-d');
    $to = $to !== '' ? $to : $from;
    $date_conditions[] = "DATE(orders.created_at) BETWEEN ? AND ?";
    $types .= 'ss';
    $params[] = $from;
    $params[] = $to;
    $group_sql = "DATE_FORMAT(orders.created_at, '%Y-%m-%d %H:00:00')";
    $label_sql = "DATE_FORMAT(orders.created_at, '%d/%m %H:00')";
} elseif ($filter === 'month') {
    $title_chart = 'Doanh thu theo tháng';
    $period_label = 'Tháng';
    $from = $from !== '' ? $from : date('Y-m');
    $to = $to !== '' ? $to : date('Y-m');
    $date_conditions[] = "DATE_FORMAT(orders.created_at, '%Y-%m') BETWEEN ? AND ?";
    $types .= 'ss';
    $params[] = $from;
    $params[] = $to;
    $group_sql = "DATE_FORMAT(orders.created_at, '%Y-%m')";
    $label_sql = "DATE_FORMAT(orders.created_at, '%m/%Y')";
} elseif ($filter === 'year') {
    $title_chart = 'Doanh thu theo năm';
    $period_label = 'Năm';
    $from = preg_match('/^\d{4}$/', $from) ? $from : date('Y');
    $to = preg_match('/^\d{4}$/', $to) ? $to : date('Y');
    $date_conditions[] = "YEAR(orders.created_at) BETWEEN ? AND ?";
    $types .= 'ii';
    $params[] = (int) $from;
    $params[] = (int) $to;
    $group_sql = "YEAR(orders.created_at)";
    $label_sql = "CAST(YEAR(orders.created_at) AS CHAR)";
} else {
    $title_chart = 'Doanh thu theo ngày';
    $period_label = 'Ngày';
    $from = $from !== '' ? $from : date('Y-m-01');
    $to = $to !== '' ? $to : date('Y-m-d');
    $date_conditions[] = "DATE(orders.created_at) BETWEEN ? AND ?";
    $types .= 'ss';
    $params[] = $from;
    $params[] = $to;
}

$base_conditions = ["orders.order_status <> 'cancelled'"];
$where_sql = 'WHERE ' . implode(' AND ', array_merge($base_conditions, $date_conditions));

$summary = report_fetch_one(
    $conn,
    "SELECT
        COUNT(DISTINCT orders.id) AS order_count,
        COALESCE(SUM(orders.total_price), 0) AS revenue,
        COALESCE(SUM(order_items.item_count), 0) AS item_count,
        COUNT(DISTINCT orders.user_id) AS buyer_count
     FROM orders
     LEFT JOIN (
        SELECT order_id, SUM(quantity) AS item_count
        FROM order_details
        GROUP BY order_id
     ) AS order_items ON order_items.order_id = orders.id
     $where_sql",
    $types,
    $params
);

$revenue = (float) ($summary['revenue'] ?? 0);
$order_count = (int) ($summary['order_count'] ?? 0);
$item_count = (int) ($summary['item_count'] ?? 0);
$buyer_count = (int) ($summary['buyer_count'] ?? 0);
$avg_order = $order_count > 0 ? $revenue / $order_count : 0;

$previous_revenue = 0;
if ($filter === 'day' || $filter === 'hour') {
    $days = max(1, (int) ((strtotime($to) - strtotime($from)) / 86400) + 1);
    $previous_from = date('Y-m-d', strtotime($from . " -{$days} days"));
    $previous_to = date('Y-m-d', strtotime($to . " -{$days} days"));
    $previous = report_fetch_one(
        $conn,
        "SELECT COALESCE(SUM(total_price), 0) AS revenue
         FROM orders
         WHERE order_status <> 'cancelled'
         AND DATE(created_at) BETWEEN ? AND ?",
        'ss',
        [$previous_from, $previous_to]
    );
    $previous_revenue = (float) ($previous['revenue'] ?? 0);
}

$change_percent = report_percent_change($revenue, $previous_revenue);

$detail_rows = report_fetch_all(
    $conn,
    "SELECT
        $group_sql AS period_key,
        $label_sql AS period_label,
        COUNT(DISTINCT orders.id) AS order_count,
        COALESCE(SUM(orders.total_price), 0) AS revenue,
        COALESCE(SUM(order_items.item_count), 0) AS item_count
     FROM orders
     LEFT JOIN (
        SELECT order_id, SUM(quantity) AS item_count
        FROM order_details
        GROUP BY order_id
     ) AS order_items ON order_items.order_id = orders.id
     $where_sql
     GROUP BY period_key, period_label
     ORDER BY period_key ASC",
    $types,
    $params
);

$labels = array_column($detail_rows, 'period_label');
$revenue_values = array_map('floatval', array_column($detail_rows, 'revenue'));
$order_values = array_map('intval', array_column($detail_rows, 'order_count'));
$item_values = array_map('intval', array_column($detail_rows, 'item_count'));
$period_label_lower = function_exists('mb_strtolower')
    ? mb_strtolower($period_label, 'UTF-8')
    : strtolower($period_label);

if ($filter === 'month') {
    $history_from = $from . '-01';
    $history_to = date('Y-m-t', strtotime($to . '-01'));
} elseif ($filter === 'year') {
    $history_from = $from . '-01-01';
    $history_to = $to . '-12-31';
} else {
    $history_from = $from;
    $history_to = $to;
}

$top_products = report_fetch_all(
    $conn,
    "SELECT
        COALESCE(products.product_name, 'Sản phẩm đã xóa') AS product_name,
        COALESCE(products.brand, '') AS brand,
        SUM(order_details.quantity) AS sold_quantity,
        COALESCE(SUM(order_details.quantity * order_details.price), 0) AS revenue
     FROM order_details
     INNER JOIN orders ON orders.id = order_details.order_id
     LEFT JOIN products ON products.id = order_details.product_id
     $where_sql
     GROUP BY order_details.product_id, products.product_name, products.brand
     ORDER BY sold_quantity DESC, revenue DESC
     LIMIT 8",
    $types,
    $params
);

$latest_orders = report_fetch_all(
    $conn,
    "SELECT orders.id, orders.total_price, orders.order_status, orders.created_at, users.fullname
     FROM orders
     LEFT JOIN users ON users.id = orders.user_id
     $where_sql
     ORDER BY orders.id DESC
     LIMIT 8",
    $types,
    $params
);

$status_labels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã duyệt',
    'shipping' => 'Đang giao',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Báo cáo doanh thu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
    <style>
        .report-tabs {
            display:flex;
            flex-wrap:wrap;
            gap:8px;
        }
        .report-tab {
            border:1px solid #dbe4f0;
            background:#fff;
            color:#334155;
            border-radius:8px;
            padding:10px 14px;
            text-decoration:none;
            font-weight:700;
        }
        .report-tab.active {
            background:#0d6efd;
            border-color:#0d6efd;
            color:#fff;
        }
        .report-table-wrap {
            max-height:420px;
            overflow:auto;
        }
        .chart-wrap-large {
            height:360px;
        }
        .metric-note {
            font-size:13px;
            color:#64748b;
        }
    </style>
</head>
<body class="admin-app">
<?php admin_layout_start('Báo cáo doanh thu', 'Thống kê doanh thu theo giờ, ngày, tháng, năm'); ?>

<div class="container-fluid">
    <div class="dashboard-panel mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <h2 class="mb-1"><?= e($title_chart) ?></h2>
                <p class="text-muted mb-0">Dữ liệu tính trên đơn hàng chưa bị hủy.</p>
            </div>
            <div class="report-tabs">
                <a class="report-tab <?= $filter === 'hour' ? 'active' : '' ?>" href="reports.php?filter=hour">Theo giờ</a>
                <a class="report-tab <?= $filter === 'day' ? 'active' : '' ?>" href="reports.php?filter=day">Theo ngày</a>
                <a class="report-tab <?= $filter === 'month' ? 'active' : '' ?>" href="reports.php?filter=month">Theo tháng</a>
                <a class="report-tab <?= $filter === 'year' ? 'active' : '' ?>" href="reports.php?filter=year">Theo năm</a>
            </div>
        </div>

        <form method="GET" class="row g-3 align-items-end">
            <input type="hidden" name="filter" value="<?= e($filter) ?>">
            <div class="col-md-4">
                <label class="form-label fw-bold"><?= $filter === 'year' ? 'Từ năm' : ($filter === 'month' ? 'Từ tháng' : 'Từ ngày') ?></label>
                <input
                    type="<?= $filter === 'year' ? 'number' : ($filter === 'month' ? 'month' : 'date') ?>"
                    name="from"
                    class="form-control"
                    value="<?= e($from) ?>"
                    <?= $filter === 'year' ? 'min="2000" max="2100"' : '' ?>>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold"><?= $filter === 'year' ? 'Đến năm' : ($filter === 'month' ? 'Đến tháng' : 'Đến ngày') ?></label>
                <input
                    type="<?= $filter === 'year' ? 'number' : ($filter === 'month' ? 'month' : 'date') ?>"
                    name="to"
                    class="form-control"
                    value="<?= e($to) ?>"
                    <?= $filter === 'year' ? 'min="2000" max="2100"' : '' ?>>
            </div>
            <div class="col-md-4">
                <button class="btn btn-primary w-100" type="submit">
                    <i class="fa-solid fa-chart-line"></i> Xem thống kê
                </button>
            </div>
        </form>
    </div>

    <div class="dashboard-stats admin-mini-stats mb-4">
        <article class="dashboard-stat-card">
            <span class="dashboard-stat-icon blue"><i class="fa-solid fa-coins"></i></span>
            <div>
                <div class="dashboard-stat-label">Doanh thu</div>
                <div class="dashboard-stat-value"><?= money($revenue) ?></div>
                <div class="metric-note">
                    <?= $change_percent >= 0 ? '+' : '' ?><?= number_format($change_percent, 1, ',', '.') ?>% so với kỳ trước
                </div>
            </div>
        </article>

        <article class="dashboard-stat-card">
            <span class="dashboard-stat-icon green"><i class="fa-solid fa-bag-shopping"></i></span>
            <div>
                <div class="dashboard-stat-label">Đơn bán</div>
                <div class="dashboard-stat-value"><?= (int) $order_count ?></div>
                <div class="metric-note">Không tính đơn đã hủy</div>
            </div>
        </article>

        <article class="dashboard-stat-card">
            <span class="dashboard-stat-icon purple"><i class="fa-solid fa-box"></i></span>
            <div>
                <div class="dashboard-stat-label">Sản phẩm bán</div>
                <div class="dashboard-stat-value"><?= (int) $item_count ?></div>
                <div class="metric-note">Tổng số lượng trong hóa đơn</div>
            </div>
        </article>

        <article class="dashboard-stat-card">
            <span class="dashboard-stat-icon orange"><i class="fa-solid fa-receipt"></i></span>
            <div>
                <div class="dashboard-stat-label">Trung bình đơn</div>
                <div class="dashboard-stat-value"><?= money($avg_order) ?></div>
                <div class="metric-note"><?= (int) $buyer_count ?> khách có đơn</div>
            </div>
        </article>
    </div>

    <div class="dashboard-panel mb-4">
        <div class="admin-section-head">
            <div>
                <h2><?= e($title_chart) ?></h2>
                <p>Biểu đồ gồm doanh thu, số đơn và số lượng sản phẩm đã bán.</p>
            </div>
            <a href="sales_history.php?from_date=<?= e($history_from) ?>&to_date=<?= e($history_to) ?>" class="btn btn-outline-primary btn-sm">
                <i class="fa-solid fa-clock-rotate-left"></i> Lịch sử bán
            </a>
        </div>
        <div class="chart-wrap chart-wrap-large">
            <canvas id="reportRevenueChart"></canvas>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <section class="dashboard-panel h-100">
                <div class="admin-section-head">
                    <div>
                        <h2>Chi tiết theo <?= e($period_label_lower) ?></h2>
                        <p>Bảng này dùng để đối chiếu số liệu trên biểu đồ.</p>
                    </div>
                </div>

                <div class="table-responsive report-table-wrap">
                    <table class="table align-middle">
                        <thead class="table-light">
                        <tr>
                            <th><?= e($period_label) ?></th>
                            <th class="text-end">Đơn bán</th>
                            <th class="text-end">Sản phẩm</th>
                            <th class="text-end">Doanh thu</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!$detail_rows): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Chưa có dữ liệu trong khoảng này.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($detail_rows as $row): ?>
                            <tr>
                                <td><strong><?= e($row['period_label']) ?></strong></td>
                                <td class="text-end"><?= (int) $row['order_count'] ?></td>
                                <td class="text-end"><?= (int) $row['item_count'] ?></td>
                                <td class="text-end fw-bold text-danger"><?= money($row['revenue']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="col-xl-5">
            <section class="dashboard-panel h-100">
                <div class="admin-section-head">
                    <div>
                        <h2>Sản phẩm bán chạy</h2>
                        <p>Top theo số lượng bán trong khoảng đang xem.</p>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                        <tr>
                            <th>Sản phẩm</th>
                            <th class="text-end">SL</th>
                            <th class="text-end">Doanh thu</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!$top_products): ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">Chưa có sản phẩm bán ra.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($top_products as $product): ?>
                            <tr>
                                <td>
                                    <strong><?= e($product['product_name']) ?></strong>
                                    <?php if ($product['brand'] !== ''): ?>
                                        <div class="text-muted small"><?= e($product['brand']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end"><?= (int) $product['sold_quantity'] ?></td>
                                <td class="text-end fw-bold"><?= money($product['revenue']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <section class="dashboard-panel mt-4">
        <div class="admin-section-head">
            <div>
                <h2>Đơn bán mới nhất</h2>
                <p>Các đơn thuộc khoảng thống kê hiện tại.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Ngày bán</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Tổng tiền</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$latest_orders): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Không có đơn hàng.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($latest_orders as $order): ?>
                    <tr>
                        <td><strong>#<?= (int) $order['id'] ?></strong></td>
                        <td><?= e($order['fullname'] ?? 'Khách mua tại quầy') ?></td>
                        <td><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></td>
                        <td><?= e($status_labels[$order['order_status']] ?? $order['order_status']) ?></td>
                        <td class="text-end fw-bold text-danger"><?= money($order['total_price']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php admin_layout_end(); ?>

<script>
const moneyFormatter = new Intl.NumberFormat('vi-VN');

new Chart(document.getElementById('reportRevenueChart'), {
    data: {
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
        datasets: [
            {
                type: 'bar',
                label: 'Doanh thu',
                data: <?= json_encode($revenue_values) ?>,
                backgroundColor: 'rgba(13, 110, 253, .18)',
                borderColor: '#0d6efd',
                borderWidth: 1,
                yAxisID: 'money'
            },
            {
                type: 'line',
                label: 'Đơn bán',
                data: <?= json_encode($order_values) ?>,
                borderColor: '#16a34a',
                backgroundColor: 'rgba(22, 163, 74, .12)',
                tension: .35,
                yAxisID: 'count'
            },
            {
                type: 'line',
                label: 'Sản phẩm bán',
                data: <?= json_encode($item_values) ?>,
                borderColor: '#f97316',
                backgroundColor: 'rgba(249, 115, 22, .12)',
                tension: .35,
                yAxisID: 'count'
            }
        ]
    },
    options: {
        maintainAspectRatio: false,
        interaction: {
            mode: 'index',
            intersect: false
        },
        plugins: {
            tooltip: {
                callbacks: {
                    label(context) {
                        if (context.dataset.yAxisID === 'money') {
                            return `${context.dataset.label}: ${moneyFormatter.format(context.parsed.y)} VND`;
                        }

                        return `${context.dataset.label}: ${context.parsed.y}`;
                    }
                }
            }
        },
        scales: {
            money: {
                beginAtZero: true,
                position: 'left',
                ticks: {
                    callback(value) {
                        return moneyFormatter.format(value);
                    }
                }
            },
            count: {
                beginAtZero: true,
                position: 'right',
                grid: {
                    drawOnChartArea: false
                },
                ticks: {
                    precision: 0
                }
            }
        }
    }
});
</script>
</body>
</html>
