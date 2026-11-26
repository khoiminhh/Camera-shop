<?php
function admin_current_file()
{
    return basename($_SERVER['SCRIPT_NAME'] ?? '');
}

function admin_nav_items()
{
    return [
        ['file' => 'index.php', 'label' => 'Tổng quan', 'icon' => 'fa-gauge-high'],
        ['file' => 'products.php', 'label' => 'Sản phẩm', 'icon' => 'fa-camera', 'chevron' => true],
        ['file' => 'categories.php', 'label' => 'Danh mục', 'icon' => 'fa-folder-tree'],
        ['file' => 'orders.php', 'label' => 'Đơn hàng', 'icon' => 'fa-bag-shopping', 'chevron' => true],
        ['file' => 'users.php', 'label' => 'Khách hàng', 'icon' => 'fa-users'],
        ['file' => 'reports.php', 'label' => 'Báo cáo', 'icon' => 'fa-chart-column', 'chevron' => true],
        ['file' => 'promotions.php', 'label' => 'Khuyến mãi', 'icon' => 'fa-tags'],
        ['file' => 'posts.php', 'label' => 'Bài viết', 'icon' => 'fa-newspaper'],
        ['file' => 'reviews.php', 'label' => 'Đánh giá', 'icon' => 'fa-star'],
        ['file' => 'inventory.php', 'label' => 'Kho hàng', 'icon' => 'fa-boxes-stacked'],
        ['file' => 'employees.php', 'label' => 'Nhân viên', 'icon' => 'fa-user-tie'],
        ['file' => 'settings.php', 'label' => 'Cài đặt', 'icon' => 'fa-gear'],
    ];
}

function admin_layout_start($title, $subtitle = '')
{
    $current = admin_current_file();
    $admin_name = $_SESSION['fullname'] ?? 'Admin';
    $avatar_letter = function_exists('mb_substr') ? mb_substr($admin_name, 0, 1, 'UTF-8') : substr($admin_name, 0, 1);
    ?>
    <aside class="admin-sidebar">
        <div class="admin-brand">
            <span class="admin-brand-icon"><i class="fa-solid fa-camera"></i></span>
            <div>
                <div class="admin-brand-title">Camera Shop</div>
                <div class="admin-brand-subtitle">Admin Panel</div>
            </div>
        </div>

        <nav class="admin-nav">
            <?php foreach (admin_nav_items() as $item): ?>
                <?php $active = $current === $item['file'] ? 'active' : ''; ?>
                <a class="<?= e($active) ?>" href="<?= e($item['file']) ?>">
                    <i class="fa-solid <?= e($item['icon']) ?>"></i>
                    <span><?= e($item['label']) ?></span>
                    <?php if (!empty($item['chevron'])): ?>
                        <i class="fa-solid fa-chevron-down admin-nav-chevron"></i>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
            <a href="../index.php"><i class="fa-solid fa-store"></i><span>Xem cửa hàng</span></a>
            <a href="../pages/logout.php"><i class="fa-solid fa-right-from-bracket"></i><span>Đăng xuất</span></a>
        </nav>

        <div class="admin-sidebar-card">
            <div class="sidebar-camera-art">
                <i class="fa-solid fa-video"></i>
                <i class="fa-solid fa-camera-retro"></i>
            </div>
            <div class="fw-bold">Quản lý cửa hàng nhanh chóng, hiệu quả!</div>
            <a href="../index.php" class="btn btn-primary btn-sm mt-3">
                Xem cửa hàng <i class="fa-solid fa-arrow-up-right-from-square"></i>
            </a>
        </div>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <button class="admin-menu-btn" type="button" aria-label="Mở menu"><i class="fa-solid fa-bars"></i></button>
            <div>
                <h1><?= e($title) ?></h1>
                <?php if ($subtitle !== ''): ?>
                    <p><?= e($subtitle) ?></p>
                <?php endif; ?>
            </div>
            <form class="admin-search" action="search.php" method="get">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input name="q" type="search" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Tìm kiếm (sản phẩm, đơn hàng, khách hàng...)">
                <button type="submit" aria-label="Tìm kiếm"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
            <div class="admin-actions">
                <span class="admin-bell"><i class="fa-regular fa-bell"></i><b>8</b></span>
                <div class="admin-user">
                    <span class="admin-avatar"><?= e($avatar_letter) ?></span>
                    <div>
                        <div class="fw-bold"><?= e($admin_name) ?></div>
                        <div class="text-muted small">Quản trị viên</div>
                    </div>
                    <i class="fa-solid fa-chevron-down small text-primary"></i>
                </div>
            </div>
        </header>
        <section class="admin-content">
    <?php
}

function admin_layout_end()
{
    ?>
        </section>
    </main>
    <?php
}
?>
