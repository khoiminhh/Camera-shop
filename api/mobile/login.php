<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Methods: POST');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/auth_middleware.php';

use Firebase\JWT\JWT;

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    $data = $_REQUEST;
}

$email = trim($data['email'] ?? $data['username'] ?? '');
$password = (string) ($data['password'] ?? '');

if ($email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Vui long nhap email va mat khau.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT id, fullname, email, password, phone, role, status FROM users WHERE email = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$user || !password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Tai khoan hoac mat khau khong chinh xac.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($user['status'] ?? 'active') !== 'active') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Tai khoan da bi khoa.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$issuedAt = time();
$expire = $issuedAt + (3600 * 24 * 7);
$user_data = [
    'id' => (int) $user['id'],
    'email' => $user['email'],
    'name' => $user['fullname'],
    'phone' => $user['phone'],
    'role' => $user['role'],
];

$payload = [
    'iss' => 'http://localhost/camera-shop',
    'aud' => 'http://localhost/camera-shop',
    'iat' => $issuedAt,
    'exp' => $expire,
    'data' => $user_data,
];

echo json_encode([
    'status' => 'success',
    'message' => 'Dang nhap thanh cong.',
    'token' => JWT::encode($payload, JWT_SECRET_KEY, 'HS256'),
    'expires_in' => $expire,
    'user' => $user_data,
], JSON_UNESCAPED_UNICODE);
