<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
require_once 'admin_layout.php';

require_admin();
ensure_admin_content_tables($conn);

mysqli_set_charset($conn, "utf8mb4");

$message = '';
$error = '';
$edit_item = null;

$statuses = ['visible', 'hidden'];

$products = [];

// =====================
// MARK REVIEW READ
// =====================
mysqli_query(
    $conn,
    "UPDATE product_reviews
     SET is_read = 1"
);

// =====================
// STATS
// =====================
$total_reviews = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT COUNT(*) total
         FROM product_reviews"
    )
)['total'];

$avg_rating = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT AVG(rating) avg_rate
         FROM product_reviews"
    )
)['avg_rate'];

$hidden_reviews = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT COUNT(*) total
         FROM product_reviews
         WHERE status='hidden'"
    )
)['total'];

$new_reviews = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT COUNT(*) total
         FROM product_reviews
         WHERE is_read = 0"
    )
)['total'];

// =====================
// PRODUCTS
// =====================
$product_result = mysqli_query(
    $conn,
    "SELECT id, product_name
     FROM products
     ORDER BY product_name ASC"
);

while ($product_result && $product = mysqli_fetch_assoc($product_result)) {
    $products[] = $product;
}

// =====================
// EDIT
// =====================
if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM product_reviews
         WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);

    mysqli_stmt_execute($stmt);

    $edit_item = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );
}

// =====================
// SAVE
// =====================
if (isset($_POST['save_review'])) {

    try {

        $id = (int) ($_POST['id'] ?? 0);

        $product_id =
            (int) ($_POST['product_id'] ?? 0);

        $product_name =
            trim($_POST['product_name'] ?? '');

        $customer_name =
            trim($_POST['customer_name'] ?? '');

        $rating =
            min(5, max(1,
            (int) ($_POST['rating'] ?? 5)));

        $content =
            trim($_POST['content'] ?? '');

        $reply =
            trim($_POST['reply'] ?? '');

        $status =
            in_array(
                $_POST['status'] ?? '',
                $statuses,
                true
            )
            ? $_POST['status']
            : 'visible';

        // AUTO PRODUCT NAME
        if ($product_id > 0) {

            $stmt = mysqli_prepare(
                $conn,
                "SELECT product_name
                 FROM products
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $product_id
            );

            mysqli_stmt_execute($stmt);

            $product =
                mysqli_fetch_assoc(
                    mysqli_stmt_get_result($stmt)
                );

            $product_name =
                $product['product_name']
                ?? $product_name;
        }

        if (
            $product_name === ''
            || $customer_name === ''
        ) {
            throw new Exception(
                'Vui lòng nhập sản phẩm và khách hàng.'
            );
        }

        $product_id_value =
            $product_id > 0
            ? $product_id
            : null;

        // UPDATE
        if ($id > 0) {

            $stmt = mysqli_prepare(
                $conn,
                "UPDATE product_reviews

                 SET
                    product_id = ?,
                    product_name = ?,
                    customer_name = ?,
                    rating = ?,
                    content = ?,
                    reply = ?,
                    replied_at = NOW(),
                    status = ?

                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ississsi",
                $product_id_value,
                $product_name,
                $customer_name,
                $rating,
                $content,
                $reply,
                $status,
                $id
            );

            $message =
                'Đã cập nhật đánh giá.';
        }

        // INSERT
        else {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO product_reviews
                (
                    product_id,
                    product_name,
                    customer_name,
                    rating,
                    content,
                    reply,
                    status
                )

                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ississs",
                $product_id_value,
                $product_name,
                $customer_name,
                $rating,
                $content,
                $reply,
                $status
            );

            $message =
                'Đã thêm đánh giá mới.';
        }

        mysqli_stmt_execute($stmt);

        $edit_item = null;

    } catch (Exception $exception) {

        $error =
            $exception->getMessage();
    }
}

