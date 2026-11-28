<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
require_admin();
ensure_admin_invoice_tables($conn);

$error = '';
$products = [];
$product_result = mysqli_query($conn, "SELECT id, product_name, brand, price, quantity FROM products ORDER BY product_name ASC");
while ($product = mysqli_fetch_assoc($product_result)) {
    $products[] = $product;
}

if (isset($_POST['create_sale'])) {
    $transaction_started = false;

    try {
        $customer_name = trim($_POST['customer_name'] ?? 'Khách mua tại quầy');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? 'Bán tại quầy');
        $payment_method = trim($_POST['payment_method'] ?? 'Tiền mặt');
        $product_ids = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        $items = [];
        $grand_total = 0;

        foreach ($product_ids as $index => $product_id) {
            $product_id = (int) $product_id;
            $qty = max(0, (int) ($quantities[$index] ?? 0));

            if ($product_id <= 0 || $qty <= 0) {
                continue;
            }

            $stmt = mysqli_prepare($conn, "SELECT id, price, quantity FROM products WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $product_id);
            mysqli_stmt_execute($stmt);
            $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if (!$product) {
                throw new Exception("Sản phẩm không hợp lệ.");
            }

            if ($qty > (int) $product['quantity']) {
                throw new Exception("Sản phẩm #" . $product_id . " không đủ tồn kho.");
            }

            $price = (float) $product['price'];
            $grand_total += $price * $qty;
            $items[] = [
                'product_id' => $product_id,
                'quantity' => $qty,
                'price' => $price,
            ];
        }

        if (!$items) {
            throw new Exception("Vui lòng chọn ít nhất một sản phẩm.");
        }

        mysqli_begin_transaction($conn);
        $transaction_started = true;

        $shipping_address = $customer_name . ' - ' . $address;
        $status = 'completed';
        $stmt = mysqli_prepare($conn, "INSERT INTO orders (user_id, total_price, payment_method, order_status, shipping_address, phone) VALUES (NULL, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "dssss", $grand_total, $payment_method, $status, $shipping_address, $phone);
        mysqli_stmt_execute($stmt);
        $order_id = mysqli_insert_id($conn);

        foreach ($items as $item) {
            $stmt = mysqli_prepare($conn, "INSERT INTO order_details (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
            mysqli_stmt_execute($stmt);

            $stmt = mysqli_prepare($conn, "UPDATE products SET quantity = quantity - ? WHERE id = ? AND quantity >= ?");
            mysqli_stmt_bind_param($stmt, "iii", $item['quantity'], $item['product_id'], $item['quantity']);
            mysqli_stmt_execute($stmt);

            if (mysqli_stmt_affected_rows($stmt) !== 1) {
                throw new Exception("Không đủ tồn kho khi tạo hóa đơn.");
            }
        }

        mysqli_commit($conn);
        header("Location: invoice_print.php?type=sale&id=" . $order_id);
        exit;
    } catch (Exception $exception) {
        if ($transaction_started) {
            mysqli_rollback($conn);
        }
        $error = $exception->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bán hàng - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Bán hàng tại quầy</h2>
        <div class="d-flex gap-2">
            <a href="orders.php" class="btn btn-outline-primary">Đơn hàng</a>
            <a href="index.php" class="btn btn-outline-secondary">Quay lại</a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label">Tên khách hàng</label>
                    <input type="text" name="customer_name" class="form-control" value="Khách mua tại quầy" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Số điện thoại</label>
                    <input type="text" name="phone" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Thanh toán</label>
                    <select name="payment_method" class="form-select">
                        <option value="Tiền mặt">Tiền mặt</option>
                        <option value="Chuyển khoản">Chuyển khoản</option>
                        <option value="Thẻ">Thẻ</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Ghi chú/địa chỉ</label>
                    <input type="text" name="address" class="form-control" value="Bán tại quầy">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle" id="itemsTable">
                    <thead class="table-dark">
                    <tr>
                        <th>Sản phẩm</th>
                        <th style="width: 150px;">Tồn kho</th>
                        <th style="width: 140px;">Số lượng</th>
                        <th style="width: 180px;">Đơn giá</th>
                        <th style="width: 180px;">Thành tiền</th>
                        <th style="width: 70px;"></th>
                    </tr>
                    </thead>
                    <tbody></tbody>
                    <tfoot>
                    <tr>
                        <td colspan="4" class="text-end fw-bold">Tổng cộng</td>
                        <td class="fw-bold text-danger" id="grandTotal">0 VND</td>
                        <td></td>
                    </tr>
                    </tfoot>
                </table>
            </div>

            <div class="d-flex justify-content-between">
                <button type="button" class="btn btn-outline-primary" id="addRow">Thêm dòng</button>
                <button type="submit" name="create_sale" class="btn btn-success">Lưu và in hóa đơn</button>
            </div>
        </div>
    </form>
</div>

<template id="rowTemplate">
    <tr>
        <td>
            <select name="product_id[]" class="form-select product-select" required>
                <option value="">Chọn sản phẩm</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= (int) $product['id'] ?>"
                            data-price="<?= (float) $product['price'] ?>"
                            data-stock="<?= (int) $product['quantity'] ?>">
                        <?= e($product['product_name']) ?> - <?= e($product['brand']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td class="stock-cell text-muted">0</td>
        <td><input type="number" name="quantity[]" class="form-control qty-input" min="1" value="1" required></td>
        <td class="price-cell">0 VND</td>
        <td class="line-total fw-semibold">0 VND</td>
        <td><button type="button" class="btn btn-outline-danger btn-sm remove-row">Xóa</button></td>
    </tr>
</template>

<script>
const formatMoney = value => new Intl.NumberFormat('vi-VN').format(value) + ' VND';
const tbody = document.querySelector('#itemsTable tbody');

function recalc() {
    let grandTotal = 0;
    tbody.querySelectorAll('tr').forEach(row => {
        const option = row.querySelector('.product-select').selectedOptions[0];
        const price = Number(option?.dataset.price || 0);
        const stock = Number(option?.dataset.stock || 0);
        const qtyInput = row.querySelector('.qty-input');
        const qty = Number(qtyInput.value || 0);
        const lineTotal = price * qty;

        row.querySelector('.stock-cell').textContent = stock;
        row.querySelector('.price-cell').textContent = formatMoney(price);
        row.querySelector('.line-total').textContent = formatMoney(lineTotal);
        qtyInput.max = stock > 0 ? stock : 1;
        grandTotal += lineTotal;
    });

    document.getElementById('grandTotal').textContent = formatMoney(grandTotal);
}

function addRow() {
    tbody.appendChild(document.getElementById('rowTemplate').content.cloneNode(true));
    recalc();
}

document.getElementById('addRow').addEventListener('click', addRow);
tbody.addEventListener('input', recalc);
tbody.addEventListener('change', recalc);
tbody.addEventListener('click', event => {
    if (event.target.classList.contains('remove-row')) {
        event.target.closest('tr').remove();
        recalc();
    }
});

addRow();
</script>
</body>
</html>
