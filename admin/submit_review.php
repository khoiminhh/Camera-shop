<?php

require_once '../config/database.php';

mysqli_set_charset($conn, "utf8mb4");

$product_id =
    (int) ($_POST['product_id'] ?? 0);

$product_name =
    trim($_POST['product_name'] ?? '');

$customer_name =
    trim($_POST['customer_name'] ?? '');

$rating =
    (int) ($_POST['rating'] ?? 5);

$content =
    trim($_POST['content'] ?? '');

$stmt = mysqli_prepare(

    $conn,

    "INSERT INTO product_reviews
    (
        product_id,
        product_name,
        customer_name,
        rating,
        content,
        status
    )

    VALUES (?, ?, ?, ?, ?, 'hidden')"
);

mysqli_stmt_bind_param(

    $stmt,

    "issis",

    $product_id,
    $product_name,
    $customer_name,
    $rating,
    $content
);

mysqli_stmt_execute($stmt);

header("Location: " . $_SERVER['HTTP_REFERER']);

exit;
