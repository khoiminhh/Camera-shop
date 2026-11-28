<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
require_once 'admin_layout.php';
require_admin();
ensure_admin_invoice_tables($conn);

$message = '';
$error = '';
$allowed_statuses = ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];

if (isset($_POST['update_status'])) {
    $transaction_started = false;

    try {
        $order_id = (int) ($_POST['order_id'] ?? 0);
        $new_status = $_POST['order_status'] ?? '';

        if ($order_id <= 0 || !in_array($new_status, $allowed_statuses, true)) {
            throw new Exception("Dữ liệu cập nhật không hợp lệ.");
        }

        $stmt = mysqli_prepare($conn, "SELECT order_status FROM orders WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);
        $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$order) {
            throw new Exception("Không tìm thấy đơn hàng.");
        }

        if ($order['order_status'] === 'cancelled') {
            throw new Exception("Đơn hàng đã hủy không thể cập nhật lại.");
        }

        mysqli_begin_transaction($conn);
        $transaction_started = true;

        if ($new_status === 'cancelled' && $order['order_status'] !== 'cancelled') {
            $stmt = mysqli_prepare($conn, "SELECT product_id, quantity FROM order_details WHERE order_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $order_id);
            mysqli_stmt_execute($stmt);
            $details = mysqli_stmt_get_result($stmt);

            while ($detail = mysqli_fetch_assoc($details)) {
                if ($detail['product_id']) {
                    $stmt = mysqli_prepare($conn, "UPDATE products SET quantity = quantity + ? WHERE id = ?");
                    mysqli_stmt_bind_param($stmt, "ii", $detail['quantity'], $detail['product_id']);
                    mysqli_stmt_execute($stmt);
                }
            }
        }

        $stmt = mysqli_prepare($conn, "UPDATE orders SET order_status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_status, $order_id);
        mysqli_stmt_execute($stmt);
        mysqli_commit($conn);

        $message = "Đã cập nhật đơn hàng #" . $order_id . " sang trạng thái " . admin_status_label($new_status) . ".";
    } catch (Exception $exception) {
        if ($transaction_started) {
            mysqli_rollback($conn);
        }
        $error = $exception->getMessage();
    }
}

if (isset($_POST['delete_order'])) {
    $transaction_started = false;

    try {
        $order_id = (int) ($_POST['order_id'] ?? 0);

        if ($order_id <= 0) {
            throw new Exception("Đơn hàng không hợp lệ.");
        }

        $stmt = mysqli_prepare($conn, "SELECT order_status FROM orders WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);
        $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$order) {
            throw new Exception("Không tìm thấy đơn hàng.");
        }

        mysqli_begin_transaction($conn);
        $transaction_started = true;

        if (!in_array($order['order_status'], ['completed', 'cancelled'], true)) {
            $stmt = mysqli_prepare($conn, "SELECT product_id, quantity FROM order_details WHERE order_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $order_id);
            mysqli_stmt_execute($stmt);
            $details = mysqli_stmt_get_result($stmt);

            while ($detail = mysqli_fetch_assoc($details)) {
                if ($detail['product_id']) {
                    $stmt = mysqli_prepare($conn, "UPDATE products SET quantity = quantity + ? WHERE id = ?");
                    mysqli_stmt_bind_param($stmt, "ii", $detail['quantity'], $detail['product_id']);
                    mysqli_stmt_execute($stmt);
                }
            }
        }

        $stmt = mysqli_prepare($conn, "DELETE FROM orders WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $order_id);
        mysqli_stmt_execute($stmt);
        mysqli_commit($conn);

        $message = "Đã xóa đơn hàng #" . $order_id . ".";
    } catch (Exception $exception) {
        if ($transaction_started) {
            mysqli_rollback($conn);
        }
        $error = $exception->getMessage();
    }
}

$q = trim($_GET['q'] ?? '');
$sql = "SELECT orders.*, users.email, users.fullname
        FROM orders
        LEFT JOIN users ON users.id = orders.user_id";

if ($q !== '') {
    $order_id = (int) preg_replace('/\D+/', '', $q);
    $like = '%' . $q . '%';
    $sql .= " WHERE orders.id = ? OR users.fullname LIKE ? OR users.email LIKE ? OR orders.phone LIKE ? OR orders.shipping_address LIKE ? OR orders.payment_method LIKE ?";
    $sql .= " ORDER BY orders.id DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "isssss", $order_id, $like, $like, $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $sql .= " ORDER BY orders.id DESC";
    $result = mysqli_query($conn, $sql);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đơn hàng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body class="admin-app">
<?php admin_layout_start('Đơn hàng', 'Trang chủ / Đơn hàng'); ?>

<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<section class="dashboard-panel">
    <div class="admin-section-head">
        <div>
            <h2>Danh sách đơn hàng</h2>
            <p><?= $q === '' ? 'Cập nhật trạng thái, in hóa đơn và theo dõi thanh toán.' : 'Kết quả tìm kiếm cho "' . e($q) . '".' ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="sale_invoice.php" class="btn btn-primary"><i class="fa-solid fa-cash-register"></i> Bán tại quầy</a>
            <a href="sales_history.php" class="btn btn-outline-primary"><i class="fa-solid fa-clock-rotate-left"></i> Lịch sử bán</a>
        </div>
    </div>

    <div class="table-responsive dashboard-table">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Mã đơn</th>
                <th>Khách hàng</th>
                <th>Liên hệ</th>
                <th>Thanh toán</th>
                <th>Tổng tiền</th>
                <th>Trạng thái</th>
                <th>Ngày đặt</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <?php $status = $row['order_status'] ?? 'pending'; ?>
                <tr>
                    <td class="fw-bold">#DH<?= str_pad((string) $row['id'], 5, '0', STR_PAD_LEFT) ?></td>
                    <td>
                        <strong><?= e($row['fullname'] ?? 'Khách mua tại quầy') ?></strong>
                        <div class="text-muted small"><?= e($row['email'] ?? '') ?></div>
                    </td>
                    <td>
                        <?= e($row['phone']) ?>
                        <div class="text-muted small text-truncate" style="max-width:220px;"><?= e($row['shipping_address']) ?></div>
                    </td>
                    <td><?= e($row['payment_method']) ?></td>
                    <td><?= money($row['total_price']) ?></td>
                    <td><span class="admin-pill <?= e($status) ?>"><?= e(admin_status_label($status)) ?></span></td>
                    <td><?= e(date('d/m/Y H:i', strtotime($row['created_at']))) ?></td>
                    <td class="text-end">
                        <div class="d-flex flex-wrap gap-2 justify-content-end">
                            <form method="POST" class="d-flex gap-1">
                                <input type="hidden" name="order_id" value="<?= (int) $row['id'] ?>">
                                <select name="order_status" class="form-select form-select-sm" <?= $status === 'cancelled' ? 'disabled' : '' ?>>
                                    <?php foreach ($allowed_statuses as $status_option): ?>
                                        <option value="<?= e($status_option) ?>" <?= $status === $status_option ? 'selected' : '' ?>><?= e(admin_status_label($status_option)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="update_status" class="btn btn-outline-primary btn-sm" <?= $status === 'cancelled' ? 'disabled' : '' ?>><i class="fa-solid fa-floppy-disk"></i></button>
                            </form>
                            <a href="invoice_print.php?type=sale&id=<?= (int) $row['id'] ?>" class="btn btn-outline-dark btn-sm"><i class="fa-solid fa-print"></i></a>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Xóa đơn hàng này?')">
                                <input type="hidden" name="order_id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" name="delete_order" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</section>

<?php admin_layout_end(); ?>
</body>
</html>
