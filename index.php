<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'admin/admin_helpers.php';
ensure_customer_shop_tables($conn);
ensure_admin_content_tables($conn);

$cart_count = array_sum($_SESSION['cart'] ?? []);
$customer_name = $_SESSION['fullname'] ?? 'khách hàng';
$logged_in = is_logged_in();

$promotions = [];
$promotion_result = mysqli_query(
    $conn,
    "SELECT promotion_name, promotion_type, discount_value, start_date, end_date,
            CASE
                WHEN start_date > CURRENT_DATE THEN 'upcoming'
                WHEN start_date IS NULL AND status = 'upcoming' THEN 'upcoming'
                ELSE 'active'
            END AS status
     FROM promotions
     WHERE status IN ('active', 'upcoming')
       AND (end_date IS NULL OR end_date >= CURRENT_DATE)
       AND (start_date IS NULL OR start_date <= CURRENT_DATE OR status = 'upcoming')
     ORDER BY
        CASE WHEN start_date IS NOT NULL AND start_date > CURRENT_DATE THEN 1 ELSE 0 END,
        COALESCE(start_date, CURRENT_DATE) ASC,
        id DESC
     LIMIT 3"
);

while ($promotion_result && $promotion = mysqli_fetch_assoc($promotion_result)) {
    $promotions[] = $promotion;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Camera Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
    <link href="assets/css/storefront-enterprise.css?v=4" rel="stylesheet">
    <style>
        body { background:#eef3f8; }
        .filter-panel {
            background:#fff;
            border:1px solid rgba(15, 23, 42, .08);
            border-radius:14px;
            box-shadow:0 10px 30px rgba(15, 23, 42, .06);
        }
        .product-card {
            border:none;
            border-radius:14px;
            overflow:hidden;
            transition:.3s;
            height:100%;
        }
        .product-card:hover {
            transform:translateY(-4px);
            box-shadow:0 10px 30px rgba(0,0,0,.08);
        }
        .product-card img {
            height:230px;
            object-fit:cover;
            background:#f8fafc;
        }
        .review-box {
            background:#f8fafc;
            border-radius:10px;
            padding:12px;
        }
        .review-list {
            max-height:160px;
            overflow:auto;
        }
        .compare-tray {
            position:fixed;
            bottom:20px;
            left:50%;
            transform:translateX(-50%);
            width:min(1100px,95%);
            background:#fff;
            border-radius:18px;
            padding:20px;
            box-shadow:0 10px 40px rgba(0,0,0,.15);
            z-index:999;
            display:none;
        }
        .compare-tray.show { display:block; }
        .compare-item {
            min-width:220px;
            border:1px solid #eee;
            border-radius:10px;
            padding:12px;
        }
        .chat-box {
            position:fixed;
            right:20px;
            bottom:20px;
            width:330px;
            z-index:998;
        }
        .chat-messages {
            height:260px;
            overflow:auto;
            background:#f8fafc;
        }
        .pagination-wrap {
            min-height:38px;
        }
        @media (max-width: 576px) {
            .chat-box {
                left:12px;
                right:12px;
                width:auto;
            }
            .compare-tray {
                bottom:12px;
            }
        }
    </style>
</head>
<body>
<div class="store-promo-bar"><div class="container"><span><i class="fa-solid fa-truck-fast"></i> Giao hàng toàn quốc</span><span class="promo-divider">·</span><span>Bảo hành chính hãng đến 24 tháng</span><span class="promo-divider">·</span><span>Tư vấn lắp đặt miễn phí</span></div></div>
<nav class="navbar navbar-dark bg-dark shadow-sm store-nav">
    <div class="container store-nav-inner">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php"><span class="brand-mark"><i class="fa-solid fa-camera"></i></span><span class="brand-wordmark">CAMERA<span>SHOP</span><small>AN TÂM MỌI GÓC NHÌN</small></span></a>
        <div class="store-nav-links"><a href="#san-pham">Sản phẩm</a><a href="#cam-ket">Dịch vụ</a><?php if (is_admin()): ?><a href="admin/index.php" class="store-admin-link"><i class="fa-solid fa-chart-line"></i> Quản trị</a><?php endif; ?></div>
        <div class="store-actions">
            <?php if ($logged_in): ?><a href="pages/orders.php" class="store-icon-link"><i class="fa-regular fa-clipboard"></i><span>Đơn hàng</span></a><?php endif; ?>
            <a href="cart.php" class="store-icon-link"><i class="fa-solid fa-bag-shopping"></i><span>Giỏ hàng <b id="cartCount"><?= (int) $cart_count ?></b></span></a>
            <?php if ($logged_in): ?>
                <a href="<?= is_admin() ? 'admin/index.php' : 'pages/orders.php' ?>" class="store-account-link"><i class="fa-regular fa-user"></i><span><?= e($customer_name) ?></span></a>
                <a href="pages/logout.php" class="store-logout" title="Đăng xuất"><i class="fa-solid fa-right-from-bracket"></i><span>Đăng xuất</span></a>
            <?php else: ?>
                <a href="pages/login.php?redirect=../checkout.php" class="store-login">Đăng nhập</a>
                <a href="pages/register.php?redirect=../checkout.php" class="store-register">Tạo tài khoản</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main>
    <section class="store-hero"><div class="container store-hero-inner"><div class="store-hero-copy"><div class="eyebrow"><span></span> GIẢI PHÁP AN NINH THÔNG MINH</div><h1>An tâm mỗi ngày,<br><em>vẹn tròn mọi góc nhìn.</em></h1><p>Camera chính hãng, tư vấn đúng nhu cầu và đồng hành tận tâm từ lúc chọn mua đến khi lắp đặt.</p><div class="store-hero-actions"><a href="#san-pham" class="hero-primary">Khám phá sản phẩm <i class="fa-solid fa-arrow-right"></i></a><a href="tel:1900636018" class="hero-phone"><i class="fa-solid fa-phone"></i><span><small>Tư vấn miễn phí</small><b>1900 636 018</b></span></a></div><div class="hero-assurance"><span><i class="fa-solid fa-circle-check"></i> Chính hãng 100%</span><span><i class="fa-solid fa-circle-check"></i> Đổi mới 30 ngày</span></div></div><div class="store-hero-visual"><div class="hero-glow"></div><img src="assets/images/camera-hero-modern.png" alt="Giải pháp camera an ninh hiện đại"><div class="hero-floating-card"><span class="floating-icon"><i class="fa-solid fa-shield-halved"></i></span><span><b>Bảo vệ 24/7</b><small>An toàn trong tầm tay</small></span><i class="fa-solid fa-arrow-up-right-from-square"></i></div><div class="hero-counter"><b>24<span>/7</span></b><small>An tâm kết nối</small></div></div></div></section>
    <section class="container trust-strip" id="cam-ket"><div><i class="fa-solid fa-certificate"></i><span><b>Sản phẩm chính hãng</b><small>Nguồn gốc rõ ràng</small></span></div><div><i class="fa-solid fa-screwdriver-wrench"></i><span><b>Lắp đặt chuyên nghiệp</b><small>Đội ngũ kỹ thuật tận tâm</small></span></div><div><i class="fa-solid fa-rotate-left"></i><span><b>Đổi trả dễ dàng</b><small>Hỗ trợ trong 30 ngày</small></span></div><div><i class="fa-solid fa-headset"></i><span><b>Hỗ trợ dài lâu</b><small>Luôn sẵn sàng trợ giúp</small></span></div></section>
    <div class="container store-catalog" id="san-pham"><div class="catalog-heading"><div><div class="eyebrow dark-eyebrow">CHỌN CAMERA PHÙ HỢP</div><h2>Giải pháp cho mọi không gian</h2><p>Tìm nhanh thiết bị an ninh phù hợp với ngôi nhà và doanh nghiệp của bạn.</p></div><div id="productStatus" class="product-status"><span class="status-dot"></span> Đang tải sản phẩm...</div></div>
    <div class="quick-categories"><button type="button" data-search-term="trong nhà"><span><i class="fa-solid fa-house"></i></span> Camera trong nhà <i class="fa-solid fa-arrow-right"></i></button><button type="button" data-search-term="ngoài trời"><span><i class="fa-solid fa-cloud-sun"></i></span> Camera ngoài trời <i class="fa-solid fa-arrow-right"></i></button><button type="button" data-search-term="wifi"><span><i class="fa-solid fa-wifi"></i></span> Camera Wi-Fi <i class="fa-solid fa-arrow-right"></i></button><button type="button" data-search-term="360"><span><i class="fa-solid fa-rotate"></i></span> Camera 360° <i class="fa-solid fa-arrow-right"></i></button></div>

    <?php if ($promotions): ?>
        <section class="row g-3 mb-4">
            <?php foreach ($promotions as $promotion): ?>
                <div class="col-md-4">
                    <div class="bg-white border rounded shadow-sm p-3 h-100">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="text-primary fw-semibold small"><?= e($promotion['promotion_type']) ?></div>
                                <h5 class="fw-bold mb-2"><?= e($promotion['promotion_name']) ?></h5>
                            </div>
                            <span class="badge <?= $promotion['status'] === 'active' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                <?= $promotion['status'] === 'active' ? 'Đang diễn ra' : 'Sắp diễn ra' ?>
                            </span>
                        </div>
                        <div class="fs-4 fw-bold text-danger"><?= e($promotion['discount_value']) ?></div>
                        <div class="text-muted small">
                            <?= e(($promotion['start_date'] ?: '--') . ' - ' . ($promotion['end_date'] ?: '--')) ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <form id="filterForm" class="filter-panel p-3 p-md-4 mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label fw-semibold" for="searchInput">Tìm kiếm</label>
                <input id="searchInput" name="q" type="search" class="form-control" placeholder="Tên, hãng, độ phân giải, danh mục...">
            </div>
            <div class="col-sm-6 col-md-3">
                <label class="form-label fw-semibold" for="categoryFilter">Danh mục</label>
                <select id="categoryFilter" name="category_id" class="form-select">
                    <option value="">Tất cả danh mục</option>
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <label class="form-label fw-semibold" for="brandFilter">Hãng</label>
                <select id="brandFilter" name="brand" class="form-select">
                    <option value="">Tất cả hãng</option>
                </select>
            </div>
            <div class="col-sm-6 col-md-3">
                <label class="form-label fw-semibold" for="sortFilter">Sắp xếp</label>
                <select id="sortFilter" name="sort" class="form-select">
                    <option value="newest">Mới nhất</option>
                    <option value="price_asc">Giá tăng dần</option>
                    <option value="price_desc">Giá giảm dần</option>
                    <option value="name_asc">Tên A-Z</option>
                    <option value="stock_desc">Tồn kho nhiều</option>
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <label class="form-label fw-semibold" for="minPrice">Giá từ</label>
                <input id="minPrice" name="min_price" type="number" min="0" step="1000" class="form-control" placeholder="0">
            </div>
            <div class="col-sm-6 col-md-2">
                <label class="form-label fw-semibold" for="maxPrice">Giá đến</label>
                <input id="maxPrice" name="max_price" type="number" min="0" step="1000" class="form-control" placeholder="5000000">
            </div>
            <div class="col-sm-6 col-md-3">
                <label class="form-label fw-semibold" for="stockFilter">Tình trạng</label>
                <select id="stockFilter" name="stock" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="available">Còn hàng</option>
                    <option value="low">Sắp hết</option>
                    <option value="out">Hết hàng</option>
                </select>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="form-check mb-2">
                    <input id="wishlistOnly" name="wishlist_only" value="1" class="form-check-input" type="checkbox">
                    <label class="form-check-label fw-semibold" for="wishlistOnly">Chỉ sản phẩm đã thích</label>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1" type="submit">Tìm</button>
                    <button id="resetFilters" class="btn btn-outline-secondary" type="button">Xóa lọc</button>
                </div>
            </div>
        </div>
    </form>

    <div id="productGrid" class="row g-4"></div>
    <div id="pagination" class="pagination-wrap d-flex justify-content-center mt-4"></div>
    </div>
</main>

<footer class="store-footer"><div class="container"><div class="footer-main"><div class="footer-brand"><a class="navbar-brand fw-bold d-flex align-items-center" href="index.php"><span class="brand-mark"><i class="fa-solid fa-camera"></i></span><span class="brand-wordmark">CAMERA<span>SHOP</span><small>AN TÂM MỌI GÓC NHÌN</small></span></a><p>Thiết bị an ninh chính hãng và giải pháp giám sát phù hợp cho gia đình, cửa hàng và doanh nghiệp.</p></div><div><h3>Hỗ trợ khách hàng</h3><a href="pages/orders.php">Theo dõi đơn hàng</a><a href="#cam-ket">Chính sách bảo hành</a><a href="#cam-ket">Hướng dẫn mua hàng</a></div><div><h3>Liên hệ</h3><p><i class="fa-solid fa-phone"></i> 1900 636 018</p><p><i class="fa-solid fa-envelope"></i> hello@camerashop.vn</p><p><i class="fa-solid fa-location-dot"></i> TP. Hồ Chí Minh, Việt Nam</p></div><div class="footer-news"><h3>An tâm kết nối</h3><p>Đội ngũ tư vấn sẵn sàng giúp bạn chọn đúng giải pháp.</p><a href="tel:1900636018">Gọi tư vấn <i class="fa-solid fa-arrow-right"></i></a></div></div><div class="footer-bottom"><span>© <?= date('Y') ?> Camera Shop. Bảo lưu mọi quyền.</span><span>Giải pháp an ninh cho cuộc sống hiện đại</span></div></div></footer>

<section id="compareTray" class="compare-tray">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <div class="fw-bold">So sánh nhanh</div>
            <small class="text-muted">Chọn tối đa 3 sản phẩm</small>
        </div>
        <button id="clearCompare" class="btn btn-outline-secondary btn-sm">Xóa so sánh</button>
    </div>
    <div id="compareItems" class="d-flex gap-2 overflow-auto"></div>
</section>

<section class="chat-box">
    <div class="card border-0 shadow">
        <div class="card-header bg-dark text-white d-flex justify-content-between">
            <span>Live chat</span>
            <button id="toggleChat" class="btn btn-sm btn-outline-light">Ẩn</button>
        </div>
        <div id="chatBody">
            <div id="chatMessages" class="chat-messages p-3 small"></div>
            <form id="chatForm" class="d-flex gap-2 p-3 border-top">
                <input id="chatInput" class="form-control" placeholder="Nhập tin nhắn...">
                <button class="btn btn-primary">Gửi</button>
            </form>
        </div>
    </div>
</section>

<script>
let currentPage = 1;
let filtersLoaded = false;
const isLoggedIn = <?= $logged_in ? 'true' : 'false' ?>;

const comparedProducts = new Map();
const visibleProducts = new Map();
const productGrid = document.getElementById('productGrid');
const pagination = document.getElementById('pagination');
const filterForm = document.getElementById('filterForm');

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({
        '&':'&amp;',
        '<':'&lt;',
        '>':'&gt;',
        '"':'&quot;',
        "'":'&#039;'
    }[char]));
}

