<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

function safe_auth_redirect($redirect)
{
    $redirect = trim((string) $redirect);

    if ($redirect === '' || preg_match('#^https?://#i', $redirect) || str_starts_with($redirect, '//')) {
        return '../index.php';
    }

    return $redirect;
}

$error = '';
$redirect = $_GET['redirect'] ?? '../index.php';
$redirect = safe_auth_redirect($redirect);
$fullname = '';
$email = '';
$phone = '';
$address = '';

if (is_logged_in()) {
    header('Location: ' . $redirect);
    exit;
}

if (isset($_POST['register'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($fullname === '' || $email === '' || $password === '') {
        $error = 'Vui long nhap day du ho ten, email va mat khau.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email khong hop le.';
    } elseif (strlen($password) < 6) {
        $error = 'Mat khau phai co it nhat 6 ky tu.';
    } elseif ($password !== $confirm_password) {
        $error = 'Xac nhan mat khau khong khop.';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($existing) {
            $error = 'Email nay da duoc su dung.';
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'customer';
            $status = 'active';

            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO users (fullname, email, password, phone, address, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param($stmt, 'sssssss', $fullname, $email, $password_hash, $phone, $address, $role, $status);
            mysqli_stmt_execute($stmt);

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) mysqli_insert_id($conn);
            $_SESSION['fullname'] = $fullname;
            $_SESSION['role'] = $role;

            header('Location: ' . $redirect);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dang ky - Camera Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background:
                linear-gradient(125deg, rgba(5, 20, 54, .86), rgba(11, 107, 203, .72)),
                url("../assets/images/camera-hero-modern.png") center/cover fixed;
            display: flex;
            align-items: center;
        }
        .register-card {
            border: 0;
            border-radius: 8px;
        }
    </style>
</head>
<body class="login-screen">
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card register-card">
                <div class="card-body p-4">
                    <h3 class="text-center mb-1">Camera Shop</h3>
                    <p class="text-center text-muted mb-4">Tao tai khoan de mua hang online</p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Ho ten</label>
                            <input type="text" name="fullname" class="form-control" value="<?= e($fullname) ?>" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= e($email) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">So dien thoai</label>
                            <input type="text" name="phone" class="form-control" value="<?= e($phone) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Dia chi</label>
                            <input type="text" name="address" class="form-control" value="<?= e($address) ?>">
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Mat khau</label>
                                <input type="password" name="password" class="form-control" minlength="6" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nhap lai mat khau</label>
                                <input type="password" name="confirm_password" class="form-control" minlength="6" required>
                            </div>
                        </div>
                        <button type="submit" name="register" class="btn btn-primary w-100 mt-4">Dang ky</button>
                    </form>

                    <div class="text-center mt-3">
                        <span class="text-muted small">Da co tai khoan?</span>
                        <a href="login.php?redirect=<?= urlencode($redirect) ?>" class="small fw-semibold">Dang nhap</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
