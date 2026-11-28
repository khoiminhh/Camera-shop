<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once 'admin_layout.php';
require_admin();

$message = '';
$error = '';
$edit_category = null;

if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM categories WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $edit_category = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if (isset($_POST['save_category'])) {
    try {
        $category_id = (int) ($_POST['category_id'] ?? 0);
        $category_name = trim($_POST['category_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($category_name === '') {
            throw new Exception("Vui lòng nhập tên danh mục.");
        }

        if ($category_id > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE categories SET category_name = ?, description = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssi", $category_name, $description, $category_id);
            mysqli_stmt_execute($stmt);
            $message = "Đã cập nhật danh mục.";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO categories (category_name, description) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "ss", $category_name, $description);
            mysqli_stmt_execute($stmt);
            $message = "Đã thêm danh mục mới.";
        }

        $edit_category = null;
    } catch (Exception $exception) {
        $error = $exception->getMessage();
    }
}

if (isset($_POST['delete_category'])) {
    try {
        $category_id = (int) ($_POST['category_id'] ?? 0);
        if ($category_id <= 0) {
            throw new Exception("Danh mục không hợp lệ.");
        }

        $stmt = mysqli_prepare($conn, "DELETE FROM categories WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $category_id);
        mysqli_stmt_execute($stmt);
        $message = "Đã xóa danh mục. Sản phẩm thuộc danh mục này sẽ chuyển về chưa phân loại.";
    } catch (Exception $exception) {
        $error = $exception->getMessage();
    }
}

$result = mysqli_query(
    $conn,
    "SELECT categories.*, COUNT(products.id) AS product_count
     FROM categories
     LEFT JOIN products ON products.category_id = categories.id
     GROUP BY categories.id, categories.category_name, categories.description
     ORDER BY categories.id DESC"
);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Danh mục</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body class="admin-app">
<?php admin_layout_start('Danh mục', 'Trang chủ / Danh mục'); ?>

<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="admin-two-column">
    <section class="dashboard-panel">
        <div class="admin-section-head">
            <div>
                <h2><?= $edit_category ? 'Sửa danh mục' : 'Thêm danh mục' ?></h2>
                <p>Tạo nhóm sản phẩm để khách hàng dễ tìm kiếm.</p>
            </div>
        </div>
        <form method="POST">
            <input type="hidden" name="category_id" value="<?= (int) ($edit_category['id'] ?? 0) ?>">
            <div class="mb-3">
                <label class="form-label">Tên danh mục</label>
                <input type="text" name="category_name" class="form-control" value="<?= e($edit_category['category_name'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Mô tả</label>
                <textarea name="description" class="form-control" rows="5"><?= e($edit_category['description'] ?? '') ?></textarea>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" name="save_category" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> <?= $edit_category ? 'Cập nhật' : 'Thêm danh mục' ?></button>
                <?php if ($edit_category): ?><a href="categories.php" class="btn btn-outline-secondary">Hủy</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section class="dashboard-panel">
        <div class="admin-section-head">
            <div>
                <h2>Danh sách danh mục</h2>
                <p>Theo dõi số lượng sản phẩm theo từng danh mục.</p>
            </div>
        </div>
        <div class="table-responsive dashboard-table">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th>Danh mục</th>
                    <th>Số sản phẩm</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td>
                            <strong><?= e($row['category_name']) ?></strong>
                            <div class="text-muted small"><?= e($row['description']) ?></div>
                        </td>
                        <td><?= (int) $row['product_count'] ?></td>
                        <td><span class="admin-pill success">Hiển thị</span></td>
                        <td class="text-end">
                            <a href="categories.php?edit=<?= (int) $row['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-pen"></i></a>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Xóa danh mục này? Sản phẩm sẽ chuyển về chưa phân loại.')">
                                <input type="hidden" name="category_id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" name="delete_category" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php admin_layout_end(); ?>
</body>
</html>
