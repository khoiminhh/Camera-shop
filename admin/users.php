<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/membership.php';
require_once 'admin_layout.php';
require_admin();

$message = '';
$error = '';
$edit_user = null;

if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT id, fullname, email, phone, address, role, status FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $edit_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if (isset($_POST['create_customer'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($fullname === '' || $email === '' || $password === '') {
        $error = "Vui lòng nhập đầy đủ họ tên, email và mật khẩu.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email không hợp lệ.";
    } elseif (strlen($password) < 6) {
        $error = "Mật khẩu phải có ít nhất 6 ký tự.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($existing) {
            $error = "Email này đã tồn tại.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'customer';
            $status = 'active';
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users (fullname, email, password, phone, address, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt, "sssssss", $fullname, $email, $password_hash, $phone, $address, $role, $status);
            mysqli_stmt_execute($stmt);
            $message = "Đã thêm khách hàng mới.";
        }
    }
}

if (isset($_POST['update_user'])) {
    try {
        $user_id = (int) ($_POST['user_id'] ?? 0);
        $fullname = trim($_POST['fullname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = in_array($_POST['role'] ?? '', ['admin', 'customer'], true) ? $_POST['role'] : 'customer';
        $status = in_array($_POST['status'] ?? '', ['active', 'locked'], true) ? $_POST['status'] : 'active';

        if ($user_id <= 0 || $fullname === '' || $email === '') {
            throw new Exception("Dữ liệu khách hàng không hợp lệ.");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Email không hợp lệ.");
        }

        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
        mysqli_stmt_execute($stmt);
        $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($existing) {
            throw new Exception("Email này đã tồn tại.");
        }

        if ($password !== '') {
            if (strlen($password) < 6) {
                throw new Exception("Mật khẩu phải có ít nhất 6 ký tự.");
            }

            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE users SET fullname = ?, email = ?, password = ?, phone = ?, address = ?, role = ?, status = ? WHERE id = ?"
            );
            mysqli_stmt_bind_param($stmt, "sssssssi", $fullname, $email, $password_hash, $phone, $address, $role, $status, $user_id);
        } else {
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE users SET fullname = ?, email = ?, phone = ?, address = ?, role = ?, status = ? WHERE id = ?"
            );
            mysqli_stmt_bind_param($stmt, "ssssssi", $fullname, $email, $phone, $address, $role, $status, $user_id);
        }

        mysqli_stmt_execute($stmt);
        $message = "Đã cập nhật tài khoản.";
        $edit_user = null;
    } catch (Exception $exception) {
        $error = $exception->getMessage();
    }
}

if (isset($_POST['delete_user'])) {
    try {
        $user_id = (int) ($_POST['user_id'] ?? 0);

        if ($user_id <= 0) {
            throw new Exception("Tài khoản không hợp lệ.");
        }

        if ($user_id === (int) ($_SESSION['user_id'] ?? 0)) {
            throw new Exception("Bạn không thể xóa tài khoản đang đăng nhập.");
        }

        $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $message = "Đã xóa tài khoản.";
    } catch (Exception $exception) {
        $error = $exception->getMessage();
    }
}

$q = trim($_GET['q'] ?? '');
$spending_join = 'LEFT JOIN (' . membership_spend_sql() . ') AS member_spending ON member_spending.user_id = users.id';
$user_select = "SELECT users.id, users.fullname, users.email, users.phone, users.address,
                       users.role, users.status, users.created_at,
                       COALESCE(member_spending.total_spend, 0) AS total_spend
                FROM users $spending_join";

if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = mysqli_prepare(
        $conn,
        "$user_select
         WHERE users.fullname LIKE ? OR users.email LIKE ? OR users.phone LIKE ? OR users.address LIKE ? OR users.role LIKE ? OR users.status LIKE ?
         ORDER BY users.id DESC"
    );
    mysqli_stmt_bind_param($stmt, "ssssss", $like, $like, $like, $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, "$user_select ORDER BY users.id DESC");
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Khách hàng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body class="admin-app">
<?php admin_layout_start('Khách hàng', 'Trang chủ / Khách hàng'); ?>

<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<section class="dashboard-panel mb-4">
    <div class="admin-section-head">
        <div>
            <h2><?= $edit_user ? 'Sửa tài khoản' : 'Thêm khách hàng' ?></h2>
            <p><?= $edit_user ? 'Cập nhật thông tin, vai trò và trạng thái tài khoản.' : 'Tạo tài khoản khách hàng mới để hỗ trợ đặt hàng nhanh.' ?></p>
        </div>
        <?php if ($edit_user): ?><a href="users.php" class="btn btn-outline-secondary btn-sm">Hủy sửa</a><?php endif; ?>
    </div>
    <form method="POST" class="admin-inline-form">
        <input type="hidden" name="user_id" value="<?= (int) ($edit_user['id'] ?? 0) ?>">
        <input type="text" name="fullname" class="form-control" placeholder="Họ tên" value="<?= e($edit_user['fullname'] ?? '') ?>" required>
        <input type="email" name="email" class="form-control" placeholder="Email" value="<?= e($edit_user['email'] ?? '') ?>" required>
        <input type="text" name="phone" class="form-control" placeholder="Số điện thoại" value="<?= e($edit_user['phone'] ?? '') ?>">
        <input type="password" name="password" class="form-control" placeholder="<?= $edit_user ? 'Mật khẩu mới (bỏ trống nếu giữ nguyên)' : 'Mật khẩu' ?>" minlength="6" <?= $edit_user ? '' : 'required' ?>>
        <input type="text" name="address" class="form-control admin-form-wide" placeholder="Địa chỉ" value="<?= e($edit_user['address'] ?? '') ?>">
        <?php if ($edit_user): ?>
            <select name="role" class="form-select">
                <option value="customer" <?= ($edit_user['role'] ?? '') === 'customer' ? 'selected' : '' ?>>Khách hàng</option>
                <option value="admin" <?= ($edit_user['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
            <select name="status" class="form-select">
                <option value="active" <?= ($edit_user['status'] ?? '') === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                <option value="locked" <?= ($edit_user['status'] ?? '') === 'locked' ? 'selected' : '' ?>>Khóa</option>
            </select>
            <button type="submit" name="update_user" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
        <?php else: ?>
            <button type="submit" name="create_customer" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Thêm khách hàng</button>
        <?php endif; ?>
    </form>
</section>

<section class="dashboard-panel">
    <div class="admin-section-head">
        <div>
            <h2>Danh sách khách hàng</h2>
            <p><?= $q === '' ? 'Quản lý thông tin liên hệ và trạng thái tài khoản.' : 'Kết quả tìm kiếm cho "' . e($q) . '".' ?></p>
        </div>
    </div>
    <div class="table-responsive dashboard-table">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Khách hàng</th>
                <th>Email</th>
                <th>Số điện thoại</th>
                <th>Hạng thành viên</th>
                <th>Tổng chi tiêu</th>
                <th>Vai trò</th>
                <th>Trạng thái</th>
                <th>Ngày tạo</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <?php $member_tier = $row['role'] === 'customer' ? membership_tier($row['total_spend']) : null; ?>
                <tr>
                    <td>
                        <strong><?= e($row['fullname']) ?></strong>
                        <?php if (!empty($row['address'])): ?><div class="text-muted small"><?= e($row['address']) ?></div><?php endif; ?>
                    </td>
                    <td><?= e($row['email']) ?></td>
                    <td><?= e($row['phone'] ?? '') ?></td>
                    <td>
                        <?php if ($member_tier): ?>
                            <span class="member-tier-badge <?= e($member_tier['class']) ?>"><?= e($member_tier['name']) ?></span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="fw-bold text-nowrap"><?= $member_tier ? money($row['total_spend']) : '—' ?></td>
                    <td><span class="admin-pill <?= $row['role'] === 'admin' ? 'warning' : 'neutral' ?>"><?= e($row['role']) ?></span></td>
                    <td><span class="admin-pill <?= $row['status'] === 'active' ? 'success' : 'danger' ?>"><?= e($row['status']) ?></span></td>
                    <td><?= e(date('d/m/Y', strtotime($row['created_at']))) ?></td>
                    <td class="text-end">
                        <a href="users.php?edit=<?= (int) $row['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-pen"></i></a>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Xóa tài khoản này?')">
                            <input type="hidden" name="user_id" value="<?= (int) $row['id'] ?>">
                            <button type="submit" name="delete_user" class="btn btn-outline-danger btn-sm" <?= (int) $row['id'] === (int) ($_SESSION['user_id'] ?? 0) ? 'disabled' : '' ?>><i class="fa-solid fa-trash"></i></button>
                        </form>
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
