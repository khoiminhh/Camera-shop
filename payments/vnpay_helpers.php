<?php
require_once __DIR__ . '/../config/payment.php';

function vnpay_request_is_valid(array $query)
{
    $provided = (string) ($query['vnp_SecureHash'] ?? '');
    if ($provided === '') {
        return false;
    }

    $data = [];
    foreach ($query as $key => $value) {
        if (strpos((string) $key, 'vnp_') === 0 && $key !== 'vnp_SecureHash' && $key !== 'vnp_SecureHashType') {
            $data[$key] = (string) $value;
        }
    }
    ksort($data);
    $parts = [];
    foreach ($data as $key => $value) {
        $parts[] = urlencode($key) . '=' . urlencode($value);
    }

    $expected = hash_hmac('sha512', implode('&', $parts), VNP_HASHSECRET);
    return hash_equals(strtolower($expected), strtolower($provided));
}

function vnpay_order_matches(mysqli $conn, int $order_id, array $query)
{
    if ($order_id <= 0 || (string) ($query['vnp_TmnCode'] ?? '') !== VNP_TMNCODE) {
        return false;
    }

    $amount = filter_var($query['vnp_Amount'] ?? null, FILTER_VALIDATE_INT);
    if ($amount === false || $amount <= 0) {
        return false;
    }

    $stmt = mysqli_prepare($conn, "SELECT id, total_price, payment_method, order_status FROM orders WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $order_id);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    return $order
        && strtoupper((string) $order['payment_method']) === 'VNPAY'
        && (int) round((float) $order['total_price'] * 100) === $amount
        && $order['order_status'] !== 'cancelled'
        ? $order
        : false;
}

function vnpay_mark_paid(mysqli $conn, int $order_id, array $query)
{
    $transaction_no = trim((string) ($query['vnp_TransactionNo'] ?? ''));
    if ($transaction_no === '') {
        return false;
    }

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, "UPDATE orders SET order_status = CASE WHEN order_status = 'pending' THEN 'confirmed' ELSE order_status END WHERE id = ? AND payment_method = 'VNPAY' AND order_status <> 'cancelled'");
        mysqli_stmt_bind_param($stmt, 'i', $order_id);
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_affected_rows($stmt) < 0) {
            throw new RuntimeException('Order update failed');
        }

        $stmt = mysqli_prepare($conn, "SELECT id FROM payments WHERE order_id = ? LIMIT 1 FOR UPDATE");
        mysqli_stmt_bind_param($stmt, 'i', $order_id);
        mysqli_stmt_execute($stmt);
        $payment = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if ($payment) {
            $stmt = mysqli_prepare($conn, "UPDATE payments SET payment_code = ?, payment_status = 'paid', payment_date = COALESCE(payment_date, NOW()) WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'si', $transaction_no, $payment['id']);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO payments (order_id, payment_code, payment_status, payment_date) VALUES (?, ?, 'paid', NOW())");
            mysqli_stmt_bind_param($stmt, 'is', $order_id, $transaction_no);
        }
        mysqli_stmt_execute($stmt);
        mysqli_commit($conn);
        return true;
    } catch (Throwable $exception) {
        mysqli_rollback($conn);
        return false;
    }
}
?>
