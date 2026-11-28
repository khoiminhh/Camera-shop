<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
require_once 'admin_layout.php';
require_admin();
ensure_admin_content_tables($conn);

$q = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';
$order_id = preg_replace('/\D+/', '', $q);

function admin_search_all($conn, $sql, $types = '', ...$params)
{
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return [];
    }

    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }

    return $rows;
}

$products = $orders = $users = $posts = $promotions = [];

if ($q !== '') {
    $products = admin_search_all(
        $conn,
        "SELECT products.id, products.product_name, products.brand, products.price, products.quantity, categories.category_name
         FROM products
         LEFT JOIN categories ON categories.id = products.category_id
         WHERE products.product_name LIKE ? OR products.brand LIKE ? OR categories.category_name LIKE ?
         ORDER BY products.id DESC
         LIMIT 8",
        'sss',
        $like,
        $like,
        $like
    );

    $orders = admin_search_all(
        $conn,
        "SELECT orders.id, orders.total_price, orders.order_status, orders.phone, orders.created_at, users.fullname, users.email
         FROM orders
         LEFT JOIN users ON users.id = orders.user_id
         WHERE orders.id = ? OR users.fullname LIKE ? OR users.email LIKE ? OR orders.phone LIKE ? OR orders.shipping_address LIKE ?
         ORDER BY orders.id DESC
         LIMIT 8",
        'issss',
        (int) $order_id,
        $like,
        $like,
        $like,
        $like
    );

    $users = admin_search_all(
        $conn,
        "SELECT id, fullname, email, phone, role, status
         FROM users
         WHERE fullname LIKE ? OR email LIKE ? OR phone LIKE ? OR address LIKE ?
         ORDER BY id DESC
         LIMIT 8",
        'ssss',
        $like,
        $like,
        $like,
        $like
    );

    $posts = admin_search_all(
        $conn,
        "SELECT id, title, category, status, published_at
         FROM posts
         WHERE title LIKE ? OR category LIKE ? OR content LIKE ?
         ORDER BY id DESC
         LIMIT 8",
        'sss',
        $like,
        $like,
        $like
    );

    $promotions = admin_search_all(
        $conn,
        "SELECT id, promotion_name, promotion_type, discount_value, status
         FROM promotions
         WHERE promotion_name LIKE ? OR promotion_type LIKE ? OR discount_value LIKE ?
         ORDER BY id DESC
         LIMIT 8",
        'sss',
        $like,
        $like,
        $like
    );
}

$total = count($products) + count($orders) + count($users) + count($posts) + count($promotions);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tìm kiếm admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body class="admin-app">
<?php admin_layout_start('Tìm kiếm', 'Trang chủ / Tìm kiếm'); ?>

<section class="dashboard-panel mb-4">
    <div class="admin-section-head">
        <div>
            <h2>Kết quả tìm kiếm</h2>
            <p><?= $q === '' ? 'Nhập từ khóa để tìm dữ liệu quản trị.' : 'Tìm thấy ' . (int) $total . ' kết quả cho "' . e($q) . '".' ?></p>
        </div>
    </div>
    <form class="admin-inline-form" method="GET">
        <input type="search" name="q" class="form-control admin-form-wide" value="<?= e($q) ?>" placeholder="Nhập tên sản phẩm, mã đơn, email, số điện thoại...">
        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Tìm kiếm</button>
    </form>
</section>

