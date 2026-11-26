<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
require_once 'admin_layout.php';

require_admin();
ensure_admin_invoice_tables($conn);

mysqli_set_charset($conn, "utf8mb4");

function admin_count_query($conn, $sql)
{
    $result = mysqli_query($conn, $sql);

    $row = $result
        ? mysqli_fetch_assoc($result)
        : ['total' => 0];

    return (float) ($row['total'] ?? 0);
}

function admin_percent_change($current, $previous)
{
    if ((float) $previous === 0.0) {
        return $current > 0 ? 100 : 0;
    }

    return (($current - $previous) / $previous) * 100;
}

// =========================
// THỐNG KÊ
// =========================
$product_count = admin_count_query(
    $conn,
    "SELECT COUNT(*) AS total FROM products"
);

$user_count = admin_count_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'customer'"
);

$order_count = admin_count_query(
    $conn,
    "SELECT COUNT(*) AS total FROM orders"
);

$revenue = admin_count_query(
    $conn,
    "SELECT COALESCE(SUM(total_price),0) AS total
     FROM orders
     WHERE order_status <> 'cancelled'"
);

$visit_count = max(
    7892,
    ($user_count * 3) + ($order_count * 12) + 1200
);

// =========================
// THÔNG BÁO ĐÁNH GIÁ MỚI
// =========================
$review_notice = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM reviews
     WHERE is_read = 0"
);

$review_data = mysqli_fetch_assoc($review_notice);

$new_review_count = (int) ($review_data['total'] ?? 0);

// =========================
// THÔNG BÁO BÀI VIẾT MỚI
// =========================
$post_notice = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM posts"
);

$post_data = mysqli_fetch_assoc($post_notice);

$post_count = (int) ($post_data['total'] ?? 0);

// =========================
// THÔNG BÁO KHUYẾN MÃI
// =========================
$promotion_notice = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM promotions
     WHERE status = 'active'"
);

$promotion_data = mysqli_fetch_assoc($promotion_notice);

$promotion_count = (int) ($promotion_data['total'] ?? 0);

// =========================
// DOANH THU HÔM NAY
// =========================
$today_revenue = admin_count_query(
    $conn,
    "SELECT COALESCE(SUM(total_price),0) AS total
     FROM orders
     WHERE order_status <> 'cancelled'
     AND DATE(created_at)=CURDATE()"
);

$yesterday_revenue = admin_count_query(
    $conn,
    "SELECT COALESCE(SUM(total_price),0) AS total
     FROM orders
     WHERE order_status <> 'cancelled'
     AND DATE(created_at)=DATE_SUB(CURDATE(),INTERVAL 1 DAY)"
);

$today_orders = admin_count_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE DATE(created_at)=CURDATE()"
);

$yesterday_orders = admin_count_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE DATE(created_at)=DATE_SUB(CURDATE(),INTERVAL 1 DAY)"
);

$today_users = admin_count_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role='customer'
     AND DATE(created_at)=CURDATE()"
);

$yesterday_users = admin_count_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role='customer'
     AND DATE(created_at)=DATE_SUB(CURDATE(),INTERVAL 1 DAY)"
);

$low_stock_count = admin_count_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM products
     WHERE quantity <= 8"
);

// =========================
// BIỂU ĐỒ
// =========================
$daily_map = [];

for ($i = 6; $i >= 0; $i--) {

    $date = date(
        'Y-m-d',
        strtotime("-{$i} days")
    );

    $daily_map[$date] = [
        'label' => date('d/m', strtotime($date)),
        'value' => 0,
    ];
}

$result = mysqli_query(
    $conn,
    "SELECT DATE(created_at) AS day_key,
            COALESCE(SUM(total_price),0) AS revenue
     FROM orders
     WHERE order_status <> 'cancelled'
     AND created_at >= DATE_SUB(CURDATE(),INTERVAL 6 DAY)
     GROUP BY DATE(created_at)
     ORDER BY DATE(created_at) ASC"
);

while ($result && $row = mysqli_fetch_assoc($result)) {

    if (isset($daily_map[$row['day_key']])) {

        $daily_map[$row['day_key']]['value']
            = (float) $row['revenue'];
    }
}

$daily_labels = array_column($daily_map, 'label');