// =====================
// DELETE
// =====================
if (isset($_POST['delete_review'])) {

    $id = (int) ($_POST['id'] ?? 0);

    if ($id > 0) {

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM product_reviews
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "i",
            $id
        );

        mysqli_stmt_execute($stmt);

        $message =
            'Đã xóa đánh giá.';
    }
}

// =====================
// FILTER STAR
// =====================
$where = "";

if (
    isset($_GET['star'])
    && $_GET['star'] != ''
) {

    $star = (int) $_GET['star'];

    $where =
        "WHERE rating = $star";
}

// =====================
// REVIEWS
// =====================
$result = mysqli_query(
    $conn,
    "SELECT *
     FROM product_reviews

     $where

     ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html lang="vi">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Đánh giá</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet">

<link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<link href="../assets/css/shop-modern.css?v=enterprise-2026-4"
      rel="stylesheet">

</head>

<body class="admin-app">

<?php
admin_layout_start(
    'Đánh giá sản phẩm',
    'Trang chủ / Đánh giá'
);
?>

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

<!-- STATS -->
<div class="dashboard-stats admin-mini-stats mb-4">

    <article class="dashboard-stat-card">

        <span class="dashboard-stat-icon blue">

            <i class="fa-solid fa-star"></i>

        </span>

        <div>

            <div class="dashboard-stat-label">
                Tổng đánh giá
            </div>

            <div class="dashboard-stat-value">
                <?= $total_reviews ?>
            </div>

        </div>

    </article>

    <article class="dashboard-stat-card">

        <span class="dashboard-stat-icon yellow">

            <i class="fa-solid fa-ranking-star"></i>

        </span>

        <div>

            <div class="dashboard-stat-label">
                Trung bình sao
            </div>

            <div class="dashboard-stat-value">
                <?= round($avg_rating, 1) ?>
            </div>

        </div>

    </article>

    <article class="dashboard-stat-card">

        <span class="dashboard-stat-icon red">

            <i class="fa-solid fa-eye-slash"></i>

        </span>

        <div>

            <div class="dashboard-stat-label">
                Đánh giá ẩn
            </div>

            <div class="dashboard-stat-value">
                <?= $hidden_reviews ?>
            </div>

        </div>

    </article>

    <article class="dashboard-stat-card">

        <span class="dashboard-stat-icon green">

            <i class="fa-solid fa-bell"></i>

        </span>

        <div>

            <div class="dashboard-stat-label">
                Review mới
            </div>

            <div class="dashboard-stat-value">
                <?= $new_reviews ?>
            </div>

        </div>

    </article>

</div>

<!-- FILTER -->
<section class="dashboard-panel mb-4">

<form method="GET">

<div class="row g-2">

<div class="col-md-3">

<select name="star"
        class="form-select">

<option value="">
    Tất cả sao
</option>

<option value="5">5 sao</option>
<option value="4">4 sao</option>
<option value="3">3 sao</option>
<option value="2">2 sao</option>
<option value="1">1 sao</option>

</select>

</div>

<div class="col-md-2">

<button class="btn btn-primary w-100">

    Lọc đánh giá

</button>

</div>

</div>

</form>

<?php if ($edit_item): ?>
<script>
document.querySelector('textarea[name="content"]').value = <?= json_encode($edit_item['content'] ?? '', JSON_UNESCAPED_UNICODE) ?>;
document.querySelector('textarea[name="reply"]').value = <?= json_encode($edit_item['reply'] ?? '', JSON_UNESCAPED_UNICODE) ?>;
</script>
<?php endif; ?>

</section>

<!-- FORM -->
<section class="dashboard-panel mb-4">

<div class="admin-section-head">

<div>

<h2>

<?= $edit_item ? 'Sửa đánh giá' : 'Thêm đánh giá' ?>

</h2>

<p>

Duyệt phản hồi và trải nghiệm khách hàng.

</p>

</div>

</div>

<form method="POST">

<input type="hidden"
       name="id"
       value="<?= (int) ($edit_item['id'] ?? 0) ?>">

<div class="row g-3">

<div class="col-md-4">

<select name="product_id"
        class="form-select">

<option value="0">

Chọn sản phẩm

</option>

<?php foreach ($products as $product): ?>

<option value="<?= (int) $product['id'] ?>" <?= (int) ($edit_item['product_id'] ?? 0) === (int) $product['id'] ? 'selected' : '' ?>>

<?= e($product['product_name']) ?>

</option>

<?php endforeach; ?>

</select>

</div>

<div class="col-md-2">

<input type="text"
       name="customer_name"
       class="form-control"
       placeholder="Khách hàng"
       value="<?= e($edit_item['customer_name'] ?? '') ?>"
       required>

</div>

<div class="col-md-1">

<input type="number"
       name="rating"
       class="form-control"
       min="1"
       max="5"
       value="<?= (int) ($edit_item['rating'] ?? 5) ?>">

</div>

<div class="col-md-2">

<select name="status"
        class="form-select">

<option value="visible" <?= ($edit_item['status'] ?? 'visible') === 'visible' ? 'selected' : '' ?>>

Hiển thị

</option>

<option value="hidden" <?= ($edit_item['status'] ?? '') === 'hidden' ? 'selected' : '' ?>>

Ẩn

</option>

</select>

</div>

<div class="col-md-3">

<button type="submit"
        name="save_review"
        class="btn btn-primary w-100">

<i class="fa-solid fa-floppy-disk"></i>

Lưu đánh giá

</button>

</div>

<div class="col-12">

<textarea name="content"
          class="form-control"
          rows="3"
          placeholder="Nội dung đánh giá"></textarea>

</div>

<div class="col-12">

<textarea name="reply"
          class="form-control"
          rows="2"
          placeholder="Phản hồi khách hàng..."></textarea>

</div>

</div>

</form>

</section>

<!-- TABLE -->
<section class="dashboard-panel">

<div class="admin-section-head">

<div>

<h2>

Danh sách đánh giá

</h2>

<p>

Quản lý hiển thị đánh giá khách hàng.

</p>

</div>

</div>

<div class="table-responsive dashboard-table">

<table class="table table-hover align-middle mb-0">

<thead>

<tr>

<th>Sản phẩm</th>
<th>Khách hàng</th>
<th>Sao</th>
<th>Nội dung</th>
<th>Phản hồi</th>
<th>Trạng thái</th>
<th class="text-end">Thao tác</th>

</tr>

</thead>

<tbody>

<?php while ($review = mysqli_fetch_assoc($result)): ?>

<tr>

<td>

<strong>

<?= e($review['product_name']) ?>

</strong>

</td>

<td>

<?= e($review['customer_name']) ?>

</td>

<td class="text-warning">

<?= str_repeat('★', (int) $review['rating']) ?>

</td>

<td>

<?= e($review['content']) ?>

</td>

<td>

<?php if (!empty($review['reply'])): ?>

<div class="alert alert-success p-2 mb-0">

<?= e($review['reply']) ?>

</div>

<?php else: ?>

<span class="text-muted">

Chưa phản hồi

</span>

<?php endif; ?>

</td>

<td>

<span class="admin-pill <?= e(admin_content_status_tone($review['status'])) ?>">

<?= e(admin_content_status_label($review['status'])) ?>

</span>

</td>

<td class="text-end">

<a href="reviews.php?edit=<?= (int) $review['id'] ?>"
   class="btn btn-outline-primary btn-sm">

<i class="fa-solid fa-pen"></i>

</a>

<form method="POST"
      class="d-inline"
      onsubmit="return confirm('Xóa đánh giá này?')">

<input type="hidden"
       name="id"
       value="<?= (int) $review['id'] ?>">

<button type="submit"
        name="delete_review"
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
