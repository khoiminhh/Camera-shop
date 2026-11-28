<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Methods: POST');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/auth_middleware.php';

$user_info = verify_bearer_token();
$data = json_decode(file_get_contents('php://input'), true);

if (!is_array($data) || empty($data['cart']) || !is_array($data['cart'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Gio hang rong, khong the tao don.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$customer_name = trim($data['customer_name'] ?? $user_info['name'] ?? '');
$phone = trim($data['phone'] ?? $user_info['phone'] ?? '');
$address = trim($data['address'] ?? '');
$payment_method = strtoupper(trim($data['payment_method'] ?? 'COD'));
$payment_method = $payment_method === 'COD' ? 'COD' : '';
$cart_quantities = [];
foreach ($data['cart'] as $cart_item) {
    $product_id = (int) ($cart_item['product_id'] ?? $cart_item['id'] ?? 0);
    $qty = (int) ($cart_item['quantity'] ?? $cart_item['qty'] ?? 0);
    if ($product_id > 0 && $qty > 0) {
        $cart_quantities[$product_id] = ($cart_quantities[$product_id] ?? 0) + $qty;
    }
}
$items = [];
$grand_total = 0;

foreach ($cart_quantities as $product_id => $qty) {

    $stmt = mysqli_prepare($conn, 'SELECT id, price, quantity FROM products WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $product_id);
    mysqli_stmt_execute($stmt);
    $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$product || $qty > (int) $product['quantity']) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'San pham khong hop le hoac vuot qua ton kho.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $price = (float) $product['price'];
    $grand_total += $price * $qty;
    $items[] = ['product_id' => (int) $product['id'], 'quantity' => $qty, 'price' => $price];
}

if (!$items || $customer_name === '' || $phone === '' || $address === '' || $payment_method !== 'COD') {
    http_response_code(400);
    $message = $payment_method === '' ? 'Phuong thuc thanh toan chua duoc ho tro tren mobile.' : 'Vui long nhap day du thong tin nhan hang.';
    echo json_encode(['status' => 'error', 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

mysqli_begin_transaction($conn);

try {
    $user_id = (int) $user_info['id'];
    $shipping_address = $customer_name . ' - ' . $address;
    $stmt = mysqli_prepare($conn, 'INSERT INTO orders (user_id, total_price, payment_method, shipping_address, phone) VALUES (?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($stmt, 'idsss', $user_id, $grand_total, $payment_method, $shipping_address, $phone);
    mysqli_stmt_execute($stmt);
    $order_id = mysqli_insert_id($conn);

    foreach ($items as $item) {
        $stmt = mysqli_prepare($conn, 'INSERT INTO order_details (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'iiid', $order_id, $item['product_id'], $item['quantity'], $item['price']);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare($conn, 'UPDATE products SET quantity = quantity - ? WHERE id = ? AND quantity >= ?');
        mysqli_stmt_bind_param($stmt, 'iii', $item['quantity'], $item['product_id'], $item['quantity']);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) !== 1) {
            throw new Exception('Khong du so luong ton kho.');
        }
    }

    mysqli_commit($conn);
    http_response_code(201);
    echo json_encode([
        'status' => 'success',
        'message' => 'Don hang da duoc tao thanh cong.',
        'order_id' => $order_id,
        'total_price' => $grand_total,
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $exception) {
    mysqli_rollback($conn);
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Tao don that bai: ' . $exception->getMessage()], JSON_UNESCAPED_UNICODE);
}
