<?php
http_response_code(503);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['message' => 'MoMo is not configured for this shop.']);
?>
