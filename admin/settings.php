<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once 'admin_layout.php';
require_admin();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cài đặt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body class="admin-app">
<?php admin_layout_start('Cài đặt', 'Trang chủ / Cài đặt'); ?>
<section class="dashboard-panel">
    <div class="admin-section-head"><div><h2>Thông tin cửa hàng</h2><p>Cấu hình thông tin hiển thị chung cho hệ thống.</p></div></div>
    <form class="admin-settings-grid">
        <div>
            <label class="form-label">Tên cửa hàng</label>
            <input class="form-control" value="Camera Shop">
        </div>
        <div>
            <label class="form-label">Email</label>
            <input class="form-control" value="info@camerashop.com">
        </div>
        <div>
            <label class="form-label">Số điện thoại</label>
            <input class="form-control" value="0901 234 567">
        </div>
        <div>
            <label class="form-label">Địa chỉ</label>
            <input class="form-control" value="123 Đường ABC, Quận 1, TP. HCM">
        </div>
        <div class="admin-logo-preview">
            <i class="fa-solid fa-camera"></i>
            <strong>CAMERA SHOP</strong>
        </div>
        <div class="d-flex align-items-end justify-content-end">
            <button class="btn btn-primary" type="button"><i class="fa-solid fa-floppy-disk"></i> Lưu thay đổi</button>
        </div>
    </form>
</section>
<?php admin_layout_end(); ?>
</body>
</html>