function stockBadge(product) {
    if (product.quantity <= 0) {
        return '<span class="badge bg-secondary">Hết hàng</span>';
    }

    if (product.quantity <= 5) {
        return `<span class="badge bg-warning text-dark">Sắp hết ${product.quantity}</span>`;
    }

    return `<span class="badge bg-success">Còn ${product.quantity}</span>`;
}

function buildProductUrl(page = 1) {
    const params = new URLSearchParams(new FormData(filterForm));

    for (const [key, value] of [...params.entries()]) {
        if (value === '') {
            params.delete(key);
        }
    }

    params.set('page', page);
    return `api/products.php?${params.toString()}`;
}

function fillSelect(selectId, items, labelKey = null) {
    const select = document.getElementById(selectId);
    const currentValue = select.value;
    const firstOption = select.options[0].outerHTML;

    select.innerHTML = firstOption + items.map(item => {
        const value = typeof item === 'object' ? item.id : item;
        const label = typeof item === 'object' ? item[labelKey] : item;
        return `<option value="${escapeHtml(value)}">${escapeHtml(label)}</option>`;
    }).join('');

    select.value = [...select.options].some(option => option.value === currentValue) ? currentValue : '';
}

function updateFilters(data) {
    if (!data.filters || filtersLoaded) {
        return;
    }

    fillSelect('categoryFilter', data.filters.categories || [], 'name');
    fillSelect('brandFilter', data.filters.brands || []);
    filtersLoaded = true;
}

