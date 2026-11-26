<?php

require_once '../config/database.php';

$id = (int) ($_GET['id'] ?? 0);

$product_query = mysqli_query(

    $conn,

    "SELECT *
     FROM products
     WHERE id = $id"
);

$product = mysqli_fetch_assoc($product_query);

if(!$product){

    die("Không tìm thấy sản phẩm");
}

?>

<!DOCTYPE html>

<html lang="vi">

<head>

<meta charset="UTF-8">

<title>

<?= $product['product_name'] ?>

</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet">

</head>

<body>

<div class="container py-5">

<div class="row">

<div class="col-md-6">

<img src="<?= $product['image'] ?>"
     class="img-fluid rounded">

</div>

<div class="col-md-6">

<h1>

<?= $product['product_name'] ?>

</h1>

<h3 class="text-danger">

<?= number_format($product['price']) ?> VND

</h3>

<p>

<?= $product['description'] ?>

</p>

</div>

</div>

<!-- REVIEW FORM -->

<section class="mt-5">

<h3 class="mb-4">

Đánh giá sản phẩm

</h3>

<form method="POST"
      action="submit_review.php">

<input type="hidden"
       name="product_id"
       value="<?= $product['id'] ?>">

<input type="hidden"
       name="product_name"
       value="<?= $product['product_name'] ?>">

<div class="row g-3">

<div class="col-md-6">

<input type="text"
       name="customer_name"
       class="form-control"
       placeholder="Tên của bạn"
       required>

</div>

<div class="col-md-3">

<select name="rating"
        class="form-select">

<option value="5">5 Sao</option>
<option value="4">4 Sao</option>
<option value="3">3 Sao</option>
<option value="2">2 Sao</option>
<option value="1">1 Sao</option>

</select>

</div>

<div class="col-12">

<textarea name="content"
          class="form-control"
          rows="4"
          placeholder="Nhập đánh giá"></textarea>

</div>

<div class="col-12">

<button class="btn btn-primary">

Gửi đánh giá

</button>

</div>

</div>

</form>

</section>

<!-- SHOW REVIEWS -->

<section class="mt-5">

<h3 class="mb-4">

Đánh giá khách hàng

</h3>

<?php

$review_query = mysqli_query(

    $conn,

    "SELECT *
     FROM product_reviews

     WHERE product_id = {$product['id']}
     AND status = 'visible'

     ORDER BY id DESC"
);

?>

<?php while($review = mysqli_fetch_assoc($review_query)): ?>

<div class="card mb-3">

<div class="card-body">

<div class="d-flex
            justify-content-between
            mb-2">

<strong>

<?= $review['customer_name'] ?>

</strong>

<div class="text-warning">

<?= str_repeat('★', $review['rating']) ?>

</div>

</div>

<p>

<?= $review['content'] ?>

</p>

<?php if(!empty($review['reply'])): ?>

<div class="alert alert-primary">

<strong>

Admin:

</strong>

<?= $review['reply'] ?>

</div>

<?php endif; ?>

</div>

</div>

<?php endwhile; ?>

</section>

</div>

</body>

</html>
