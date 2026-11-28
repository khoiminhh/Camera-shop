<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
require_once 'admin_layout.php';

require_admin();
ensure_admin_content_tables($conn);

// Fix tiếng Việt
mysqli_set_charset($conn, "utf8mb4");

$message = '';
$error = '';
$edit_item = null;

$statuses = ['published', 'draft', 'hidden'];

// =========================
// EDIT
// =========================
if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $sql = "SELECT * FROM posts WHERE id = ?";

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
// SAVE POST
// =========================
if (isset($_POST['save_post'])) {

    try {

        $id = (int) ($_POST['id'] ?? 0);

        $title = trim($_POST['title'] ?? '');

        $category = trim($_POST['category'] ?? 'Tin tức');

        $content = trim($_POST['content'] ?? '');

        $published_at = !empty($_POST['published_at'])
            ? $_POST['published_at']
            : null;

        $status = in_array($_POST['status'] ?? '', $statuses, true)
            ? $_POST['status']
            : 'published';

        if ($title === '') {
            throw new Exception('Vui lòng nhập tiêu đề bài viết.');
        }

        // =========================
        // UPDATE
        // =========================
        if ($id > 0) {

            $sql = "UPDATE posts
                    SET
                        title = ?,
                        category = ?,
                        content = ?,
                        status = ?,
                        published_at = ?
                    WHERE id = ?";

            $stmt = mysqli_prepare($conn, $sql);

            if (!$stmt) {
                die("Lỗi UPDATE: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                "sssssi",
                $title,
                $category,
                $content,
                $status,
                $published_at,
                $id
            );

            $message = 'Đã cập nhật bài viết.';
        }

        // =========================
        // INSERT
        // =========================
        else {

            $sql = "INSERT INTO posts
                    (
                        title,
                        category,
                        content,
                        status,
                        published_at
                    )
                    VALUES (?, ?, ?, ?, ?)";

            $stmt = mysqli_prepare($conn, $sql);

            if (!$stmt) {
                die("Lỗi INSERT: " . mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $stmt,
                "sssss",
                $title,
                $category,
                $content,
                $status,
                $published_at
            );

            $message = 'Đã thêm bài viết mới.';
        }

        mysqli_stmt_execute($stmt);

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
// DELETE
// =========================
if (isset($_POST['delete_post'])) {

    $id = (int) ($_POST['id'] ?? 0);

    if ($id > 0) {

        $sql = "DELETE FROM posts WHERE id = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            die("Lỗi DELETE: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmt, "i", $id);

        mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);

        $message = 'Đã xóa bài viết.';
    }
}

// =========================
// LOAD POSTS
// =========================
$result = mysqli_query(
    $conn,
    "SELECT * FROM posts ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Bài viết</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4"
          rel="stylesheet">

</head>

<body class="admin-app">

<?php admin_layout_start('Bài viết', 'Trang chủ / Bài viết'); ?>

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
                <?= $edit_item ? 'Sửa bài viết' : 'Thêm bài viết' ?>
            </h2>

            <p>
                Quản lý nội dung tin tức và hướng dẫn mua camera.
            </p>

        </div>

        <?php if ($edit_item): ?>

            <a href="posts.php"
               class="btn btn-outline-secondary btn-sm">

                Hủy sửa

            </a>

        <?php endif; ?>

    </div>

    <form method="POST">

        <input type="hidden"
               name="id"
               value="<?= (int) ($edit_item['id'] ?? 0) ?>">

        <div class="row g-3">

            <div class="col-md-5">

                <input type="text"
                       name="title"
                       class="form-control"
                       placeholder="Tiêu đề"
                       value="<?= e($edit_item['title'] ?? '') ?>"
                       required>

            </div>

            <div class="col-md-2">

                <input type="text"
                       name="category"
                       class="form-control"
                       placeholder="Danh mục"
                       value="<?= e($edit_item['category'] ?? 'Tin tức') ?>">

            </div>

            <div class="col-md-2">

                <input type="date"
                       name="published_at"
                       class="form-control"
                       value="<?= e($edit_item['published_at'] ?? date('Y-m-d')) ?>">

            </div>

            <div class="col-md-2">

                <select name="status"
                        class="form-select">

                    <?php foreach ($statuses as $status): ?>

                        <option value="<?= e($status) ?>"
                            <?= ($edit_item['status'] ?? 'published') === $status ? 'selected' : '' ?>>

                            <?= e(admin_content_status_label($status)) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-md-1">

                <button type="submit"
                        name="save_post"
                        class="btn btn-primary w-100">

                    <i class="fa-solid fa-floppy-disk"></i>

                </button>

            </div>

            <div class="col-12">

                <textarea name="content"
                          class="form-control"
                          rows="5"
                          placeholder="Nội dung bài viết"><?= e($edit_item['content'] ?? '') ?></textarea>

            </div>

        </div>

    </form>

</section>

<!-- DANH SÁCH -->
<section class="dashboard-panel">

    <div class="admin-section-head">

        <div>

            <h2>Danh sách bài viết</h2>

            <p>
                Cập nhật trạng thái hiển thị và nội dung bài viết.
            </p>

        </div>

    </div>

    <div class="table-responsive dashboard-table">

        <table class="table table-hover align-middle mb-0">

            <thead>

            <tr>

                <th>Tiêu đề</th>

                <th>Danh mục</th>

                <th>Ngày đăng</th>

                <th>Trạng thái</th>

                <th class="text-end">Thao tác</th>

            </tr>

            </thead>

            <tbody>

            <?php while ($post = mysqli_fetch_assoc($result)): ?>

                <tr>

                    <td>

                        <strong>
                            <?= e($post['title']) ?>
                        </strong>

                        <div class="text-muted small text-truncate"
                             style="max-width:420px;">

                            <?= e($post['content']) ?>

                        </div>

                    </td>

                    <td>

                        <?= e($post['category']) ?>

                    </td>

                    <td>

                        <?= e(
                            $post['published_at']
                                ? date('d/m/Y', strtotime($post['published_at']))
                                : '--'
                        ) ?>

                    </td>

                    <td>

                        <span class="admin-pill <?= e(admin_content_status_tone($post['status'])) ?>">

                            <?= e(admin_content_status_label($post['status'])) ?>

                        </span>

                    </td>

                    <td class="text-end">

                        <a href="posts.php?edit=<?= (int) $post['id'] ?>"
                           class="btn btn-outline-primary btn-sm">

                            <i class="fa-solid fa-pen"></i>

                        </a>

                        <form method="POST"
                              class="d-inline"
                              onsubmit="return confirm('Xóa bài viết này?')">

                            <input type="hidden"
                                   name="id"
                                   value="<?= (int) $post['id'] ?>">

                            <button type="submit"
                                    name="delete_post"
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