function renderPagination(page, pages) {
    if (pages <= 1) {
        pagination.innerHTML = '';
        return;
    }

    const start = Math.max(1, page - 2);
    const end = Math.min(pages, page + 2);
    const buttons = [];

    buttons.push(`<button class="btn btn-sm btn-outline-primary" data-page="${page - 1}" ${page <= 1 ? 'disabled' : ''}>Trước</button>`);
    for (let i = start; i <= end; i++) {
        buttons.push(`<button class="btn btn-sm ${i === page ? 'btn-primary' : 'btn-outline-primary'}" data-page="${i}">${i}</button>`);
    }
    buttons.push(`<button class="btn btn-sm btn-outline-primary" data-page="${page + 1}" ${page >= pages ? 'disabled' : ''}>Sau</button>`);

    pagination.innerHTML = `<div class="btn-group">${buttons.join('')}</div>`;
}

async function loadReviews(productId) {
    const response = await fetch(`api/reviews.php?product_id=${productId}`);
    const data = await response.json();
    const box = document.getElementById(`review-list-${productId}`);

    if (!box) {
        return;
    }

    if (!data.length) {
        box.innerHTML = '<div class="text-muted">Chưa có đánh giá</div>';
        return;
    }

    box.innerHTML = data.map(review => `
        <div class="border rounded p-2 mb-2 bg-white">
            <div class="fw-bold">${escapeHtml(review.customer_name)}</div>
            <div class="text-warning">${'★'.repeat(Number(review.rating || 0))}</div>
            <div>${escapeHtml(review.review_text)}</div>
        </div>
    `).join('');
}

