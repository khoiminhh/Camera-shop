<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_admin();

$error = '';
$categories = [];
$category_result = mysqli_query($conn, "SELECT id, category_name FROM categories ORDER BY category_name ASC");
while ($category = mysqli_fetch_assoc($category_result)) {
    $categories[] = $category;
}

$brands = [];
$brand_result = mysqli_query($conn, "SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand <> '' ORDER BY brand ASC");
while ($brand = mysqli_fetch_assoc($brand_result)) {
    $brands[] = $brand['brand'];
}

function upload_product_images($files)
{
    $uploaded = [];
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!isset($files['name']) || !is_array($files['name'])) {
        return $uploaded;
    }

    foreach ($files['name'] as $index => $name) {
        if (($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if ($files['error'][$index] !== UPLOAD_ERR_OK) {
            throw new Exception("Upload ảnh thất bại.");
        }

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($extension, $allowed, true)) {
            throw new Exception("Chỉ cho phép ảnh JPG, PNG, GIF hoặc WEBP.");
        }

        $filename = uniqid('camera_', true) . '.' . $extension;
        if (!move_uploaded_file($files['tmp_name'][$index], '../assets/uploads/' . $filename)) {
            throw new Exception("Không thể lưu ảnh upload.");
        }

        $uploaded[] = $filename;
    }

    return $uploaded;
}

if (isset($_POST['add_product'])) {
    try {
        $product_name = trim($_POST['product_name'] ?? '');
        $category_id = (int) ($_POST['category_id'] ?? 0);
        $brand = trim($_POST['brand'] ?? '');
        $price = max(0, (float) ($_POST['price'] ?? 0));
        $quantity = max(0, (int) ($_POST['quantity'] ?? 0));
        $description = trim($_POST['description'] ?? '');

        if ($product_name === '' || $brand === '') {
            throw new Exception("Vui lòng nhập tên sản phẩm và hãng.");
        }

        $images = upload_product_images($_FILES['images'] ?? []);
        $primary_image = $images[0] ?? '';

        $category_value = $category_id > 0 ? $category_id : null;
        $stmt = mysqli_prepare($conn, "INSERT INTO products (category_id, product_name, brand, price, quantity, image, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "issdiss", $category_value, $product_name, $brand, $price, $quantity, $primary_image, $description);
        mysqli_stmt_execute($stmt);
        $product_id = mysqli_insert_id($conn);

        foreach ($images as $index => $image) {
            $is_primary = $index === 0 ? 1 : 0;
            $stmt = mysqli_prepare($conn, "INSERT INTO product_images (product_id, image, is_primary) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isi", $product_id, $image, $is_primary);
            mysqli_stmt_execute($stmt);
        }

        header("Location: products.php");
        exit;
    } catch (Exception $exception) {
        $error = $exception->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thêm sản phẩm</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="page-hero d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="text-white-50 fw-semibold">Kho sản phẩm camera</div>
            <h2 class="fw-bold mb-1">Thêm sản phẩm</h2>
            <p class="mb-0">Nhập thông tin thiết bị, chọn hãng/danh mục và tải nhiều ảnh cho sản phẩm.</p>
        </div>
        <a href="products.php" class="btn btn-outline-light">Quay lại</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Tên sản phẩm</label>
                        <input type="text" name="product_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Hãng</label>
                        <select name="brand" class="form-select" required>
                            <option value="">Chọn hãng</option>
                            <?php foreach ($brands as $brand): ?>
                                <option value="<?= e($brand) ?>"><?= e($brand) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Danh mục</label>
                        <select name="category_id" class="form-select">
                            <option value="">Chưa phân loại</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>"><?= e($category['category_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Giá</label>
                        <input type="number" min="0" name="price" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Số lượng</label>
                        <input type="number" min="0" name="quantity" class="form-control" required>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Hình ảnh sản phẩm</label>
                        <input type="file" name="images[]" class="form-control" accept="image/*" multiple>
                        <div class="form-text">Có thể chọn nhiều ảnh. Ảnh đầu tiên sẽ là ảnh đại diện.</div>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Mô tả</label>
                        <textarea name="description" class="form-control" rows="4"></textarea>
                    </div>
                </div>
                <button type="submit" name="add_product" class="btn btn-success mt-4">Thêm sản phẩm</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
