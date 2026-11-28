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
$redirect = isset($_GET['redirect']) && trim((string) $_GET['redirect']) !== ''
    ? safe_auth_redirect($_GET['redirect'])
    : null;
$redirect_for_link = $redirect ?? '../index.php';
$email_input = '';
$host = strtolower(preg_replace('/:\\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
$show_demo_credentials = in_array($host, ['localhost', '127.0.0.1', '::1'], true);

if (is_logged_in()) {
    header('Location: ' . ($redirect ?? (is_admin() ? '../admin/index.php' : '../index.php')));
    exit;
}

if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $email_input = $email;
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($conn, 'SELECT id, fullname, email, password, role, status FROM users WHERE email = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if (!$user || !password_verify($password, $user['password'])) {
        $error = 'Email hoặc mật khẩu không đúng. Vui lòng kiểm tra lại thông tin đăng nhập.';
    } elseif (($user['status'] ?? 'active') !== 'active') {
        $error = 'Tài khoản của bạn hiện đã bị khóa. Vui lòng liên hệ quản trị viên.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['fullname'] = $user['fullname'];
        $_SESSION['role'] = $user['role'];

        header('Location: ' . ($redirect ?? ($user['role'] === 'admin' ? '../admin/index.php' : '../index.php')));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập - Camera Shop</title>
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
                    <p class="text-center text-muted mb-4">Đăng nhập để mua hàng</p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label" for="loginEmail">Email</label>
                            <input id="loginEmail" type="email" name="email" class="form-control" value="<?= e($email_input) ?>" autocomplete="username" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="loginPassword">Mật khẩu</label>
                            <input id="loginPassword" type="password" name="password" class="form-control" autocomplete="current-password" required>
                        </div>
                        <button type="submit" name="login" class="btn btn-primary w-100">Đăng nhập</button>
                    </form>

                    <div class="text-center mt-3">
                        <span class="text-muted small">Chưa có tài khoản?</span>
                        <a href="register.php?redirect=<?= urlencode($redirect_for_link) ?>" class="small fw-semibold">Đăng ký</a>
                    </div>

                    <?php if ($show_demo_credentials): ?>
                        <div class="demo-login-hint small text-muted mt-3">
                            <span>Tài khoản quản trị mẫu: <b>admin@gmail.com</b> / <b>password</b></span>
                            <button type="button" class="btn btn-sm btn-outline-primary mt-2 w-100" id="fillDemoLogin">Điền tài khoản mẫu</button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php if ($show_demo_credentials): ?>
<script>
document.getElementById('fillDemoLogin').addEventListener('click', () => {
    document.getElementById('loginEmail').value = 'admin@gmail.com';
    document.getElementById('loginPassword').value = 'password';
    document.getElementById('loginPassword').focus();
});
</script>
<?php endif; ?>
</body>
</html>
