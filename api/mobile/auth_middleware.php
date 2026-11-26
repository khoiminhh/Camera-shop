<?php
require_once __DIR__ . '/../../vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

define('JWT_SECRET_KEY', 'Camera_Shop_Secret_Key_Super_Secure_2026'); // Khóa bí mật để băm token

function verify_bearer_token() {
    $headers = getallheaders();
    $authHeader = isset($headers['Authorization']) ? $headers['Authorization'] : '';

    if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        $jwt = $matches[1];
        try {
            // Giải mã mã token bằng khóa bí mật với thuật toán HS256
            $decoded = JWT::decode($jwt, new Key(JWT_SECRET_KEY, 'HS256'));
            return (array) $decoded->data; // Trả về thông tin User (id, tên, sđt) lưu trong Token
        } catch (Exception $e) {
            http_response_code(410); // Token không hợp lệ hoặc hết hạn
            echo json_encode(["status" => "error", "message" => "Token không hợp lệ hoặc đã hết hạn."]);
            exit;
        }
    }

    http_response_code(401); // Không có quyền truy cập
    echo json_encode(["status" => "error", "message" => "Vui lòng cung cấp mã truy cập Token hợp lệ."]);
    exit;
}
?>