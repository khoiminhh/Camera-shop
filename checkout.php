<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/mail.php';
require_once 'includes/promotions.php';

ensure_order_promotion_columns($conn);

$cart = $_SESSION['cart'] ?? [];
$items = [];
$grand_total = 0;
$error = '';
$logged_in = is_logged_in();
$customer_name_default = $_SESSION['fullname'] ?? '';

if ($customer_name_default === '' && $logged_in) {
    $stmt = mysqli_prepare($conn, "SELECT fullname FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $user_profile = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $customer_name_default = $user_profile['fullname'] ?? '';

    if ($customer_name_default !== '') {
        $_SESSION['fullname'] = $customer_name_default;
    }
}

foreach ($cart as $product_id => $qty) {
    $product_id = (int) $product_id;
    $qty = (int) $qty;

    $stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$product || $qty <= 0 || $qty > (int) $product['quantity']) {
        $error = "Giỏ hàng có sản phẩm không hợp lệ hoặc vượt quá tồn kho. Vui lòng kiểm tra lại.";
        continue;
    }

    $total = (float) $product['price'] * $qty;
    $grand_total += $total;
    $items[] = ['product' => $product, 'qty' => $qty, 'total' => $total];
}

$available_promotions = get_active_promotions($conn);
$promotion_message = '';
$promotion_error = '';
if (isset($_POST['apply_promotion'])) {
    $requested_promotion_id = (int) ($_POST['promotion_id'] ?? 0);
    $selected_promotion = null;
    foreach ($available_promotions as $promotion) {
        if ((int) $promotion['id'] === $requested_promotion_id) {
            $selected_promotion = $promotion;
            break;
        }
    }

    if ($selected_promotion) {
        $_SESSION['applied_promotion_id'] = (int) $selected_promotion['id'];
        header('Location: checkout.php');
        exit;
    }
    $promotion_error = 'Ưu đãi không còn hiệu lực hoặc không tồn tại.';
} elseif (isset($_POST['remove_promotion'])) {
    unset($_SESSION['applied_promotion_id']);
    header('Location: checkout.php');
    exit;
}

$applied_promotion = null;
foreach ($available_promotions as $promotion) {
    if ((int) $promotion['id'] === (int) ($_SESSION['applied_promotion_id'] ?? 0)) {
        $applied_promotion = $promotion;
        break;
    }
}
if (!$applied_promotion && isset($_SESSION['applied_promotion_id'])) {
    unset($_SESSION['applied_promotion_id']);
}
$discount_amount = $applied_promotion ? promotion_discount_amount($applied_promotion, $grand_total) : 0;
$order_total = max(0, $grand_total - $discount_amount);

if (isset($_POST['order']) && !$logged_in) {
    header("Location: pages/login.php?redirect=../checkout.php");
    exit;
}