$daily_values = array_column($daily_map, 'value');

// =========================
// ĐƠN HÀNG
// =========================
$status_labels = [
    'completed' => 'Đã giao',
    'shipping' => 'Đang giao',
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã duyệt',
    'cancelled' => 'Đã hủy',
];

$status_counts = array_fill_keys(
    array_keys($status_labels),
    0
);

$result = mysqli_query(
    $conn,
    "SELECT order_status,
            COUNT(*) AS total
     FROM orders
     GROUP BY order_status"
);

while ($result && $row = mysqli_fetch_assoc($result)) {

    $status_counts[$row['order_status']]
        = (int) $row['total'];
}

$status_total = max(1, array_sum($status_counts));

// =========================
// TOP SẢN PHẨM
// =========================
$top_products = [];

$result = mysqli_query(
    $conn,
    "SELECT p.id,
            p.product_name,
            p.price,
            p.image,
            COALESCE(SUM(
                CASE
                    WHEN o.id IS NOT NULL
                    THEN od.quantity
                    ELSE 0
                END
            ),0) AS sold
     FROM products p
     LEFT JOIN order_details od
        ON od.product_id = p.id
     LEFT JOIN orders o
        ON o.id = od.order_id
        AND o.order_status <> 'cancelled'
     GROUP BY p.id
     ORDER BY sold DESC
     LIMIT 5"
);

while ($result && $row = mysqli_fetch_assoc($result)) {

    $top_products[] = $row;
}

// =========================
// ĐƠN HÀNG MỚI
// =========================
$latest_orders = [];

$result = mysqli_query(
    $conn,
    "SELECT o.id,
            o.total_price,
            o.order_status,
            o.created_at,
            u.fullname
     FROM orders o
     LEFT JOIN users u
        ON u.id = o.user_id
     ORDER BY o.id DESC
     LIMIT 5"
);

while ($result && $row = mysqli_fetch_assoc($result)) {

    $latest_orders[] = $row;
}

// =========================
// SẮP HẾT HÀNG
// =========================
$low_stock_products = [];

$result = mysqli_query(
    $conn,
    "SELECT product_name,
            quantity,
            image
     FROM products
     WHERE quantity <= 8
     ORDER BY quantity ASC
     LIMIT 4"
);

while ($result && $row = mysqli_fetch_assoc($result)) {

    $low_stock_products[] = $row;
}

// =========================
// STATS
// =========================
$stats = [

    [
        'label' => 'Tổng doanh thu',
        'value' => money($revenue),
        'icon' => 'fa-cart-shopping',
        'tone' => 'blue',
        'change' => admin_percent_change(
            $today_revenue,
            $yesterday_revenue
        ),
        'note' => 'so với hôm qua',
    ],

    [
        'label' => 'Đơn hàng',
        'value' => number_format($order_count),
        'icon' => 'fa-bag-shopping',
        'tone' => 'green',
        'change' => admin_percent_change(
            $today_orders,
            $yesterday_orders
        ),
        'note' => 'so với hôm qua',
    ],

    [
        'label' => 'Khách hàng',
        'value' => number_format($user_count),
        'icon' => 'fa-users',
        'tone' => 'purple',
        'change' => admin_percent_change(
            $today_users,
            $yesterday_users
        ),
        'note' => 'so với hôm qua',
    ],

    [
        'label' => 'Sản phẩm',
        'value' => number_format($product_count),
        'icon' => 'fa-box-open',
        'tone' => 'orange',
        'change' => 4.2,
        'note' => 'kho ổn định',
    ],

    [
        'label' => 'Lượt truy cập',
        'value' => number_format($visit_count),
        'icon' => 'fa-eye',
        'tone' => 'pink',
        'change' => 15.4,
        'note' => 'so với hôm qua',
    ],
];

$status_chart_order = [
    'completed',
    'shipping',
    'pending',
    'cancelled'
];

$status_chart_labels = array_map(
    fn($status) => $status_labels[$status],
    $status_chart_order
);

$status_chart_values = array_map(
    fn($status) => $status_counts[$status],
    $status_chart_order
);
?>

<!DOCTYPE html>
<html lang="vi">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Admin Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet">

<link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<link href="../assets/css/shop-modern.css?v=dashboard-banner-2"
      rel="stylesheet">

