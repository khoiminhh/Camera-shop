CREATE DATABASE IF NOT EXISTS camera_shop
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE camera_shop;

SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW IF EXISTS reviews;
DROP TABLE IF EXISTS chat_messages;
DROP TABLE IF EXISTS product_reviews;
DROP TABLE IF EXISTS wishlists;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS purchase_invoice_details;
DROP TABLE IF EXISTS purchase_invoices;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS order_details;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS promotions;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    role ENUM('admin', 'customer') DEFAULT 'customer',
    status ENUM('active', 'locked') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_users_role (role),
    INDEX idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_category_name (category_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE promotions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    promotion_name VARCHAR(180) NOT NULL,
    promotion_type VARCHAR(80) NOT NULL DEFAULT 'Giam gia',
    discount_value VARCHAR(50) NOT NULL DEFAULT '0%',
    start_date DATE DEFAULT NULL,
    end_date DATE DEFAULT NULL,
    status ENUM('active', 'upcoming', 'expired', 'hidden') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_promotions_status (status),
    INDEX idx_promotions_dates (start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(220) NOT NULL,
    category VARCHAR(100) NOT NULL DEFAULT 'Tin tuc',
    content TEXT DEFAULT NULL,
    status ENUM('published', 'draft', 'hidden') NOT NULL DEFAULT 'published',
    published_at DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_posts_status (status),
    INDEX idx_posts_published_at (published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT DEFAULT NULL,
    product_name VARCHAR(255) NOT NULL,
    brand VARCHAR(100) DEFAULT NULL,
    price DECIMAL(12, 2) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    image VARCHAR(255) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    resolution VARCHAR(50) DEFAULT NULL,
    warranty VARCHAR(50) DEFAULT NULL,
    status ENUM('instock', 'outstock') DEFAULT 'instock',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_products_category (category_id),
    INDEX idx_products_brand (brand),
    INDEX idx_products_status (status),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    image VARCHAR(255) NOT NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_product_images_product (product_id),
    CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    total_price DECIMAL(12, 2) NOT NULL DEFAULT 0,
    promotion_name VARCHAR(180) DEFAULT NULL,
    discount_amount DECIMAL(12, 2) NOT NULL DEFAULT 0,
    payment_method VARCHAR(50) DEFAULT NULL,
    order_status ENUM('pending', 'confirmed', 'shipping', 'completed', 'cancelled') DEFAULT 'pending',
    shipping_address TEXT DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_orders_user (user_id),
    INDEX idx_orders_status (order_status),
    INDEX idx_orders_created_at (created_at),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT DEFAULT NULL,
    product_id INT DEFAULT NULL,
    quantity INT NOT NULL DEFAULT 0,
    price DECIMAL(12, 2) NOT NULL DEFAULT 0,
    INDEX idx_order_details_order (order_id),
    INDEX idx_order_details_product (product_id),
    CONSTRAINT fk_order_details_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_details_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT DEFAULT NULL,
    payment_code VARCHAR(100) DEFAULT NULL,
    payment_status ENUM('unpaid', 'paid', 'failed') DEFAULT 'unpaid',
    payment_date TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_payments_order (order_id),
    INDEX idx_payments_code (payment_code),
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_name VARCHAR(150) NOT NULL,
    supplier_phone VARCHAR(30) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_supplier_name (supplier_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT DEFAULT NULL,
    supplier_name VARCHAR(150) NOT NULL,
    supplier_phone VARCHAR(30) DEFAULT NULL,
    note TEXT DEFAULT NULL,
    total_price DECIMAL(12, 2) NOT NULL DEFAULT 0,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_purchase_invoices_supplier (supplier_id),
    INDEX idx_purchase_invoices_created_by (created_by),
    INDEX idx_purchase_invoices_created_at (created_at),
    CONSTRAINT fk_purchase_invoices_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
    CONSTRAINT fk_purchase_invoices_admin FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_invoice_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    purchase_invoice_id INT NOT NULL,
    product_id INT DEFAULT NULL,
    quantity INT NOT NULL DEFAULT 0,
    price DECIMAL(12, 2) NOT NULL DEFAULT 0,
    INDEX idx_purchase_details_invoice (purchase_invoice_id),
    INDEX idx_purchase_details_product (product_id),
    CONSTRAINT fk_purchase_details_invoice FOREIGN KEY (purchase_invoice_id) REFERENCES purchase_invoices(id) ON DELETE CASCADE,
    CONSTRAINT fk_purchase_details_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE wishlists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist (user_id, product_id),
    INDEX idx_wishlists_user (user_id),
    INDEX idx_wishlists_product (product_id),
    CONSTRAINT fk_wishlist_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_wishlist_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE chat_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    sender_name VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    is_admin TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_chat_messages_user (user_id),
    INDEX idx_chat_messages_created_at (created_at),
    CONSTRAINT fk_chat_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT DEFAULT NULL,
    product_name VARCHAR(220) DEFAULT '',
    customer_name VARCHAR(120) NOT NULL,
    rating TINYINT NOT NULL DEFAULT 5,
    content TEXT DEFAULT NULL,
    reply TEXT DEFAULT NULL,
    replied_at TIMESTAMP NULL DEFAULT NULL,
    status ENUM('visible', 'hidden') NOT NULL DEFAULT 'visible',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_product_reviews_product (product_id),
    INDEX idx_product_reviews_status (status),
    INDEX idx_product_reviews_is_read (is_read),
    CONSTRAINT fk_product_reviews_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE OR REPLACE VIEW reviews AS
SELECT *
FROM product_reviews;

INSERT INTO users (fullname, email, password, phone, address, role, status) VALUES
('Administrator', 'admin@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0900000000', 'Camera Shop', 'admin', 'active'),
('Nguyen Van An', 'an@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0912345678', 'Quan 1, TP. HCM', 'customer', 'active'),
('Tran Thi Bao', 'bao@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0987654321', 'Quan 3, TP. HCM', 'customer', 'active');

INSERT INTO categories (category_name, description) VALUES
('Camera IP', 'Camera ket noi mang cho gia dinh va cua hang'),
('Camera Wifi', 'Camera wifi de lap dat, dieu khien bang dien thoai'),
('Camera ngoai troi', 'Camera chong nuoc, ho tro quan sat ban dem'),
('Dau ghi', 'Thiet bi luu tru va quan ly camera'),
('Phu kien', 'Nguon, the nho, day cap va phu kien lap dat');

INSERT INTO promotions (promotion_name, promotion_type, discount_value, start_date, end_date, status) VALUES
('Giam gia mua he', 'Giam gia', '10%', '2026-06-01', '2026-07-31', 'active'),
('Flash Sale cuoi tuan', 'Giam gia', '15%', '2026-06-26', '2026-06-28', 'upcoming'),
('Mien phi van chuyen', 'Van chuyen', '100%', '2026-06-01', '2026-06-30', 'active');

INSERT INTO posts (title, category, content, status, published_at) VALUES
('Tu van chon camera gia dinh phu hop', 'Tin tuc', 'Cac tieu chi quan trong khi chon camera cho gia dinh: do phan giai, goc quay, luu tru va dam thoai hai chieu.', 'published', '2026-05-20'),
('Huong dan lap dat camera IP don gian', 'Huong dan', 'Cac buoc lap dat va cau hinh camera IP co ban cho cua hang nho hoac ho gia dinh.', 'published', '2026-05-18'),
('Top camera tiet kiem nam 2026', 'Danh gia', 'Goi y cac mau camera dang mua trong phan khuc pho thong.', 'draft', '2026-05-15');

INSERT INTO products (category_id, product_name, brand, price, quantity, image, description, resolution, warranty, status) VALUES
(1, 'Camera Hikvision 2MP', 'Hikvision', 1590000, 10, 'cam1.jpg', 'Camera IP hinh anh ro net, phu hop lap trong nha.', '2MP', '24 thang', 'instock'),
(3, 'Camera Dahua Full HD', 'Dahua', 2190000, 5, 'cam2.jpg', 'Camera ngoai troi chong nuoc, ho tro quan sat ban dem.', 'Full HD', '24 thang', 'instock'),
(2, 'Camera IMOU Wifi', 'IMOU', 990000, 20, 'cam3.jpg', 'Camera wifi nho gon, dam thoai hai chieu.', '2MP', '12 thang', 'instock'),
(2, 'Camera Ezviz C6N 4MP', 'Ezviz', 1290000, 12, 'camera_6a0c01bb819f27.60729155.webp', 'Camera xoay 360 do, theo doi chuyen dong va dam thoai hai chieu.', '4MP', '12 thang', 'instock'),
(4, 'Dau ghi Hikvision 4 kenh', 'Hikvision', 1850000, 8, 'camera_6a0c00f676ef21.08784352.webp', 'Dau ghi 4 kenh ho tro luu tru va xem tu xa.', '4 kenh', '24 thang', 'instock'),
(5, 'The nho camera 128GB', 'Sandisk', 350000, 30, 'camera_6a0bfe2ee911e3.43890807.webp', 'The nho dung luong cao cho camera wifi.', '128GB', '6 thang', 'instock');

INSERT INTO product_images (product_id, image, is_primary)
SELECT id, image, 1
FROM products
WHERE image IS NOT NULL AND image <> '';

INSERT INTO suppliers (supplier_name, supplier_phone, address) VALUES
('Cong ty Hikvision Viet Nam', '02811112222', 'TP. HCM'),
('Dahua Technology Viet Nam', '02833334444', 'TP. HCM'),
('Nha phan phoi camera tong hop', '0908888999', 'Ha Noi');

INSERT INTO orders (user_id, total_price, payment_method, order_status, shipping_address, phone, created_at) VALUES
(2, 1590000, 'COD', 'completed', 'Nguyen Van An - Quan 1, TP. HCM', '0912345678', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 3180000, 'VNPAY', 'confirmed', 'Tran Thi Bao - Quan 3, TP. HCM', '0987654321', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO order_details (order_id, product_id, quantity, price) VALUES
(1, 1, 1, 1590000),
(2, 2, 1, 2190000),
(2, 3, 1, 990000);

INSERT INTO payments (order_id, payment_code, payment_status, payment_date) VALUES
(1, 'COD-1', 'unpaid', NULL),
(2, 'VNPAY-DEMO-2', 'paid', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO purchase_invoices (supplier_id, supplier_name, supplier_phone, note, total_price, created_by, created_at) VALUES
(1, 'Cong ty Hikvision Viet Nam', '02811112222', 'Nhap hang dau ky', 7950000, 1, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(2, 'Dahua Technology Viet Nam', '02833334444', 'Nhap camera ngoai troi', 6570000, 1, DATE_SUB(NOW(), INTERVAL 5 DAY));

INSERT INTO purchase_invoice_details (purchase_invoice_id, product_id, quantity, price) VALUES
(1, 1, 5, 1200000),
(1, 5, 2, 975000),
(2, 2, 3, 2190000);

INSERT INTO wishlists (user_id, product_id) VALUES
(2, 1),
(2, 4),
(3, 2);

INSERT INTO chat_messages (user_id, sender_name, message, is_admin) VALUES
(2, 'Nguyen Van An', 'Shop con Camera Hikvision 2MP khong?', 0),
(1, 'Administrator', 'Da, san pham van con hang a.', 1);

INSERT INTO product_reviews (product_id, product_name, customer_name, rating, content, reply, replied_at, status, is_read) VALUES
(1, 'Camera Hikvision 2MP', 'Nguyen Van An', 5, 'San pham tot, hinh anh ro net.', 'Cam on anh da ung ho shop.', NOW(), 'visible', 1),
(2, 'Camera Dahua Full HD', 'Tran Thi Bao', 4, 'Giao nhanh, de lap dat.', NULL, NULL, 'visible', 0),
(4, 'Camera Ezviz C6N 4MP', 'Le Minh Hoang', 5, 'Ung dung de dung, xoay goc muot.', NULL, NULL, 'visible', 0);