function renderCompareTray() {
    const tray = document.getElementById('compareTray');
    const items = document.getElementById('compareItems');

    tray.classList.toggle('show', comparedProducts.size > 0);
    items.innerHTML = [...comparedProducts.values()].map(product => `
        <div class="compare-item">
            <div class="fw-bold">${escapeHtml(product.name)}</div>
            <div class="text-danger fw-bold mt-2">${escapeHtml(product.price)}</div>
            <div class="small">Còn ${product.quantity}</div>
            <button class="btn btn-outline-danger btn-sm mt-2" data-remove-compare="${product.id}">Bỏ chọn</button>
        </div>
    `).join('');
}

function renderProducts(data) {
    visibleProducts.clear();
    data.products.forEach(product => visibleProducts.set(String(product.id), product));

    document.getElementById('productStatus').textContent = `Tìm thấy ${data.total} sản phẩm`;

    if (!data.products.length) {
        productGrid.innerHTML = `
            <div class="col-12">
                <div class="alert alert-info mb-0">Không tìm thấy sản phẩm phù hợp.</div>
            </div>
        `;
        renderPagination(data.page, data.pages);
        return;
    }

    productGrid.innerHTML = data.products.map(product => `
        <div class="col-md-6 col-lg-4">
            <div class="card product-card shadow-sm">
                <img src="${escapeHtml(product.image)}" class="card-img-top" alt="${escapeHtml(product.name)}">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between gap-2 mb-2">
                        <span class="text-muted small">${escapeHtml(product.brand || '')}</span>
                        <span class="text-muted small text-end">${escapeHtml(product.category || '')}</span>
                    </div>
                    <h5 class="fw-bold">${escapeHtml(product.name)}</h5>
                    <p class="text-muted flex-grow-1">${escapeHtml(product.description || '')}</p>
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                        <strong class="text-danger fs-5">${escapeHtml(product.price)}</strong>
                        ${stockBadge(product)}
                    </div>
                    <div class="d-flex gap-2 mb-2">
                        <input class="form-control qty-input" type="number" min="1" max="${Math.max(1, product.quantity)}" value="1" ${product.quantity <= 0 ? 'disabled' : ''}>
                        <button class="btn btn-primary flex-grow-1" data-add-cart="${product.id}" ${product.quantity <= 0 ? 'disabled' : ''}>Thêm giỏ</button>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn ${product.wished ? 'btn-danger' : 'btn-outline-danger'}" data-wishlist="${product.id}">
                            ${product.wished ? 'Đã thích' : 'Yêu thích'}
                        </button>
                        <button class="btn btn-outline-secondary flex-grow-1" data-compare="${product.id}">
                            ${comparedProducts.has(String(product.id)) ? 'Đã chọn' : 'So sánh'}
                        </button>
                    </div>
                    <div class="review-box mt-3">
                        <div class="d-flex justify-content-between mb-2">
                            <small class="fw-bold">Đánh giá khách hàng</small>
                            <span class="badge bg-warning text-dark">★ ${Number(product.avg_rating || 0).toFixed(1)}/5</span>
                        </div>
                        <div id="review-list-${product.id}" class="review-list mb-2">
                            <div class="text-muted">Đang tải...</div>
                        </div>
                        <form class="review-form" data-product="${product.id}">
                            <div class="d-flex gap-2">
                                <select class="form-select form-select-sm review-rating" style="max-width:80px">
                                    <option value="5">5★</option>
                                    <option value="4">4★</option>
                                    <option value="3">3★</option>
                                    <option value="2">2★</option>
                                    <option value="1">1★</option>
                                </select>
                                <input type="text" class="form-control form-control-sm review-content" placeholder="Nhập đánh giá...">
                            </div>
                            <button class="btn btn-dark btn-sm w-100 mt-2">Gửi đánh giá</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    `).join('');

    renderPagination(data.page, data.pages);
    data.products.forEach(product => setTimeout(() => loadReviews(product.id), 200));
}