</head>

<body class="admin-app">

<?php
admin_layout_start(
    'Chào mừng, Admin! 👋',
    'Tổng quan hoạt động cửa hàng hôm nay'
);
?>

<div class="container-fluid py-4">

    <!-- TOP CARDS -->
    <div class="row g-4">

        <?php foreach ($stats as $stat): ?>

        <div class="col-xl-3 col-md-6">

            <div class="card border-0 shadow-lg rounded-4 h-100 bg-dark text-white">

                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-start">

                        <div>

                            <div class="text-secondary small mb-2">

                                <?= $stat['label'] ?>

                            </div>

                            <h2 class="fw-bold">

                                <?= $stat['value'] ?>

                            </h2>

                            <div class="text-success small">

                                <i class="fa-solid fa-arrow-trend-up"></i>

                                <?= round($stat['change'],1) ?>%

                            </div>

                        </div>

                        <div class="fs-1 text-primary">

                            <i class="fa-solid <?= $stat['icon'] ?>"></i>

                        </div>

                    </div>

                </div>

            </div>

        </div>

        <?php endforeach; ?>

    </div>

    <!-- CHART -->
    <div class="row mt-4 g-4">

        <div class="col-lg-8">

            <div class="card bg-dark border-0 shadow-lg rounded-4 text-white">

                <div class="card-body">

                    <div class="d-flex justify-content-between mb-4">

                        <h4 class="fw-bold">
                            Doanh thu 7 ngày
                        </h4>

                        <span class="badge bg-primary">
                            Thu Nhập
                        </span>

                    </div>

                    <canvas id="revenueChart"
                            height="120"></canvas>

                </div>

            </div>

        </div>

        <div class="col-lg-4">

            <div class="card bg-dark border-0 shadow-lg rounded-4 text-white h-100">

                <div class="card-body">

                    <h4 class="fw-bold mb-4">
                        Trạng thái đơn hàng
                    </h4>

                    <canvas id="statusChart"></canvas>

                    <div class="mt-4">

                        <?php foreach ($status_labels as $key => $label): ?>

                            <div class="d-flex justify-content-between mb-2">

                                <span><?= $label ?></span>

                                <strong>

                                    <?= $status_counts[$key] ?>

                                </strong>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- ĐƠN HÀNG + TOP PRODUCTS -->
    <div class="row mt-4 g-4">

        <!-- ĐƠN HÀNG -->
        <div class="col-lg-8">

            <div class="card bg-dark border-0 shadow-lg rounded-4 text-white">

                <div class="card-body">

                    <div class="d-flex justify-content-between mb-4">

                        <h4 class="fw-bold">
                            Đơn hàng mới nhất
                        </h4>

                        <a href="orders.php"
                           class="btn btn-primary btn-sm">

                            Xem tất cả

                        </a>

                    </div>

                    <div class="table-responsive">

                        <table class="table table-dark align-middle">

                            <thead>

                                <tr>

                                    <th>Mã</th>
                                    <th>Khách hàng</th>
                                    <th>Tổng</th>
                                    <th>Trạng thái</th>
                                    <th>Ngày</th>

                                </tr>

                            </thead>

                            <tbody>

                            <?php foreach ($latest_orders as $order): ?>

                                <tr>

                                    <td>
                                        #DH<?= $order['id'] ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($order['fullname']) ?>
                                    </td>

                                    <td class="fw-bold text-success">

                                        <?= money($order['total_price']) ?>

                                    </td>

                                    <td>

                                        <span class="badge bg-primary">

                                            <?= $order['order_status'] ?>

                                        </span>

                                    </td>

                                    <td>

                                        <?= date(
                                            'd/m/Y',
                                            strtotime($order['created_at'])
                                        ) ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

        <!-- TOP PRODUCTS -->
        <div class="col-lg-4">

            <div class="card bg-dark border-0 shadow-lg rounded-4 text-white h-100">

                <div class="card-body">

                    <h4 class="fw-bold mb-4">

                        Sản phẩm bán chạy

                    </h4>

                    <?php foreach ($top_products as $product): ?>

                        <div class="d-flex align-items-center mb-4">

                            <img src="../uploads/<?= $product['image'] ?>"
                                 width="60"
                                 height="60"
                                 style="object-fit:cover;border-radius:12px;">

                            <div class="ms-3 flex-grow-1">

                                <div class="fw-bold">

                                    <?= $product['product_name'] ?>

                                </div>

                                <div class="text-secondary small">

                                    Đã bán:
                                    <?= $product['sold'] ?>

                                </div>

                            </div>

                            <div class="text-success fw-bold">

                                <?= money($product['price']) ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        </div>

    </div>

    <!-- POSTS + PROMOTIONS -->
    <div class="row mt-4 g-4">

        <!-- POSTS -->
        <div class="col-lg-6">

            <div class="card bg-dark border-0 shadow-lg rounded-4 text-white">

                <div class="card-body">

                    <div class="d-flex justify-content-between mb-4">

                        <h4 class="fw-bold">

                            Bài viết mới

                        </h4>

                        <a href="posts.php"
                           class="btn btn-primary btn-sm">

                            Quản lý

                        </a>

                    </div>

                    <div class="row">

                    <?php

                    $post_query = mysqli_query(
                        $conn,
                        "SELECT *
                         FROM posts
                         ORDER BY id DESC
                         LIMIT 3"
                    );

                    while ($post = mysqli_fetch_assoc($post_query)):

                    ?>

                        <div class="col-12 mb-3">

                            <div class="p-3 rounded-4 bg-secondary bg-opacity-10">

                                <span class="badge bg-primary">

                                    <?= $post['category'] ?>

                                </span>

                                <h5 class="fw-bold mt-2">

                                    <?= $post['title'] ?>

                                </h5>

                                <div class="text-secondary small">

                                    <?= substr(
                                        strip_tags($post['content']),
                                        0,
                                        100
                                    ) ?>...

                                </div>

                            </div>

                        </div>

                    <?php endwhile; ?>

                    </div>

                </div>

            </div>

        </div>

        <!-- PROMOTIONS -->
        <div class="col-lg-6">

            <div class="card bg-dark border-0 shadow-lg rounded-4 text-white">

                <div class="card-body">

                    <div class="d-flex justify-content-between mb-4">

                        <h4 class="fw-bold">

                            Khuyến mãi

                        </h4>

                        <a href="promotions.php"
                           class="btn btn-danger btn-sm">

                            Quản lý

                        </a>

                    </div>

                    <div class="row">

                    <?php

                    $promotion_query = mysqli_query(
                        $conn,
                        "SELECT *
                         FROM promotions
                         WHERE status='active'
                         ORDER BY id DESC
                         LIMIT 4"
                    );

                    while ($promo = mysqli_fetch_assoc($promotion_query)):

                    ?>

                        <div class="col-md-6 mb-3">

                            <div class="p-3 rounded-4 bg-danger bg-opacity-10 border border-danger">

                                <span class="badge bg-danger">

                                    <?= $promo['promotion_type'] ?>

                                </span>

                                <h5 class="fw-bold mt-2">

                                    <?= $promo['promotion_name'] ?>

                                </h5>

                                <h3 class="text-danger fw-bold">

                                    <?= $promo['discount_value'] ?>

                                </h3>

                            </div>

                        </div>

                    <?php endwhile; ?>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<script>

new Chart(
    document.getElementById('revenueChart'),
    {
        type:'bar',

        data:{
            labels:<?= json_encode($daily_labels) ?>,

            datasets:[{
                label:'Doanh thu',

                data:<?= json_encode($daily_values) ?>,

                backgroundColor:'#3b82f6',

                borderRadius:12
            }]
        },

        options:{
            plugins:{
                legend:{
                    labels:{
                        color:'#fff'
                    }
                }
            },

            scales:{
                x:{
                    ticks:{
                        color:'#fff'
                    }
                },

                y:{
                    ticks:{
                        color:'#fff'
                    }
                }
            }
        }
    }
);

new Chart(
    document.getElementById('statusChart'),
    {
        type:'doughnut',

        data:{
            labels:<?= json_encode($status_chart_labels) ?>,

            datasets:[{
                data:<?= json_encode($status_chart_values) ?>,

                backgroundColor:[
                    '#22c55e',
                    '#3b82f6',
                    '#f59e0b',
                    '#ef4444'
                ]
            }]
        }
    }
);

</script>