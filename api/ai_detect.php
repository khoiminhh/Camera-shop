<?php
require_once '../includes/auth.php';
require_login();

header('Content-Type: application/json; charset=utf-8');

echo json_encode([
    'ok' => true,
    'mode' => 'mock',
    'message' => 'AI nhận diện người cần model/camera stream thật. Endpoint này là chỗ nối OpenCV, TensorFlow hoặc dịch vụ AI cloud.',
    'detected_people' => 0,
], JSON_UNESCAPED_UNICODE);
?>
