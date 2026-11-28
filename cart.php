<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = $_GET['action'] ?? '';
$id = (int) ($_GET['id'] ?? 0);
$add_qty = max(1, (int) ($_GET['qty'] ?? 1));
$logged_in = is_logged_in();

if ($action === 'add' && $id > 0) {
    if (!$logged_in) {
        $redirect = '../cart.php?action=add&id=' . $id . '&qty=' . $add_qty;
        header('Location: pages/login.php?redirect=' . rawurlencode($redirect));
        exit;
    }

    $stmt = mysqli_prepare($conn, "SELECT quantity FROM products WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($product) {
        $current_qty = $_SESSION['cart'][$id] ?? 0;
        if ($current_qty < (int) $product['quantity']) {
            $_SESSION['cart'][$id] = min($current_qty + $add_qty, (int) $product['quantity']);
        }
    }

    header("Location: cart.php");
    exit;
}

if ($action === 'remove' && $id > 0) {
    unset($_SESSION['cart'][$id]);
    header("Location: cart.php");
    exit;
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    header("Location: cart.php");
    exit;
}

if (isset($_POST['update_cart']) || isset($_POST['checkout'])) {
    foreach ($_POST['qty'] ?? [] as $product_id => $qty) {
        $product_id = (int) $product_id;
        $qty = max(0, (int) $qty);

        $stmt = mysqli_prepare($conn, "SELECT quantity FROM products WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $product_id);
        mysqli_stmt_execute($stmt);
        $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$product || $qty === 0) {
            unset($_SESSION['cart'][$product_id]);
            continue;
        }

        $_SESSION['cart'][$product_id] = min($qty, (int) $product['quantity']);
    }

    header(isset($_POST['checkout']) ? "Location: checkout.php" : "Location: cart.php");
    exit;
}

$items = [];
$grand_total = 0;

foreach ($_SESSION['cart'] as $product_id => $qty) {
    $product_id = (int) $product_id;
    $qty = (int) $qty;

    $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$product) {
        unset($_SESSION['cart'][$product_id]);
        continue;
    }

    $qty = min($qty, (int) $product['quantity']);
    $_SESSION['cart'][$product_id] = $qty;
    $total = (float) $product['price'] * $qty;
    $grand_total += $total;
    $items[] = ['product' => $product, 'qty' => $qty, 'total' => $total];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Giỏ hàng - Camera Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php"><span class="brand-mark">CS</span>CAMERA SHOP</a>
        <div class="d-flex gap-2">
            <?php if ($logged_in): ?>
                <a href="pages/orders.php" class="btn btn-outline-light btn-sm">Đơn hàng</a>
                <a href="pages/logout.php" class="btn btn-danger btn-sm">Đăng xuất</a>
            <?php else: ?>
                <a href="pages/login.php?redirect=../cart.php" class="btn btn-outline-light btn-sm">Đăng nhập</a>
                <a href="pages/register.php?redirect=../cart.php" class="btn btn-primary btn-sm">Tạo tài khoản</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="container py-5">
    <div class="page-hero d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="text-white-50 fw-semibold">Camera Shop</div>
            <h2 class="fw-bold mb-1">Giỏ hàng</h2>
            <p class="mb-0">Kiểm tra số lượng, tổng tiền và chuyển sang thanh toán khi đã sẵn sàng.</p>
        </div>
        <a href="index.php" class="btn btn-outline-light">Tiếp tục mua</a>
    </div>

    <?php if (!$items): ?>
        <div class="alert alert-info">Giỏ hàng đang trống.</div>
    <?php else: ?>
        <form method="POST">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-dark">
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Giá</th>
                        <th style="width: 150px;">Số lượng</th>
                        <th>Tổng</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <?php $product = $item['product']; ?>
                        <tr>
                            <td>
                                <strong><?= e($product['product_name']) ?></strong>
                                <div class="text-muted small"><?= e($product['brand']) ?></div>
                            </td>
                            <td><?= money($product['price']) ?></td>
                            <td>
                                <input type="number" min="1" max="<?= (int) $product['quantity'] ?>"
                                       name="qty[<?= (int) $product['id'] ?>]"
                                       value="<?= (int) $item['qty'] ?>"
                                       data-unit-price="<?= (float) $product['price'] ?>"
                                       data-line-total="lineTotal<?= (int) $product['id'] ?>"
                                       class="form-control cart-quantity">
                            </td>
                            <td><strong id="lineTotal<?= (int) $product['id'] ?>"><?= money($item['total']) ?></strong></td>
                            <td class="text-end">
                                <a href="cart.php?action=remove&id=<?= (int) $product['id'] ?>" class="btn btn-sm btn-outline-danger">Xóa</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center mt-4 gap-2">
                <div>
                    <button type="submit" name="update_cart" class="btn btn-primary">Cập nhật giỏ</button>
                    <a href="cart.php?action=clear" class="btn btn-outline-danger">Xóa tất cả</a>
                </div>
                <div class="cart-total-panel text-end bg-white border rounded shadow-sm p-3">
                    <div class="text-muted small">Tổng thanh toán</div>
                    <div id="cartGrandTotal" class="fs-4 fw-bold text-danger"><?= money($grand_total) ?></div>
                    <?php if ($logged_in): ?>
                        <button type="submit" name="checkout" value="1" class="btn btn-success mt-2 w-100">Thanh toán</button>
                    <?php else: ?>
                        <a href="pages/login.php?redirect=../checkout.php" class="btn btn-success mt-2 w-100">Đăng nhập để thanh toán</a>
                        <a href="pages/register.php?redirect=../checkout.php" class="btn btn-outline-primary mt-2 w-100">Tạo tài khoản mới</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    <?php endif; ?>
</main>
<script>
const formatVnd = value => new Intl.NumberFormat('vi-VN').format(value) + ' VND';
const updateDisplayedCartTotal = () => {
    let grandTotal = 0;
    document.querySelectorAll('.cart-quantity').forEach(input => {
        const quantity = Math.max(1, Number.parseInt(input.value, 10) || 1);
        const lineTotal = Number(input.dataset.unitPrice) * quantity;
        grandTotal += lineTotal;
        const line = document.getElementById(input.dataset.lineTotal);
        if (line) line.textContent = formatVnd(lineTotal);
    });
    const total = document.getElementById('cartGrandTotal');
    if (total) total.textContent = formatVnd(grandTotal);
};
document.querySelectorAll('.cart-quantity').forEach(input => input.addEventListener('input', updateDisplayedCartTotal));
</script>
</body>
</html>
