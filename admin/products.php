<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once 'admin_layout.php';
require_admin();

$q = trim($_GET['q'] ?? '');
$sql = "SELECT products.*, categories.category_name
        FROM products
        LEFT JOIN categories ON categories.id = products.category_id";

if ($q !== '') {
    $like = '%' . $q . '%';
    $sql .= " WHERE products.product_name LIKE ? OR products.brand LIKE ? OR categories.category_name LIKE ? OR products.description LIKE ?";
    $sql .= " ORDER BY products.id DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssss", $like, $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $sql .= " ORDER BY products.id DESC";
    $result = mysqli_query($conn, $sql);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sản phẩm</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body class="admin-app">
<?php admin_layout_start('Sản phẩm', 'Trang chủ / Sản phẩm'); ?>

<section class="dashboard-panel">
    <div class="admin-section-head">
        <div>
            <h2>Danh sách sản phẩm</h2>
            <p><?= $q === '' ? 'Quản lý hình ảnh, danh mục, giá bán và tồn kho.' : 'Kết quả tìm kiếm cho "' . e($q) . '".' ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="categories.php" class="btn btn-outline-primary"><i class="fa-solid fa-folder-tree"></i> Danh mục</a>
            <a href="purchase_invoice.php" class="btn btn-outline-warning"><i class="fa-solid fa-truck-ramp-box"></i> Nhập hàng</a>
            <a href="add_product.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Thêm sản phẩm</a>
        </div>
    </div>

    <div class="table-responsive dashboard-table">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Sản phẩm</th>
                <th>Danh mục</th>
                <th>Giá bán</th>
                <th>Tồn kho</th>
                <th>Trạng thái</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <?php
                $image_src = trim($row['image'] ?? '') !== '' ? '../assets/uploads/' . e($row['image']) : '../assets/images/no-image.svg';
                $in_stock = (int) $row['quantity'] > 0;
                ?>
                <tr>
                    <td>
                        <div class="admin-product-cell">
                            <img src="<?= $image_src ?>" alt="<?= e($row['product_name']) ?>" onerror="this.src='../assets/images/no-image.svg'">
                            <div>
                                <strong><?= e($row['product_name']) ?></strong>
                                <small><?= e($row['brand']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td><?= e($row['category_name'] ?? 'Chưa phân loại') ?></td>
                    <td><?= money($row['price']) ?></td>
                    <td><?= (int) $row['quantity'] ?></td>
                    <td><span class="admin-pill <?= $in_stock ? 'success' : 'danger' ?>"><?= $in_stock ? 'Hiển thị' : 'Hết hàng' ?></span></td>
                    <td class="text-end">
                        <div class="d-flex flex-wrap gap-2 justify-content-end">
                            <a href="edit_product.php?id=<?= (int) $row['id'] ?>" class="btn btn-primary btn-sm" title="Quản lý sản phẩm">
                                <i class="fa-solid fa-gear"></i> QL
                            </a>
                            <a href="edit_product.php?id=<?= (int) $row['id'] ?>" class="btn btn-outline-primary btn-sm" title="Sửa">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                            <a href="delete_product.php?id=<?= (int) $row['id'] ?>" class="btn btn-outline-danger btn-sm" title="Xóa" onclick="return confirm('Xóa sản phẩm này?')">
                                <i class="fa-solid fa-trash"></i>
                            </a>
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
