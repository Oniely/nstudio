-- NStudio schema, reconstructed from the PHP code (MySQL 8 / TiDB compatible).
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS site_user (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fname VARCHAR(100) NOT NULL,
    lname VARCHAR(100) NOT NULL,
    contact_number VARCHAR(20) NOT NULL,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    image_path VARCHAR(255) NULL DEFAULT NULL,
    token INT UNSIGNED NULL DEFAULT NULL,
    status TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_site_user_username (username),
    UNIQUE KEY uq_site_user_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_type (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type_value VARCHAR(50) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS colour (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    colour_value VARCHAR(50) NOT NULL,
    hex_code CHAR(7) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS size (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    size_value VARCHAR(10) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_tbl (
    product_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_name VARCHAR(150) NOT NULL,
    product_description TEXT NOT NULL,
    product_price INT UNSIGNED NOT NULL,
    product_category ENUM('MEN', 'WOMEN') NOT NULL,
    product_type_id INT UNSIGNED NOT NULL,
    product_new TINYINT(1) NOT NULL DEFAULT 0,
    keywords VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (product_id),
    KEY idx_product_category (product_category),
    CONSTRAINT fk_product_type FOREIGN KEY (product_type_id) REFERENCES product_type (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_item (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id INT UNSIGNED NOT NULL,
    colour_id INT UNSIGNED NOT NULL,
    size_id INT UNSIGNED NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    product_image1 VARCHAR(255) NULL DEFAULT NULL,
    product_image2 VARCHAR(255) NULL DEFAULT NULL,
    product_image3 VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_product_item_variant (product_id, colour_id, size_id),
    CONSTRAINT fk_item_product FOREIGN KEY (product_id) REFERENCES product_tbl (product_id) ON DELETE CASCADE,
    CONSTRAINT fk_item_colour FOREIGN KEY (colour_id) REFERENCES colour (id),
    CONSTRAINT fk_item_size FOREIGN KEY (size_id) REFERENCES size (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cart_tbl (
    user_id INT UNSIGNED NOT NULL,
    product_item_id INT UNSIGNED NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    PRIMARY KEY (user_id, product_item_id),
    CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES site_user (id) ON DELETE CASCADE,
    CONSTRAINT fk_cart_item FOREIGN KEY (product_item_id) REFERENCES product_item (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS address_tbl (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fname VARCHAR(100) NOT NULL,
    lname VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    street_name VARCHAR(255) NOT NULL,
    postal_code VARCHAR(10) NOT NULL,
    city VARCHAR(100) NOT NULL,
    province VARCHAR(100) NOT NULL,
    country VARCHAR(100) NOT NULL DEFAULT 'Philippines',
    contact_number VARCHAR(20) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_address (
    user_id INT UNSIGNED NOT NULL,
    address_id INT UNSIGNED NOT NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id, address_id),
    CONSTRAINT fk_user_address_user FOREIGN KEY (user_id) REFERENCES site_user (id) ON DELETE CASCADE,
    CONSTRAINT fk_user_address_address FOREIGN KEY (address_id) REFERENCES address_tbl (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- order_status: TO PAY, TO SHIP, SHIPPED, TO RECEIVE, DELIVERED, COMPLETED, CANCELLED
CREATE TABLE IF NOT EXISTS shop_order_tbl (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ship_date DATETIME NULL DEFAULT NULL,
    receive_date DATETIME NULL DEFAULT NULL,
    payment_method VARCHAR(30) NOT NULL,
    address_id INT UNSIGNED NOT NULL,
    order_total INT UNSIGNED NOT NULL,
    order_status VARCHAR(20) NOT NULL DEFAULT 'TO PAY',
    PRIMARY KEY (id),
    KEY idx_order_user_status (user_id, order_status),
    CONSTRAINT fk_order_user FOREIGN KEY (user_id) REFERENCES site_user (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_address FOREIGN KEY (address_id) REFERENCES address_tbl (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_line_tbl (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_item_id INT UNSIGNED NOT NULL,
    order_id INT UNSIGNED NOT NULL,
    quantity INT NOT NULL,
    price INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_line_order (order_id),
    CONSTRAINT fk_line_order FOREIGN KEY (order_id) REFERENCES shop_order_tbl (id) ON DELETE CASCADE,
    CONSTRAINT fk_line_item FOREIGN KEY (product_item_id) REFERENCES product_item (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    identifier VARCHAR(255) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_login_attempts_lookup (identifier, ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
