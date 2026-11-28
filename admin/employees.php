<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once 'admin_layout.php';
require_admin();

$message = '';
$error = '';
$edit_user = null;

if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT id, fullname, email, phone, address, status FROM users WHERE id = ? AND role = 'admin'");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $edit_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if (isset($_POST['save_employee'])) {
    try {
        $user_id = (int) ($_POST['user_id'] ?? 0);
        $fullname = trim($_POST['fullname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $password = $_POST['password'] ?? '';
        $status = in_array($_POST['status'] ?? '', ['active', 'locked'], true) ? $_POST['status'] : 'active';

        if ($fullname === '' || $email === '') {
            throw new Exception("Vui lòng nhập họ tên và email.");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Email không hợp lệ.");
        }

        if ($user_id === 0 && strlen($password) < 6) {
            throw new Exception("Mật khẩu phải có ít nhất 6 ký tự.");
        }

        if ($password !== '' && strlen($password) < 6) {
            throw new Exception("Mật khẩu phải có ít nhất 6 ký tự.");
        }

        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
        mysqli_stmt_execute($stmt);
        $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($existing) {
            throw new Exception("Email này đã tồn tại.");
        }

        if ($user_id > 0) {
            if ($password !== '') {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE users SET fullname = ?, email = ?, password = ?, phone = ?, address = ?, status = ? WHERE id = ? AND role = 'admin'"
                );
                mysqli_stmt_bind_param($stmt, "ssssssi", $fullname, $email, $password_hash, $phone, $address, $status, $user_id);
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE users SET fullname = ?, email = ?, phone = ?, address = ?, status = ? WHERE id = ? AND role = 'admin'"
                );
                mysqli_stmt_bind_param($stmt, "sssssi", $fullname, $email, $phone, $address, $status, $user_id);
            }

            mysqli_stmt_execute($stmt);
            $message = "Đã cập nhật nhân viên.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'admin';
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users (fullname, email, password, phone, address, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt, "sssssss", $fullname, $email, $password_hash, $phone, $address, $role, $status);
            mysqli_stmt_execute($stmt);
            $message = "Đã thêm nhân viên mới.";
        }

        $edit_user = null;
    } catch (Exception $exception) {
        $error = $exception->getMessage();
    }
}

if (isset($_POST['delete_employee'])) {
    try {
        $user_id = (int) ($_POST['user_id'] ?? 0);

        if ($user_id <= 0) {
            throw new Exception("Nhân viên không hợp lệ.");
        }

        if ($user_id === (int) ($_SESSION['user_id'] ?? 0)) {
            throw new Exception("Bạn không thể xóa tài khoản đang đăng nhập.");
        }

        $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ? AND role = 'admin'");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $message = "Đã xóa nhân viên.";
    } catch (Exception $exception) {
        $error = $exception->getMessage();
    }
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, fullname, email, phone, status, created_at
         FROM users
         WHERE role = 'admin' AND (fullname LIKE ? OR email LIKE ? OR phone LIKE ? OR address LIKE ? OR status LIKE ?)
         ORDER BY id DESC"
    );
    mysqli_stmt_bind_param($stmt, "sssss", $like, $like, $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, "SELECT id, fullname, email, phone, status, created_at FROM users WHERE role = 'admin' ORDER BY id DESC");
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nhân viên</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body class="admin-app">
<?php admin_layout_start('Nhân viên', 'Trang chủ / Nhân viên'); ?>

<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<section class="dashboard-panel mb-4">
    <div class="admin-section-head">
        <div>
            <h2><?= $edit_user ? 'Sửa nhân viên' : 'Thêm nhân viên' ?></h2>
            <p>Quản lý tài khoản quản trị hệ thống.</p>
        </div>
        <?php if ($edit_user): ?><a href="employees.php" class="btn btn-outline-secondary btn-sm">Hủy sửa</a><?php endif; ?>
    </div>
    <form method="POST" class="admin-inline-form">
        <input type="hidden" name="user_id" value="<?= (int) ($edit_user['id'] ?? 0) ?>">
        <input type="text" name="fullname" class="form-control" placeholder="Họ tên" value="<?= e($edit_user['fullname'] ?? '') ?>" required>
        <input type="email" name="email" class="form-control" placeholder="Email" value="<?= e($edit_user['email'] ?? '') ?>" required>
        <input type="text" name="phone" class="form-control" placeholder="Số điện thoại" value="<?= e($edit_user['phone'] ?? '') ?>">
        <input type="password" name="password" class="form-control" placeholder="<?= $edit_user ? 'Mật khẩu mới (bỏ trống nếu giữ nguyên)' : 'Mật khẩu' ?>" minlength="6" <?= $edit_user ? '' : 'required' ?>>
        <input type="text" name="address" class="form-control admin-form-wide" placeholder="Địa chỉ" value="<?= e($edit_user['address'] ?? '') ?>">
        <select name="status" class="form-select">
            <option value="active" <?= ($edit_user['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Hoạt động</option>
            <option value="locked" <?= ($edit_user['status'] ?? '') === 'locked' ? 'selected' : '' ?>>Khóa</option>
        </select>
        <button type="submit" name="save_employee" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
    </form>
</section>

<section class="dashboard-panel">
    <div class="admin-section-head">
        <div>
            <h2>Danh sách nhân viên</h2>
            <p><?= $q === '' ? 'Quản lý tài khoản quản trị hệ thống.' : 'Kết quả tìm kiếm cho "' . e($q) . '".' ?></p>
        </div>
    </div>
    <div class="table-responsive dashboard-table">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Nhân viên</th><th>Email</th><th>SĐT</th><th>Chức vụ</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><strong><?= e($row['fullname']) ?></strong><div class="text-muted small">Tạo ngày <?= e(date('d/m/Y', strtotime($row['created_at']))) ?></div></td>
                    <td><?= e($row['email']) ?></td>
                    <td><?= e($row['phone'] ?? '') ?></td>
                    <td>Quản trị viên</td>
                    <td><span class="admin-pill <?= $row['status'] === 'active' ? 'success' : 'danger' ?>"><?= e($row['status']) ?></span></td>
                    <td class="text-end">
                        <a href="employees.php?edit=<?= (int) $row['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-pen"></i></a>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Xóa nhân viên này?')">
                            <input type="hidden" name="user_id" value="<?= (int) $row['id'] ?>">
                            <button type="submit" name="delete_employee" class="btn btn-outline-danger btn-sm" <?= (int) $row['id'] === (int) ($_SESSION['user_id'] ?? 0) ? 'disabled' : '' ?>><i class="fa-solid fa-trash"></i></button>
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
