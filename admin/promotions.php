<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
require_once 'admin_layout.php';

require_admin();
ensure_admin_content_tables($conn);

// Fix lỗi tiếng Việt
mysqli_set_charset($conn, "utf8mb4");

$message = '';
$error = '';
$edit_item = null;

$statuses = ['active', 'upcoming', 'expired', 'hidden'];

// =========================
// LẤY DỮ LIỆU ĐỂ SỬA
// =========================
if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $sql = "SELECT * FROM promotions WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die("Lỗi SELECT: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $id);

    mysqli_stmt_execute($stmt);

    $result_edit = mysqli_stmt_get_result($stmt);

    $edit_item = mysqli_fetch_assoc($result_edit);

    mysqli_stmt_close($stmt);
}

// =========================
// THÊM / SỬA KHUYẾN MÃI
// =========================
if (isset($_POST['save_promotion'])) {

    try {

        $id = (int) ($_POST['id'] ?? 0);

        $name = trim($_POST['promotion_name'] ?? '');

        $type = trim($_POST['promotion_type'] ?? 'Giảm giá');

        $value = trim($_POST['discount_value'] ?? '0%');

        $start_date = !empty($_POST['start_date'])
            ? $_POST['start_date']
            : null;

        $end_date = !empty($_POST['end_date'])
            ? $_POST['end_date']
            : null;

        $status = in_array($_POST['status'] ?? '', $statuses, true)
            ? $_POST['status']
            : 'active';

        // Kiểm tra dữ liệu
        if ($name === '') {
            throw new Exception('Vui lòng nhập tên chương trình.');
        }

        // =========================
        // UPDATE
        // =========================
        if ($id > 0) {

            $sql = "UPDATE promotions
                    SET
                        promotion_name = ?,
                        promotion_type = ?,
                        discount_value = ?,
                        start_date = ?,
                        end_date = ?,
                        status = ?
                    WHERE id = ?";

            $stmt = mysqli_prepare($conn, $sql);

            if (!$stmt) {
                die("Lỗi UPDATE: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                "ssssssi",
                $name,
                $type,
                $value,
                $start_date,
                $end_date,
                $status,
                $id
            );

            $message = 'Đã cập nhật khuyến mãi.';
        }

        // =========================
        // INSERT
        // =========================
        else {

            $sql = "INSERT INTO promotions
                    (
                        promotion_name,
                        promotion_type,
                        discount_value,
                        start_date,
                        end_date,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?)";

            $stmt = mysqli_prepare($conn, $sql);

            if (!$stmt) {
                die("Lỗi INSERT: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                "ssssss",
                $name,
                $type,
                $value,
                $start_date,
                $end_date,
                $status
            );

            $message = 'Đã thêm khuyến mãi mới.';
        }

        // Execute
        mysqli_stmt_execute($stmt);

        // Kiểm tra lỗi execute
        if (mysqli_stmt_error($stmt)) {
            die("Lỗi execute: " . mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);

        $edit_item = null;

    } catch (Exception $exception) {

        $error = $exception->getMessage();
    }
}

// =========================
// XÓA
// =========================
if (isset($_POST['delete_promotion'])) {

    $id = (int) ($_POST['id'] ?? 0);

    if ($id > 0) {

        $sql = "DELETE FROM promotions WHERE id = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            die("Lỗi DELETE: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmt, "i", $id);

        mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);

        $message = 'Đã xóa khuyến mãi.';
    }
}

// =========================
// LOAD DANH SÁCH
// =========================
$result = mysqli_query(
    $conn,
    "SELECT * FROM promotions ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Khuyến mãi</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">

</head>

<body class="admin-app">

<?php admin_layout_start('Khuyến mãi', 'Trang chủ / Khuyến mãi'); ?>

<?php if ($message): ?>
    <div class="alert alert-success">
        <?= e($message) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<!-- FORM -->
<section class="dashboard-panel mb-4">

    <div class="admin-section-head">

        <div>
            <h2>
                <?= $edit_item ? 'Sửa khuyến mãi' : 'Thêm khuyến mãi' ?>
            </h2>

            <p>
                Thiết lập chương trình ưu đãi và thời gian áp dụng.
            </p>
        </div>

        <?php if ($edit_item): ?>
            <a href="promotions.php"
               class="btn btn-outline-secondary btn-sm">
                Hủy sửa
            </a>
        <?php endif; ?>

    </div>

    <form method="POST" class="admin-inline-form">

        <input type="hidden"
               name="id"
               value="<?= (int) ($edit_item['id'] ?? 0) ?>">

        <input type="text"
               name="promotion_name"
               class="form-control"
               placeholder="Tên chương trình"
               value="<?= e($edit_item['promotion_name'] ?? '') ?>"
               required>

        <input type="text"
               name="promotion_type"
               class="form-control"
               placeholder="Loại"
               value="<?= e($edit_item['promotion_type'] ?? 'Giảm giá') ?>">

        <input type="text"
               name="discount_value"
               class="form-control"
               placeholder="Giá trị"
               value="<?= e($edit_item['discount_value'] ?? '') ?>">

        <input type="date"
               name="start_date"
               class="form-control"
               value="<?= e($edit_item['start_date'] ?? '') ?>">

        <input type="date"
               name="end_date"
               class="form-control"
               value="<?= e($edit_item['end_date'] ?? '') ?>">

        <select name="status" class="form-select">

            <?php foreach ($statuses as $status): ?>

                <option value="<?= e($status) ?>"
                    <?= ($edit_item['status'] ?? 'active') === $status ? 'selected' : '' ?>>

                    <?= e(admin_content_status_label($status)) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit"
                name="save_promotion"
                class="btn btn-primary">

            <i class="fa-solid fa-floppy-disk"></i>
            Lưu

        </button>

    </form>

</section>

<!-- DANH SÁCH -->
<section class="dashboard-panel">

    <div class="admin-section-head">

        <div>

            <h2>Chương trình khuyến mãi</h2>

            <p>
                Quản lý mã giảm giá và thời gian áp dụng.
            </p>

        </div>

    </div>

    <div class="table-responsive dashboard-table">

        <table class="table table-hover align-middle mb-0">

            <thead>

            <tr>

                <th>Tên chương trình</th>

                <th>Loại</th>

                <th>Giá trị</th>

                <th>Thời gian</th>

                <th>Trạng thái</th>

                <th class="text-end">Thao tác</th>

            </tr>

            </thead>

            <tbody>

            <?php while ($item = mysqli_fetch_assoc($result)): ?>

                <tr>

                    <td>
                        <strong>
                            <?= e($item['promotion_name']) ?>
                        </strong>
                    </td>

                    <td>
                        <?= e($item['promotion_type']) ?>
                    </td>

                    <td>
                        <?= e($item['discount_value']) ?>
                    </td>

                    <td>

                        <?= e(
                            ($item['start_date'] ?: '--')
                            . ' - '
                            . ($item['end_date'] ?: '--')
                        ) ?>

                    </td>

                    <td>

                        <span class="admin-pill <?= e(admin_content_status_tone($item['status'])) ?>">

                            <?= e(admin_content_status_label($item['status'])) ?>

                        </span>

                    </td>

                    <td class="text-end">

                        <a href="promotions.php?edit=<?= (int) $item['id'] ?>"
                           class="btn btn-outline-primary btn-sm">

                            <i class="fa-solid fa-pen"></i>

                        </a>

                        <form method="POST"
                              class="d-inline"
                              onsubmit="return confirm('Xóa khuyến mãi này?')">

                            <input type="hidden"
                                   name="id"
                                   value="<?= (int) $item['id'] ?>">

                            <button type="submit"
                                    name="delete_promotion"
                                    class="btn btn-outline-danger btn-sm">

                                <i class="fa-solid fa-trash"></i>

                            </button>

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