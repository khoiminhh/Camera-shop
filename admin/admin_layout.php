<?php
function admin_current_file()
{
    return basename($_SERVER['SCRIPT_NAME'] ?? '');
}

function admin_nav_items()
{
    return [
        ['file' => 'index.php', 'label' => 'Tổng quan', 'icon' => 'fa-gauge-high'],
        [
            'file' => 'products.php', 'label' => 'Sản phẩm', 'icon' => 'fa-camera',
            'children' => [
                ['file' => 'products.php', 'label' => 'Danh sách sản phẩm'],
                ['file' => 'add_product.php', 'label' => 'Thêm sản phẩm'],
                ['file' => 'categories.php', 'label' => 'Danh mục'],
            ],
        ],
        [
            'file' => 'orders.php', 'label' => 'Đơn hàng', 'icon' => 'fa-bag-shopping',
            'children' => [
                ['file' => 'orders.php', 'label' => 'Quản lý đơn hàng'],
                ['file' => 'sales_history.php', 'label' => 'Lịch sử bán hàng'],
            ],
        ],
        ['file' => 'users.php', 'label' => 'Khách hàng', 'icon' => 'fa-users'],
        [
            'file' => 'reports.php', 'label' => 'Báo cáo', 'icon' => 'fa-chart-column',
            'children' => [
                ['file' => 'reports.php?filter=day', 'active_file' => 'reports.php', 'filter' => 'day', 'label' => 'Theo ngày'],
                ['file' => 'reports.php?filter=month', 'active_file' => 'reports.php', 'filter' => 'month', 'label' => 'Theo tháng'],
                ['file' => 'reports.php?filter=year', 'active_file' => 'reports.php', 'filter' => 'year', 'label' => 'Theo năm'],
            ],
        ],
        ['file' => 'promotions.php', 'label' => 'Khuyến mãi', 'icon' => 'fa-tags'],
        ['file' => 'posts.php', 'label' => 'Bài viết', 'icon' => 'fa-newspaper'],
        ['file' => 'reviews.php', 'label' => 'Đánh giá', 'icon' => 'fa-star'],
        [
            'file' => 'inventory.php', 'label' => 'Kho hàng', 'icon' => 'fa-boxes-stacked',
            'children' => [
                ['file' => 'inventory.php', 'label' => 'Tồn kho'],
                ['file' => 'purchase_invoice.php', 'label' => 'Phiếu nhập hàng'],
            ],
        ],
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
                <?php
                $children = $item['children'] ?? [];
                $child_is_active = false;
                foreach ($children as $child) {
                    $child_file = $child['active_file'] ?? basename(parse_url($child['file'], PHP_URL_PATH));
                    $filter_matches = !isset($child['filter']) || ($_GET['filter'] ?? 'day') === $child['filter'];
                    if ($current === $child_file && $filter_matches) {
                        $child_is_active = true;
                        break;
                    }
                }
                $active = ($current === $item['file'] || $child_is_active) ? 'active' : '';
                $expanded = $children && $active !== '';
                $group_id = 'admin-nav-' . preg_replace('/[^a-z0-9-]/i', '-', $item['file']);
                ?>
                <?php if ($children): ?>
                    <div class="admin-nav-group <?= $expanded ? 'open' : '' ?>">
                        <div class="admin-nav-group-head">
                            <a class="<?= e($active) ?>" href="<?= e($item['file']) ?>">
                                <i class="fa-solid <?= e($item['icon']) ?>"></i>
                                <span><?= e($item['label']) ?></span>
                            </a>
                            <button class="admin-nav-toggle" type="button" aria-label="<?= $expanded ? 'Đóng' : 'Mở' ?> mục <?= e($item['label']) ?>" data-label="<?= e($item['label']) ?>" aria-expanded="<?= $expanded ? 'true' : 'false' ?>" aria-controls="<?= e($group_id) ?>">
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                        </div>
                        <div class="admin-subnav" id="<?= e($group_id) ?>" <?= $expanded ? '' : 'hidden' ?>>
                            <?php foreach ($children as $child): ?>
                                <?php
                                $child_file = $child['active_file'] ?? basename(parse_url($child['file'], PHP_URL_PATH));
                                $filter_matches = !isset($child['filter']) || ($_GET['filter'] ?? 'day') === $child['filter'];
                                $child_active = $current === $child_file && $filter_matches;
                                ?>
                                <a class="<?= $child_active ? 'active' : '' ?>" href="<?= e($child['file']) ?>"><?= e($child['label']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <a class="<?= e($active) ?>" href="<?= e($item['file']) ?>">
                        <i class="fa-solid <?= e($item['icon']) ?>"></i>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endif; ?>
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
            <button class="admin-menu-btn" type="button" aria-label="Thu gọn menu" aria-expanded="true"><i class="fa-solid fa-bars"></i></button>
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
                <div class="admin-user-menu-wrap">
                <button class="admin-user admin-user-toggle" id="adminUserToggle" type="button" aria-expanded="false" aria-controls="adminUserMenu">
                    <span class="admin-avatar"><?= e($avatar_letter) ?></span>
                    <div>
                        <div class="fw-bold"><?= e($admin_name) ?></div>
                        <div class="text-muted small">Quản trị viên</div>
                    </div>
                    <i class="fa-solid fa-chevron-down small text-primary"></i>
                </button>
                <div class="admin-user-menu" id="adminUserMenu" hidden>
                    <a href="users.php?edit=<?= (int) ($_SESSION['user_id'] ?? 0) ?>"><i class="fa-regular fa-user"></i> Tài khoản của tôi</a>
                    <a href="settings.php"><i class="fa-solid fa-gear"></i> Cài đặt</a>
                    <a href="../pages/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Đăng xuất</a>
                </div>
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
    <script>
    const syncMobileAdminSidebar = () => {
        const isMobile = window.matchMedia('(max-width: 767.98px)').matches;
        const hasOpenGroup = Boolean(document.querySelector('.admin-nav-group.open'));
        document.body.classList.toggle('admin-sidebar-expanded', isMobile && hasOpenGroup);
    };
    syncMobileAdminSidebar();
    window.addEventListener('resize', syncMobileAdminSidebar);

    document.querySelectorAll('.admin-nav-toggle').forEach(toggle => {
        toggle.addEventListener('click', () => {
            const panel = document.getElementById(toggle.getAttribute('aria-controls'));
            const open = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!open));
            toggle.setAttribute('aria-label', `${open ? 'Mở' : 'Đóng'} mục ${toggle.dataset.label}`);
            toggle.closest('.admin-nav-group').classList.toggle('open', !open);
            panel.hidden = open;
            syncMobileAdminSidebar();
        });
    });

    const userToggle = document.getElementById('adminUserToggle');
    const userMenu = document.getElementById('adminUserMenu');
    if (userToggle && userMenu) {
        userToggle.addEventListener('click', () => {
            const open = userToggle.getAttribute('aria-expanded') === 'true';
            userToggle.setAttribute('aria-expanded', String(!open));
            userMenu.hidden = open;
        });
        document.addEventListener('click', event => {
            if (!event.target.closest('.admin-user-menu-wrap')) {
                userToggle.setAttribute('aria-expanded', 'false');
                userMenu.hidden = true;
            }
        });
    }

    const menuToggle = document.querySelector('.admin-menu-btn');
    if (menuToggle) {
        menuToggle.addEventListener('click', () => {
            document.body.classList.toggle('admin-sidebar-collapsed');
            const expanded = !document.body.classList.contains('admin-sidebar-collapsed');
            menuToggle.setAttribute('aria-expanded', String(expanded));
            menuToggle.setAttribute('aria-label', expanded ? 'Thu gọn menu' : 'Mở menu');
        });
    }
    </script>
    <?php
}
?>