<?php if ($q !== ''): ?>
    <div class="admin-two-column">
        <section class="dashboard-panel">
            <div class="admin-section-head"><div><h2>Sản phẩm</h2><p><?= count($products) ?> kết quả gần nhất.</p></div><a href="products.php?q=<?= urlencode($q) ?>" class="btn btn-outline-primary btn-sm">Xem tất cả</a></div>
            <?php if (!$products): ?><div class="text-muted">Không có sản phẩm phù hợp.</div><?php endif; ?>
            <?php foreach ($products as $item): ?>
                <div class="d-flex justify-content-between gap-3 border-bottom py-2">
                    <div><strong><?= e($item['product_name']) ?></strong><div class="text-muted small"><?= e($item['brand']) ?> · <?= e($item['category_name'] ?? 'Chưa phân loại') ?></div></div>
                    <div class="text-end"><div><?= money($item['price']) ?></div><a href="edit_product.php?id=<?= (int) $item['id'] ?>" class="btn btn-outline-primary btn-sm mt-1"><i class="fa-solid fa-pen"></i></a></div>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="dashboard-panel">
            <div class="admin-section-head"><div><h2>Đơn hàng</h2><p><?= count($orders) ?> kết quả gần nhất.</p></div><a href="orders.php?q=<?= urlencode($q) ?>" class="btn btn-outline-primary btn-sm">Xem tất cả</a></div>
            <?php if (!$orders): ?><div class="text-muted">Không có đơn hàng phù hợp.</div><?php endif; ?>
            <?php foreach ($orders as $item): ?>
                <div class="d-flex justify-content-between gap-3 border-bottom py-2">
                    <div><strong>#DH<?= str_pad((string) $item['id'], 5, '0', STR_PAD_LEFT) ?></strong><div class="text-muted small"><?= e($item['fullname'] ?? 'Khách mua tại quầy') ?> · <?= e($item['phone']) ?></div></div>
                    <div class="text-end"><span class="admin-pill <?= e($item['order_status']) ?>"><?= e(admin_status_label($item['order_status'])) ?></span><div class="small mt-1"><?= money($item['total_price']) ?></div></div>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="dashboard-panel">
            <div class="admin-section-head"><div><h2>Khách hàng/Nhân viên</h2><p><?= count($users) ?> kết quả gần nhất.</p></div><a href="users.php?q=<?= urlencode($q) ?>" class="btn btn-outline-primary btn-sm">Xem tất cả</a></div>
            <?php if (!$users): ?><div class="text-muted">Không có tài khoản phù hợp.</div><?php endif; ?>
            <?php foreach ($users as $item): ?>
                <div class="d-flex justify-content-between gap-3 border-bottom py-2">
                    <div><strong><?= e($item['fullname']) ?></strong><div class="text-muted small"><?= e($item['email']) ?> · <?= e($item['phone']) ?></div></div>
                    <a href="<?= $item['role'] === 'admin' ? 'employees.php' : 'users.php' ?>?edit=<?= (int) $item['id'] ?>" class="btn btn-outline-primary btn-sm align-self-start"><i class="fa-solid fa-pen"></i></a>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="dashboard-panel">
            <div class="admin-section-head"><div><h2>Nội dung</h2><p><?= count($posts) + count($promotions) ?> kết quả bài viết/khuyến mãi.</p></div></div>
            <?php if (!$posts && !$promotions): ?><div class="text-muted">Không có nội dung phù hợp.</div><?php endif; ?>
            <?php foreach ($posts as $item): ?>
                <div class="d-flex justify-content-between gap-3 border-bottom py-2">
                    <div><strong><?= e($item['title']) ?></strong><div class="text-muted small">Bài viết · <?= e($item['category']) ?></div></div>
                    <a href="posts.php?edit=<?= (int) $item['id'] ?>" class="btn btn-outline-primary btn-sm align-self-start"><i class="fa-solid fa-pen"></i></a>
                </div>
            <?php endforeach; ?>
            <?php foreach ($promotions as $item): ?>
                <div class="d-flex justify-content-between gap-3 border-bottom py-2">
                    <div><strong><?= e($item['promotion_name']) ?></strong><div class="text-muted small">Khuyến mãi · <?= e($item['promotion_type']) ?> · <?= e($item['discount_value']) ?></div></div>
                    <a href="promotions.php?edit=<?= (int) $item['id'] ?>" class="btn btn-outline-primary btn-sm align-self-start"><i class="fa-solid fa-pen"></i></a>
                </div>
            <?php endforeach; ?>
        </section>
    </div>
<?php endif; ?>

<?php admin_layout_end(); ?>
</body>
</html>
