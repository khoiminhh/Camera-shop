<?php
require_once '../../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$result = mysqli_query(
    $conn,
    "SELECT id, product_name, brand, price, quantity, image, description
     FROM products
     ORDER BY id DESC"
);

$products = [];
while ($row = mysqli_fetch_assoc($result)) {
    $products[] = [
        'id' => (int) $row['id'],
        'name' => $row['product_name'],
        'brand' => $row['brand'],
        'price' => (float) $row['price'],
        'quantity' => (int) $row['quantity'],
        'image' => $row['image'],
        'description' => $row['description'],
    ];
}

echo json_encode(['data' => $products], JSON_UNESCAPED_UNICODE);
?>
