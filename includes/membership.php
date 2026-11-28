<?php
function membership_tiers()
{
    return [
        ['name' => 'Đồng', 'class' => 'bronze', 'minimum' => 0],
        ['name' => 'Bạc', 'class' => 'silver', 'minimum' => 5000000],
        ['name' => 'Vàng', 'class' => 'gold', 'minimum' => 20000000],
        ['name' => 'Kim cương', 'class' => 'diamond', 'minimum' => 50000000],
    ];
}

function membership_tier($spend)
{
    $tiers = membership_tiers();
    $current_index = 0;
    $spend = max(0, (float) $spend);

    foreach ($tiers as $index => $tier) {
        if ($spend >= $tier['minimum']) {
            $current_index = $index;
        }
    }

    $current = $tiers[$current_index];
    $next = $tiers[$current_index + 1] ?? null;
    $progress = $next
        ? min(100, (($spend - $current['minimum']) / ($next['minimum'] - $current['minimum'])) * 100)
        : 100;

    return [
        'name' => $current['name'],
        'class' => $current['class'],
        'minimum' => $current['minimum'],
        'next' => $next,
        'progress' => (int) round($progress),
    ];
}

function membership_spend_sql()
{
    return "SELECT o.user_id, SUM(o.total_price) AS total_spend
            FROM orders o
            WHERE o.order_status <> 'cancelled'
              AND (
                    o.order_status = 'completed'
                    OR EXISTS (
                        SELECT 1 FROM payments p
                        WHERE p.order_id = o.id AND p.payment_status = 'paid'
                    )
              )
            GROUP BY o.user_id";
}
?>