async function loadProducts(page = 1) {
    currentPage = page;
    document.getElementById('productStatus').textContent = 'Đang tải sản phẩm...';

    try {
        const response = await fetch(buildProductUrl(page));
        const data = await response.json();

        updateFilters(data);
        renderProducts(data);
    } catch (error) {
        productGrid.innerHTML = '<div class="col-12"><div class="alert alert-danger mb-0">Không tải được sản phẩm. Vui lòng kiểm tra CSDL.</div></div>';
        document.getElementById('productStatus').textContent = 'Có lỗi khi tải sản phẩm';
    }
}

filterForm.addEventListener('submit', event => {
    event.preventDefault();
    loadProducts(1);
});

['categoryFilter', 'brandFilter', 'sortFilter', 'stockFilter', 'wishlistOnly'].forEach(id => {
    document.getElementById(id).addEventListener('change', () => loadProducts(1));
});

let searchTimer;
['searchInput', 'minPrice', 'maxPrice'].forEach(id => {
    document.getElementById(id).addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadProducts(1), 350);
    });
});

document.getElementById('resetFilters').addEventListener('click', () => {
    filterForm.reset();
    loadProducts(1);
});

pagination.addEventListener('click', event => {
    const button = event.target.closest('[data-page]');
    if (!button || button.disabled) {
        return;
    }

    loadProducts(Number(button.dataset.page));
});

