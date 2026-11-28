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

$suppliers = [];
$supplier_result = mysqli_query($conn, "SELECT id, supplier_name, supplier_phone FROM suppliers ORDER BY supplier_name ASC");
while ($supplier = mysqli_fetch_assoc($supplier_result)) {
    $suppliers[] = $supplier;
}

if (isset($_POST['create_purchase'])) {
    $transaction_started = false;

    try {
        $supplier_choice = $_POST['supplier_id'] ?? '';
        $supplier = null;
        $supplier_name = '';
        $supplier_phone = '';
        $note = trim($_POST['note'] ?? '');
        $product_ids = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        $prices = $_POST['price'] ?? [];
        $items = [];
        $grand_total = 0;

        if ($supplier_choice === 'new') {
            $supplier_name = trim($_POST['new_supplier_name'] ?? '');
            $supplier_phone = trim($_POST['new_supplier_phone'] ?? '');

            if ($supplier_name === '') {
                throw new Exception("Vui lòng nhập tên nhà cung cấp mới.");
            }

            $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO suppliers (supplier_name, supplier_phone) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "ss", $supplier_name, $supplier_phone);
            mysqli_stmt_execute($stmt);

            $stmt = mysqli_prepare($conn, "SELECT id, supplier_name, supplier_phone FROM suppliers WHERE supplier_name = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "s", $supplier_name);
            mysqli_stmt_execute($stmt);
            $supplier = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        } else {
            $supplier_id = (int) $supplier_choice;
            if ($supplier_id <= 0) {
                throw new Exception("Vui lòng chọn nhà cung cấp.");
            }

            $stmt = mysqli_prepare($conn, "SELECT id, supplier_name, supplier_phone FROM suppliers WHERE id = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "i", $supplier_id);
            mysqli_stmt_execute($stmt);
            $supplier = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        }

        if (!$supplier) {
            throw new Exception("Nhà cung cấp không hợp lệ.");
        }

        $supplier_id = (int) $supplier['id'];
        $supplier_name = $supplier['supplier_name'];
        $supplier_phone = $supplier['supplier_phone'] ?? '';

        foreach ($product_ids as $index => $product_id) {
            $product_id = (int) $product_id;
            $qty = max(0, (int) ($quantities[$index] ?? 0));
            $price = max(0, (float) ($prices[$index] ?? 0));

            if ($product_id <= 0 || $qty <= 0) {
                continue;
            }

            $stmt = mysqli_prepare($conn, "SELECT id FROM products WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $product_id);
            mysqli_stmt_execute($stmt);
            $product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if (!$product) {
                throw new Exception("Sản phẩm không hợp lệ.");
            }

            $grand_total += $price * $qty;
            $items[] = [
                'product_id' => $product_id,
                'quantity' => $qty,
                'price' => $price,
            ];
        }

        if (!$items) {
            throw new Exception("Vui lòng chọn ít nhất một sản phẩm nhập.");
        }

        mysqli_begin_transaction($conn);
        $transaction_started = true;

        $created_by = (int) $_SESSION['user_id'];
        $stmt = mysqli_prepare($conn, "INSERT INTO purchase_invoices (supplier_id, supplier_name, supplier_phone, note, total_price, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "isssdi", $supplier_id, $supplier_name, $supplier_phone, $note, $grand_total, $created_by);
        mysqli_stmt_execute($stmt);
        $invoice_id = mysqli_insert_id($conn);

        foreach ($items as $item) {
            $stmt = mysqli_prepare($conn, "INSERT INTO purchase_invoice_details (purchase_invoice_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iiid", $invoice_id, $item['product_id'], $item['quantity'], $item['price']);
            mysqli_stmt_execute($stmt);

            $stmt = mysqli_prepare($conn, "UPDATE products SET quantity = quantity + ?, status = 'instock' WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $item['quantity'], $item['product_id']);
            mysqli_stmt_execute($stmt);
        }

        mysqli_commit($conn);
        header("Location: invoice_print.php?type=purchase&id=" . $invoice_id);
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
    <title>Nhập hàng - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/shop-modern.css?v=enterprise-2026-4" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Nhập hàng</h2>
        <div class="d-flex gap-2">
            <a href="products.php" class="btn btn-outline-primary">Sản phẩm</a>
            <a href="index.php" class="btn btn-outline-secondary">Quay lại</a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">Nhà cung cấp</label>
                    <select name="supplier_id" id="supplierSelect" class="form-select" required>
                        <option value="">Chọn nhà cung cấp</option>
                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?= (int) $supplier['id'] ?>" data-phone="<?= e($supplier['supplier_phone'] ?? '') ?>">
                                <?= e($supplier['supplier_name']) ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="new">+ Thêm nhà cung cấp mới</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Số điện thoại</label>
                    <input type="text" id="supplierPhone" class="form-control" readonly>
                </div>
                <div class="col-md-6 d-none" id="newSupplierNameWrap">
                    <label class="form-label">Tên nhà cung cấp mới</label>
                    <input type="text" name="new_supplier_name" id="newSupplierName" class="form-control">
                </div>
                <div class="col-md-6 d-none" id="newSupplierPhoneWrap">
                    <label class="form-label">Số điện thoại nhà cung cấp mới</label>
                    <input type="text" name="new_supplier_phone" id="newSupplierPhone" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label">Ghi chú</label>
                    <input type="text" name="note" class="form-control">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle" id="itemsTable">
                    <thead class="table-dark">
                    <tr>
                        <th>Sản phẩm</th>
                        <th style="width: 130px;">Tồn hiện tại</th>
                        <th style="width: 140px;">Số lượng</th>
                        <th style="width: 180px;">Giá nhập</th>
                        <th style="width: 180px;">Thành tiền</th>
                        <th style="width: 70px;"></th>
                    </tr>
                    </thead>
                    <tbody></tbody>
                    <tfoot>
                    <tr>
                        <td colspan="4" class="text-end fw-bold">Tổng nhập</td>
                        <td class="fw-bold text-danger" id="grandTotal">0 VND</td>
                        <td></td>
                    </tr>
                    </tfoot>
                </table>
            </div>

            <div class="d-flex justify-content-between">
                <button type="button" class="btn btn-outline-primary" id="addRow">Thêm dòng</button>
                <button type="submit" name="create_purchase" class="btn btn-success">Lưu và in hóa đơn nhập</button>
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
        <td><input type="number" name="price[]" class="form-control price-input" min="0" step="1000" value="0" required></td>
        <td class="line-total fw-semibold">0 VND</td>
        <td><button type="button" class="btn btn-outline-danger btn-sm remove-row">Xóa</button></td>
    </tr>
</template>

<script>
const formatMoney = value => new Intl.NumberFormat('vi-VN').format(value) + ' VND';
const tbody = document.querySelector('#itemsTable tbody');
const supplierSelect = document.getElementById('supplierSelect');
const supplierPhone = document.getElementById('supplierPhone');
const newSupplierNameWrap = document.getElementById('newSupplierNameWrap');
const newSupplierPhoneWrap = document.getElementById('newSupplierPhoneWrap');
const newSupplierName = document.getElementById('newSupplierName');
const newSupplierPhone = document.getElementById('newSupplierPhone');

function syncSupplierFields() {
    const selected = supplierSelect.selectedOptions[0];
    const isNew = supplierSelect.value === 'new';

    supplierPhone.value = isNew ? newSupplierPhone.value : (selected?.dataset.phone || '');
    supplierPhone.readOnly = true;
    newSupplierNameWrap.classList.toggle('d-none', !isNew);
    newSupplierPhoneWrap.classList.toggle('d-none', !isNew);
    newSupplierName.required = isNew;
}

function recalc() {
    let grandTotal = 0;
    tbody.querySelectorAll('tr').forEach(row => {
        const option = row.querySelector('.product-select').selectedOptions[0];
        const stock = Number(option?.dataset.stock || 0);
        const priceInput = row.querySelector('.price-input');
        const qty = Number(row.querySelector('.qty-input').value || 0);
        const price = Number(priceInput.value || 0);
        const lineTotal = price * qty;

        row.querySelector('.stock-cell').textContent = stock;
        row.querySelector('.line-total').textContent = formatMoney(lineTotal);
        grandTotal += lineTotal;
    });

    document.getElementById('grandTotal').textContent = formatMoney(grandTotal);
}

function addRow() {
    tbody.appendChild(document.getElementById('rowTemplate').content.cloneNode(true));
    recalc();
}

supplierSelect.addEventListener('change', syncSupplierFields);
newSupplierPhone.addEventListener('input', syncSupplierFields);
document.getElementById('addRow').addEventListener('click', addRow);
tbody.addEventListener('input', recalc);
tbody.addEventListener('change', event => {
    if (event.target.classList.contains('product-select')) {
        const option = event.target.selectedOptions[0];
        const row = event.target.closest('tr');
        row.querySelector('.price-input').value = option?.dataset.price || 0;
    }
    recalc();
});
tbody.addEventListener('click', event => {
    if (event.target.classList.contains('remove-row')) {
        event.target.closest('tr').remove();
        recalc();
    }
});

syncSupplierFields();
addRow();
</script>
</body>
</html>
