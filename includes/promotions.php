<?php
function ensure_order_promotion_columns(mysqli $conn)
{
    $columns = [
        'promotion_name' => "ALTER TABLE orders ADD COLUMN promotion_name VARCHAR(180) DEFAULT NULL",
        'discount_amount' => "ALTER TABLE orders ADD COLUMN discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0",
    ];
    foreach ($columns as $column => $sql) {
        $result = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE '" . $column . "'");
        if ($result && mysqli_num_rows($result) === 0) {
            mysqli_query($conn, $sql);
        }
    }
}

function get_active_promotions(mysqli $conn)
{
    $result = mysqli_query(
        $conn,
        "SELECT id, promotion_name, promotion_type, discount_value
         FROM promotions
         WHERE status = 'active'
           AND (start_date IS NULL OR start_date <= CURRENT_DATE)
           AND (end_date IS NULL OR end_date >= CURRENT_DATE)
         ORDER BY id DESC"
    );
    $promotions = [];
    while ($result && ($row = mysqli_fetch_assoc($result))) {
        if (stripos($row['promotion_type'], 'vận chuyển') !== false || stripos($row['promotion_type'], 'van chuyen') !== false) {
            continue;
        }
        $promotions[] = $row;
    }
    return $promotions;
}

function promotion_discount_amount(array $promotion, float $subtotal)
{
    $value_text = trim((string) $promotion['discount_value']);
    if (strpos($value_text, '%') !== false) {
        $numeric = (float) preg_replace('/[^0-9.]/', '', str_replace(',', '.', $value_text));
        $numeric = min(100, max(0, $numeric));
        return round($subtotal * $numeric / 100, 2);
    }
    $numeric = (float) preg_replace('/\D/', '', $value_text);
    return round(min($subtotal, max(0, $numeric)), 2);
}
?>