if (isset($_POST['order']) && $logged_in && !$error && $items) {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $payment_method = strtoupper(trim($_POST['payment_method'] ?? 'COD'));

    if (!in_array($payment_method, ['COD', 'VNPAY'], true)) {
        $error = 'Phuong thuc thanh toan khong hop le.';
    } elseif ($customer_name === '' || $phone === '' || $address === '') {
        $error = "Vui lòng nhập đầy đủ thông tin nhận hàng.";
    } else {
        mysqli_begin_transaction($conn);

        try {
            $shipping_address = $customer_name . ' - ' . $address;
            $promotion_name = $applied_promotion['promotion_name'] ?? null;
            $stmt = mysqli_prepare($conn, "INSERT INTO orders (user_id, total_price, payment_method, shipping_address, phone, promotion_name, discount_amount) VALUES (?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "idssssd", $_SESSION['user_id'], $order_total, $payment_method, $shipping_address, $phone, $promotion_name, $discount_amount);
            mysqli_stmt_execute($stmt);
            $order_id = mysqli_insert_id($conn);

            foreach ($items as $item) {
                $product = $item['product'];
                $qty = (int) $item['qty'];
                $price = (float) $product['price'];

                $stmt = mysqli_prepare($conn, "INSERT INTO order_details (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "iiid", $order_id, $product['id'], $qty, $price);
                mysqli_stmt_execute($stmt);

                $stmt = mysqli_prepare($conn, "UPDATE products SET quantity = quantity - ? WHERE id = ? AND quantity >= ?");
                mysqli_stmt_bind_param($stmt, "iii", $qty, $product['id'], $qty);
                mysqli_stmt_execute($stmt);

                if (mysqli_stmt_affected_rows($stmt) !== 1) {
                    throw new Exception("Không đủ số lượng tồn kho.");
                }
            }

            mysqli_commit($conn);
            $_SESSION['cart'] = [];

            $stmt = mysqli_prepare($conn, "SELECT email FROM users WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
            mysqli_stmt_execute($stmt);
            $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            send_order_confirmation($user['email'] ?? '', $customer_name, $order_id, $order_total);
            unset($_SESSION['applied_promotion_id']);

            if ($payment_method === 'VNPAY') {
                header("Location: payments/gateway.php?order_id={$order_id}&method={$payment_method}");
                exit;
            }

            header("Location: invoice.php?id=" . $order_id);
            exit;
        } catch (Exception $exception) {
            mysqli_rollback($conn);
            $error = "Đặt hàng thất bại: " . $exception->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thanh toán - Camera Shop</title>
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
            <?php endif; ?>
            <a href="cart.php" class="btn btn-outline-light btn-sm">Giỏ hàng</a>
        </div>
    </div>
</nav>

<main class="container py-5">
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success shadow-sm">
            Đặt hàng thành công. Cảm ơn bạn đã mua hàng tại Camera Shop.
        </div>
        <a href="index.php" class="btn btn-primary">Quay lại cửa hàng</a>
        <a href="pages/orders.php" class="btn btn-outline-primary">Xem đơn hàng</a>
    <?php elseif (!$items): ?>
        <div class="alert alert-info">Giỏ hàng đang trống.</div>
        <a href="index.php" class="btn btn-primary">Mua sản phẩm</a>
    <?php elseif (!$logged_in): ?>
        <div class="page-hero">
            <div class="text-white-50 fw-semibold">Hoàn tất đơn hàng</div>
            <h2 class="fw-bold mb-1">Đăng nhập để mua hàng</h2>
            <p class="mb-0">Giỏ hàng của bạn đã được giữ lại. Hãy đăng nhập hoặc tạo tài khoản mới để tiếp tục thanh toán và theo dõi đơn hàng.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h4 class="fw-bold mb-3">Tiếp tục mua hàng online</h4>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="pages/login.php?redirect=../checkout.php" class="btn btn-primary">Đăng nhập</a>
                            <a href="pages/register.php?redirect=../checkout.php" class="btn btn-outline-primary">Tạo tài khoản mới</a>
                            <a href="cart.php" class="btn btn-outline-secondary">Quay lại giỏ</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card checkout-summary">
                    <div class="card-header bg-dark text-white">Giỏ hàng đang giữ</div>
                    <div class="card-body">
                        <?php foreach ($items as $item): ?>
                            <div class="d-flex justify-content-between border-bottom py-2">
                                <div>
                                    <strong><?= e($item['product']['product_name']) ?></strong>
                                    <div class="text-muted small">x<?= (int) $item['qty'] ?></div>
                                </div>
                                <span><?= money($item['total']) ?></span>
                            </div>
                        <?php endforeach; ?>
                        <div class="d-flex justify-content-between fs-5 fw-bold text-danger pt-3">
                            <span>Tổng tiền</span>
                            <span><?= money($grand_total) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="page-hero">
            <div class="text-white-50 fw-semibold">Hoàn tất đơn hàng</div>
            <h2 class="fw-bold mb-1">Thanh toán</h2>
            <p class="mb-0">Nhập thông tin nhận hàng, chọn phương thức thanh toán và nhận hóa đơn sau khi đặt.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($promotion_error): ?>
            <div class="alert alert-danger"><?= e($promotion_error) ?></div>
        <?php endif; ?>

        <section class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-1">Ưu đãi của bạn</h5>
                <p class="text-muted mb-3">Chọn chương trình đang diễn ra để áp dụng cho đơn hàng.</p>
                <?php if ($applied_promotion): ?>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div>
                            <strong><?= e($applied_promotion['promotion_name']) ?></strong>
                            <span class="badge text-bg-success ms-2">Đã áp dụng</span>
                            <div class="small text-muted">Giảm <?= money($discount_amount) ?></div>
                        </div>
                        <form method="POST">
                            <button type="submit" name="remove_promotion" class="btn btn-outline-danger">Bỏ ưu đãi</button>
                        </form>
                    </div>
                <?php elseif ($available_promotions): ?>
                    <form method="POST" class="d-flex flex-wrap gap-2">
                        <select name="promotion_id" class="form-select" style="max-width: 460px" required>
                            <option value="">Chọn chương trình khuyến mãi</option>
                            <?php foreach ($available_promotions as $promotion): ?>
                                <option value="<?= (int) $promotion['id'] ?>">
                                    <?= e($promotion['promotion_name']) ?> — <?= e($promotion['discount_value']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="apply_promotion" class="btn btn-outline-primary">Áp dụng</button>
                    </form>
                <?php else: ?>
                    <div class="text-muted">Hiện chưa có ưu đãi phù hợp đang diễn ra.</div>
                <?php endif; ?>
            </div>
        </section>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Họ tên người nhận</label>
                                <input type="text" name="customer_name" class="form-control" value="<?= e($customer_name_default) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Số điện thoại</label>
                                <input type="text" name="phone" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Địa chỉ giao hàng</label>
                                <textarea name="address" class="form-control" rows="4" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Phương thức thanh toán</label>
                                <select name="payment_method" class="form-select" required>
                                    <option value="COD">Thanh toán khi nhận hàng</option>
                                    <option value="VNPAY">VNPay</option>
                                </select>
                            </div>
                            <button type="submit" name="order" class="btn btn-success">Đặt hàng</button>
                            <a href="cart.php" class="btn btn-outline-secondary">Quay lại giỏ</a>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card checkout-summary">
                    <div class="card-header bg-dark text-white">Đơn hàng</div>
                    <div class="card-body">
                        <?php foreach ($items as $item): ?>
                            <div class="d-flex justify-content-between border-bottom py-2">
                                <div>
                                    <strong><?= e($item['product']['product_name']) ?></strong>
                                    <div class="text-muted small">x<?= (int) $item['qty'] ?></div>
                                </div>
                                <span><?= money($item['total']) ?></span>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($discount_amount > 0): ?>
                            <div class="d-flex justify-content-between pt-3"><span>Tạm tính</span><span><?= money($grand_total) ?></span></div>
                            <div class="d-flex justify-content-between text-success"><span>Ưu đãi<?= $applied_promotion ? ': ' . e($applied_promotion['promotion_name']) : '' ?></span><span>-<?= money($discount_amount) ?></span></div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between fs-5 fw-bold text-danger pt-3">
                            <span>Tổng thanh toán</span>
                            <span><?= money($order_total) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
