<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();
ensure_customer_shop_tables($conn);

header('Content-Type: application/json; charset=utf-8');

$request_method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($request_method === 'POST') {
    $message = trim($_POST['message'] ?? '');

    if ($message !== '') {
        $is_admin = is_admin() ? 1 : 0;
        $stmt = mysqli_prepare($conn, "INSERT INTO chat_messages (user_id, sender_name, message, is_admin) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "issi", $_SESSION['user_id'], $_SESSION['fullname'], $message, $is_admin);
        mysqli_stmt_execute($stmt);
    }
}

$after_id = (int) ($_GET['after_id'] ?? 0);
if (is_admin()) {
    $stmt = mysqli_prepare($conn, "SELECT id, sender_name, message, is_admin, created_at FROM chat_messages WHERE id > ? ORDER BY id ASC LIMIT 50");
    mysqli_stmt_bind_param($stmt, "i", $after_id);
} else {
    $stmt = mysqli_prepare($conn, "SELECT id, sender_name, message, is_admin, created_at FROM chat_messages WHERE user_id = ? AND id > ? ORDER BY id ASC LIMIT 50");
    mysqli_stmt_bind_param($stmt, "ii", $_SESSION['user_id'], $after_id);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$messages = [];
while ($row = mysqli_fetch_assoc($result)) {
    $messages[] = [
        'id' => (int) $row['id'],
        'sender' => $row['sender_name'],
        'message' => $row['message'],
        'is_admin' => (bool) $row['is_admin'],
        'created_at' => $row['created_at'],
    ];
}

echo json_encode(['messages' => $messages], JSON_UNESCAPED_UNICODE);
?>
