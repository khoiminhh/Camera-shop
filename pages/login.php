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

if (is_logged_in()) {
    header('Location: ' . $redirect);
    exit;
}

if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($conn, 'SELECT id, fullname, email, password, role, status FROM users WHERE email = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if (!$user || !password_verify($password, $user['password'])) {
        $error = 'Email hoac mat khau khong dung.';
    } elseif (($user['status'] ?? 'active') !== 'active') {
        $error = 'Tai khoan cua ban da bi khoa.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['fullname'] = $user['fullname'];
        $_SESSION['role'] = $user['role'];

        header('Location: ' . $redirect);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dang nhap - Camera Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/shop-modern.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background:
                linear-gradient(125deg, rgba(5, 20, 54, .86), rgba(11, 107, 203, .72)),
                url("../assets/images/camera-hero-modern.png") center/cover fixed;
            display: flex;
            align-items: center;
        }
        .login-card {
            border: 0;
            border-radius: 8px;
        }
    </style>
</head>
<body class="login-screen">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card login-card">
                <div class="card-body p-4">
                    <h3 class="text-center mb-1">Camera Shop</h3>
                    <p class="text-center text-muted mb-4">Dang nhap de mua hang</p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mat khau</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" name="login" class="btn btn-primary w-100">Dang nhap</button>
                    </form>

                    <div class="text-center mt-3">
                        <span class="text-muted small">Chua co tai khoan?</span>
                        <a href="register.php?redirect=<?= urlencode($redirect) ?>" class="small fw-semibold">Dang ky</a>
                    </div>

                    <div class="small text-muted mt-3">
                        Tai khoan mau: admin@gmail.com / password
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
