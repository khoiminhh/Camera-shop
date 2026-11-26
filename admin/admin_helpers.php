<?php
function ensure_admin_invoice_tables($conn)
{
    mysqli_query(
        $conn,
        "CREATE TABLE IF NOT EXISTS suppliers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            supplier_name VARCHAR(150) NOT NULL,
            supplier_phone VARCHAR(30) DEFAULT NULL,
            address TEXT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_supplier_name (supplier_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    mysqli_query(
        $conn,
        "CREATE TABLE IF NOT EXISTS purchase_invoices (
            id INT AUTO_INCREMENT PRIMARY KEY,
            supplier_id INT DEFAULT NULL,
            supplier_name VARCHAR(150) NOT NULL,
            supplier_phone VARCHAR(30) DEFAULT NULL,
            note TEXT DEFAULT NULL,
            total_price DECIMAL(12, 2) NOT NULL DEFAULT 0,
            created_by INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(created_by),
            CONSTRAINT fk_purchase_invoices_admin FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $column_result = mysqli_query($conn, "SHOW COLUMNS FROM purchase_invoices LIKE 'supplier_id'");
    if ($column_result && mysqli_num_rows($column_result) === 0) {
        mysqli_query($conn, "ALTER TABLE purchase_invoices ADD COLUMN supplier_id INT DEFAULT NULL AFTER id");
        mysqli_query($conn, "ALTER TABLE purchase_invoices ADD INDEX(supplier_id)");
    }

    mysqli_query(
        $conn,
        "CREATE TABLE IF NOT EXISTS purchase_invoice_details (
            id INT AUTO_INCREMENT PRIMARY KEY,
            purchase_invoice_id INT NOT NULL,
            product_id INT DEFAULT NULL,
            quantity INT NOT NULL DEFAULT 0,
            price DECIMAL(12, 2) NOT NULL DEFAULT 0,
            CONSTRAINT fk_purchase_details_invoice FOREIGN KEY (purchase_invoice_id) REFERENCES purchase_invoices(id) ON DELETE CASCADE,
            CONSTRAINT fk_purchase_details_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    mysqli_query(
        $conn,
        "INSERT IGNORE INTO suppliers (supplier_name, supplier_phone)
         SELECT DISTINCT supplier_name, supplier_phone
         FROM purchase_invoices
         WHERE supplier_name IS NOT NULL AND supplier_name <> ''"
    );
}

function ensure_admin_content_tables($conn)
{
    mysqli_query(
        $conn,
        "CREATE TABLE IF NOT EXISTS promotions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            promotion_name VARCHAR(180) NOT NULL,
            promotion_type VARCHAR(80) NOT NULL DEFAULT 'Giảm giá',
            discount_value VARCHAR(50) NOT NULL DEFAULT '0%',
            start_date DATE DEFAULT NULL,
            end_date DATE DEFAULT NULL,
            status ENUM('active', 'upcoming', 'expired', 'hidden') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    mysqli_query(
        $conn,
        "CREATE TABLE IF NOT EXISTS posts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(220) NOT NULL,
            category VARCHAR(100) NOT NULL DEFAULT 'Tin tức',
            content TEXT DEFAULT NULL,
            status ENUM('published', 'draft', 'hidden') NOT NULL DEFAULT 'published',
            published_at DATE DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    mysqli_query(
        $conn,
        "CREATE TABLE IF NOT EXISTS product_reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT DEFAULT NULL,
            product_name VARCHAR(220) NOT NULL,
            customer_name VARCHAR(120) NOT NULL,
            rating TINYINT NOT NULL DEFAULT 5,
            content TEXT DEFAULT NULL,
            reply TEXT DEFAULT NULL,
            replied_at TIMESTAMP NULL DEFAULT NULL,
            status ENUM('visible', 'hidden') NOT NULL DEFAULT 'visible',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(product_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    if (function_exists('db_column_exists')) {
        if (!db_column_exists($conn, 'product_reviews', 'content')) {
            mysqli_query($conn, "ALTER TABLE product_reviews ADD COLUMN content TEXT DEFAULT NULL AFTER rating");
        }

        if (!db_column_exists($conn, 'product_reviews', 'reply')) {
            mysqli_query($conn, "ALTER TABLE product_reviews ADD COLUMN reply TEXT DEFAULT NULL AFTER content");
        }

        if (!db_column_exists($conn, 'product_reviews', 'replied_at')) {
            mysqli_query($conn, "ALTER TABLE product_reviews ADD COLUMN replied_at TIMESTAMP NULL DEFAULT NULL AFTER reply");
        }

        if (!db_column_exists($conn, 'product_reviews', 'product_name')) {
            mysqli_query($conn, "ALTER TABLE product_reviews ADD COLUMN product_name VARCHAR(220) DEFAULT '' AFTER product_id");
        }

        if (!db_column_exists($conn, 'product_reviews', 'is_read')) {
            mysqli_query($conn, "ALTER TABLE product_reviews ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0 AFTER status");
        }
    }

    $promotion_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM promotions"))['total'] ?? 0;
    if ((int) $promotion_count === 0) {
        mysqli_query(
            $conn,
            "INSERT INTO promotions (promotion_name, promotion_type, discount_value, start_date, end_date, status) VALUES
            ('Giảm giá mùa hè', 'Giảm giá', '10%', '2026-06-01', '2026-07-31', 'active'),
            ('Flash Sale cuối tuần', 'Giảm giá', '15%', '2026-06-17', '2026-06-19', 'upcoming'),
            ('Miễn phí vận chuyển', 'Vận chuyển', '100%', '2026-06-01', '2026-06-30', 'active')"
        );
    }

    $post_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM posts"))['total'] ?? 0;
    if ((int) $post_count === 0) {
        mysqli_query(
            $conn,
            "INSERT INTO posts (title, category, content, status, published_at) VALUES
            ('Tư vấn chọn camera gia đình phù hợp', 'Tin tức', 'Các tiêu chí quan trọng khi chọn camera cho gia đình.', 'published', '2026-05-20'),
            ('Hướng dẫn lắp đặt camera IP đơn giản', 'Hướng dẫn', 'Các bước lắp đặt và cấu hình camera IP cơ bản.', 'published', '2026-05-18'),
            ('Top 5 camera tiết kiệm 2026', 'Đánh giá', 'Danh sách camera đáng mua trong phân khúc phổ thông.', 'draft', '2026-05-15')"
        );
    }

    $review_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM product_reviews"))['total'] ?? 0;
    if ((int) $review_count === 0) {
        mysqli_query(
            $conn,
            "INSERT INTO product_reviews (product_id, product_name, customer_name, rating, content, status) VALUES
            (NULL, 'Hikvision DS-2CD2043G0-I', 'Nguyễn Văn An', 5, 'Sản phẩm tốt, hình ảnh rõ nét.', 'visible'),
            (NULL, 'Dahua IPC-HFW1431S-S4', 'Trần Thị Bảo', 4, 'Giao nhanh, dễ lắp đặt.', 'visible'),
            (NULL, 'Ezviz C6N 4MP', 'Lê Minh Hoàng', 5, 'Ứng dụng dễ dùng.', 'visible')"
        );
    }
}

function admin_status_label($status)
{
    $labels = [
        'pending' => 'Chờ duyệt',
        'confirmed' => 'Đã duyệt',
        'shipping' => 'Đang giao',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
    ];

    return $labels[$status] ?? $status;
}

function admin_status_class($status)
{
    $classes = [
        'pending' => 'text-bg-warning',
        'confirmed' => 'text-bg-info',
        'shipping' => 'text-bg-primary',
        'completed' => 'text-bg-success',
        'cancelled' => 'text-bg-secondary',
    ];

    return $classes[$status] ?? 'text-bg-light';
}

function admin_content_status_label($status)
{
    $labels = [
        'active' => 'Đang diễn ra',
        'upcoming' => 'Sắp diễn ra',
        'expired' => 'Đã kết thúc',
        'published' => 'Hiển thị',
        'draft' => 'Bản nháp',
        'visible' => 'Hiển thị',
        'hidden' => 'Ẩn',
    ];

    return $labels[$status] ?? $status;
}

function admin_content_status_tone($status)
{
    if (in_array($status, ['active', 'published', 'visible'], true)) {
        return 'success';
    }

    if (in_array($status, ['upcoming', 'draft'], true)) {
        return 'warning';
    }

    return 'danger';
}
?>