document.addEventListener('submit', async event => {
    if (!event.target.classList.contains('review-form')) {
        return;
    }

    event.preventDefault();

    const form = event.target;
    const productId = form.dataset.product;
    const rating = form.querySelector('.review-rating').value;
    const content = form.querySelector('.review-content').value;

    if (!content.trim()) {
        alert('Nhập nội dung đánh giá');
        return;
    }

    const response = await fetch('api/reviews.php', {
        method:'POST',
        body:new URLSearchParams({
            product_id: productId,
            rating: rating,
            review_text: content
        })
    });
    const data = await response.json();

    if (data.login_required) {
        window.location.href = 'pages/login.php?redirect=../index.php';
        return;
    }

    if (data.success) {
        form.querySelector('.review-content').value = '';
        loadReviews(productId);
        alert('Đánh giá đã gửi tới admin!');
    } else {
        alert(data.message || 'Không gửi được đánh giá');
    }
});

productGrid.addEventListener('click', async event => {
    const addButton = event.target.closest('[data-add-cart]');
    const wishlistButton = event.target.closest('[data-wishlist]');
    const compareButton = event.target.closest('[data-compare]');

    if (addButton) {
        if (!isLoggedIn) {
            const card = addButton.closest('.card');
            const qty = card.querySelector('.qty-input')?.value || 1;
            const redirect = `../cart.php?action=add&id=${addButton.dataset.addCart}&qty=${encodeURIComponent(qty)}`;
            window.location.href = `pages/login.php?redirect=${encodeURIComponent(redirect)}`;
            return;
        }

        const card = addButton.closest('.card');
        const qty = card.querySelector('.qty-input')?.value || 1;
        window.location.href = `cart.php?action=add&id=${addButton.dataset.addCart}&qty=${encodeURIComponent(qty)}`;
        return;
    }

    if (wishlistButton) {
        if (!isLoggedIn) {
            window.location.href = 'pages/login.php?redirect=../index.php';
            return;
        }

        const response = await fetch('api/wishlist.php', {
            method:'POST',
            body:new URLSearchParams({ product_id: wishlistButton.dataset.wishlist })
        });
        const data = await response.json();

        if (data.ok) {
            loadProducts(currentPage);
        }
        return;
    }

    if (compareButton) {
        const id = compareButton.dataset.compare;

        if (comparedProducts.has(id)) {
            comparedProducts.delete(id);
        } else if (comparedProducts.size < 3 && visibleProducts.has(id)) {
            comparedProducts.set(id, visibleProducts.get(id));
        }

        renderCompareTray();
        loadProducts(currentPage);
    }
});

