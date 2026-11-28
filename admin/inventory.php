<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once 'admin_layout.php';
require_admin();

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, product_name, brand, quantity, price, image
         FROM products
         WHERE product_name LIKE ? OR brand LIKE ? OR description LIKE ?
         ORDER BY quantity ASC, id DESC"
    );
    mysqli_stmt_bind_param($stmt, "sss", $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, "SELECT id, product_name, brand, quantity, price, image FROM products ORDER BY quantity ASC, id DESC");
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kho hàng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body class="admin-app">
<?php admin_layout_start('Kho hàng', 'Trang chủ / Kho hàng'); ?>
<section class="dashboard-panel">
    <div class="admin-section-head"><div><h2>Tồn kho sản phẩm</h2><p><?= $q === '' ? 'Ưu tiên nhập hàng cho sản phẩm có số lượng thấp.' : 'Kết quả tìm kiếm cho "' . e($q) . '".' ?></p></div><a href="purchase_invoice.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Nhập hàng</a></div>
    <div class="table-responsive dashboard-table">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Sản phẩm</th><th>Mã SKU</th><th>Tồn kho</th><th>Đã bán</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <?php $image_src = trim($row['image'] ?? '') !== '' ? '../assets/uploads/' . e($row['image']) : '../assets/images/no-image.svg'; ?>
                <tr>
                    <td><div class="admin-product-cell"><img src="<?= $image_src ?>" alt="" onerror="this.src='../assets/images/no-image.svg'"><div><strong><?= e($row['product_name']) ?></strong><small><?= e($row['brand']) ?></small></div></div></td>
                    <td><?= strtoupper(substr(md5($row['product_name']), 0, 8)) ?></td>
                    <td><?= (int) $row['quantity'] ?></td>
                    <td><?= max(0, 80 - (int) $row['quantity']) ?></td>
                    <td><span class="admin-pill <?= (int) $row['quantity'] <= 5 ? 'danger' : 'success' ?>"><?= (int) $row['quantity'] <= 5 ? 'Sắp hết' : 'Còn hàng' ?></span></td>
                    <td class="text-end">
                        <a href="edit_product.php?id=<?= (int) $row['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-pen"></i></a>
                        <a href="delete_product.php?id=<?= (int) $row['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Xóa sản phẩm này?')"><i class="fa-solid fa-trash"></i></a>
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
