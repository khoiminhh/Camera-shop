<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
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

$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$row) {
    header("Location: products.php");
    exit;
}

function upload_more_images($files)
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

if (isset($_POST['update_product'])) {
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

        $images = upload_more_images($_FILES['images'] ?? []);
        $primary_image = $row['image'];

        if ($images) {
            $primary_image = $images[0];
        }

        $category_value = $category_id > 0 ? $category_id : null;
        $stmt = mysqli_prepare($conn, "UPDATE products SET category_id = ?, product_name = ?, brand = ?, price = ?, quantity = ?, image = ?, description = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "issdissi", $category_value, $product_name, $brand, $price, $quantity, $primary_image, $description, $id);
        mysqli_stmt_execute($stmt);

        if ($images) {
            $stmt = mysqli_prepare($conn, "UPDATE product_images SET is_primary = 0 WHERE product_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            foreach ($images as $index => $image) {
                $is_primary = $index === 0 ? 1 : 0;
                $stmt = mysqli_prepare($conn, "INSERT INTO product_images (product_id, image, is_primary) VALUES (?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "isi", $id, $image, $is_primary);
                mysqli_stmt_execute($stmt);
            }
        }

        header("Location: products.php");
        exit;
    } catch (Exception $exception) {
        $error = $exception->getMessage();
    }
}

$images = [];
$stmt = mysqli_prepare($conn, "SELECT image, is_primary FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, id ASC");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$image_result = mysqli_stmt_get_result($stmt);
while ($image_row = mysqli_fetch_assoc($image_result)) {
    $images[] = $image_row;
}

if (!$images && trim($row['image'] ?? '') !== '') {
    $images[] = ['image' => $row['image'], 'is_primary' => 1];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sửa sản phẩm</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="page-hero d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="text-white-50 fw-semibold">Kho sản phẩm camera</div>
            <h2 class="fw-bold mb-1">Sửa sản phẩm</h2>
            <p class="mb-0">Cập nhật thông tin, tồn kho, hãng/danh mục và ảnh đại diện của sản phẩm.</p>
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
                        <input type="text" name="product_name" class="form-control" value="<?= e($row['product_name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Hãng</label>
                        <select name="brand" class="form-select" required>
                            <option value="">Chọn hãng</option>
                            <?php foreach ($brands as $brand): ?>
                                <option value="<?= e($brand) ?>" <?= $row['brand'] === $brand ? 'selected' : '' ?>>
                                    <?= e($brand) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Danh mục</label>
                        <select name="category_id" class="form-select">
                            <option value="">Chưa phân loại</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>" <?= (int) ($row['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
                                    <?= e($category['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Giá</label>
                        <input type="number" min="0" name="price" class="form-control" value="<?= e($row['price']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Số lượng</label>
                        <input type="number" min="0" name="quantity" class="form-control" value="<?= (int) $row['quantity'] ?>" required>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Ảnh hiện tại</label>
                        <div class="d-flex gap-2 flex-wrap">
                            <?php foreach ($images as $image): ?>
                                <div>
                                    <img src="../assets/uploads/<?= e($image['image']) ?>" width="120" height="82" style="object-fit: cover;" alt="">
                                    <?php if ((int) $image['is_primary'] === 1): ?>
                                        <div class="badge text-bg-primary mt-1">Ảnh chính</div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Thêm ảnh mới</label>
                        <input type="file" name="images[]" class="form-control" accept="image/*" multiple>
                        <div class="form-text">Nếu chọn ảnh mới, ảnh đầu tiên sẽ thành ảnh đại diện.</div>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Mô tả</label>
                        <textarea name="description" class="form-control" rows="4"><?= e($row['description']) ?></textarea>
                    </div>
                </div>
                <button type="submit" name="update_product" class="btn btn-success mt-4">Cập nhật</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
