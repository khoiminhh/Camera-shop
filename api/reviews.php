<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
ensure_customer_shop_tables($conn);

header('Content-Type: application/json; charset=utf-8');

$request_method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($request_method === 'GET') {
    $product_id = (int) ($_GET['product_id'] ?? 0);

    $stmt = mysqli_prepare(
        $conn,
        "SELECT customer_name, rating, content, created_at
         FROM product_reviews
         WHERE product_id = ?
         AND status = 'visible'
         ORDER BY id DESC"
    );
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $reviews = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $reviews[] = [
            'customer_name' => $row['customer_name'],
            'rating' => (int) $row['rating'],
            'review_text' => $row['content'] ?? '',
            'created_at' => $row['created_at'],
        ];
    }

    echo json_encode($reviews, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'login_required' => true,
        'message' => 'Vui lòng đăng nhập để gửi đánh giá.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$product_id = (int) ($_POST['product_id'] ?? 0);
$rating = min(5, max(1, (int) ($_POST['rating'] ?? 5)));
$content = trim($_POST['review_text'] ?? '');
$customer_name = $_SESSION['fullname'] ?? 'Khách';

if ($product_id <= 0 || $content === '') {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Thiếu sản phẩm hoặc nội dung đánh giá.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$product_stmt = mysqli_prepare($conn, "SELECT product_name FROM products WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($product_stmt, "i", $product_id);
mysqli_stmt_execute($product_stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($product_stmt));

if (!$product) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => 'Không tìm thấy sản phẩm.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$status = 'hidden';
$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO product_reviews
        (product_id, product_name, customer_name, rating, content, status)
     VALUES (?, ?, ?, ?, ?, ?)"
);
mysqli_stmt_bind_param(
    $stmt,
    "ississ",
    $product_id,
    $product['product_name'],
    $customer_name,
    $rating,
    $content,
    $status
);
mysqli_stmt_execute($stmt);

echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
?>