document.getElementById('compareItems').addEventListener('click', event => {
    const button = event.target.closest('[data-remove-compare]');
    if (!button) {
        return;
    }

    comparedProducts.delete(button.dataset.removeCompare);
    renderCompareTray();
    loadProducts(currentPage);
});

document.getElementById('clearCompare').addEventListener('click', () => {
    comparedProducts.clear();
    renderCompareTray();
    loadProducts(currentPage);
});

document.querySelectorAll('[data-search-term]').forEach(button => button.addEventListener('click', () => {
    document.getElementById('searchInput').value = button.dataset.searchTerm;
    currentPage = 1;
    loadProducts(1);
    document.getElementById('filterForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
}));

async function loadChat() {
    const response = await fetch('api/chat.php');
    const data = await response.json();
    const box = document.getElementById('chatMessages');

    box.innerHTML = (data.messages || []).map(message => `
        <div class="mb-2">
            <b>${escapeHtml(message.sender)}:</b> ${escapeHtml(message.message)}
        </div>
    `).join('');
    box.scrollTop = box.scrollHeight;
}

document.getElementById('chatForm').addEventListener('submit', async event => {
    event.preventDefault();

    const input = document.getElementById('chatInput');
    if (!input.value.trim()) {
        return;
    }

    await fetch('api/chat.php', {
        method:'POST',
        body:new URLSearchParams({ message:input.value })
    });

    input.value = '';
    loadChat();
});

document.getElementById('toggleChat').addEventListener('click', event => {
    const body = document.getElementById('chatBody');
    const hidden = body.style.display === 'none';

    body.style.display = hidden ? 'block' : 'none';
    event.currentTarget.textContent = hidden ? 'Ẩn' : 'Hiện';
});

loadProducts();
if (isLoggedIn) {
    loadChat();
    setInterval(loadChat, 2500);
} else {
    document.querySelector('.chat-box')?.remove();
}
</script>
</body>
</html>
