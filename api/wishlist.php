<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();
ensure_customer_shop_tables($conn);

header('Content-Type: application/json; charset=utf-8');

$product_id = (int) ($_POST['product_id'] ?? 0);

if ($product_id <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Product id is invalid']);
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $_SESSION['user_id'], $product_id);
mysqli_stmt_execute($stmt);
$existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($existing) {
    $stmt = mysqli_prepare($conn, "DELETE FROM wishlists WHERE user_id = ? AND product_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $_SESSION['user_id'], $product_id);
    mysqli_stmt_execute($stmt);
    echo json_encode(['ok' => true, 'wished' => false]);
    exit;
}

$stmt = mysqli_prepare($conn, "INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (?, ?)");
mysqli_stmt_bind_param($stmt, "ii", $_SESSION['user_id'], $product_id);
mysqli_stmt_execute($stmt);

echo json_encode(['ok' => true, 'wished' => true]);
?>
