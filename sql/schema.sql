-- ============================================================
-- Mini E-Commerce Web Application
-- Database: shop
-- Run this whole file in phpMyAdmin / MySQL CLI to set everything up.
-- ============================================================

CREATE DATABASE IF NOT EXISTS shop;
USE shop;

-- 1. Users Table - to store account information
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS user_tokens;
DROP TABLE IF EXISTS confirm_codes;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    user_id VARCHAR(50) NOT NULL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    confirm_status TINYINT(1) DEFAULT 0
);

-- 2. Confirmation Codes Table (Two-Factor/Email Verification simulation)
CREATE TABLE confirm_codes (
    user_id VARCHAR(50) NOT NULL PRIMARY KEY,
    confirmation_code VARCHAR(10) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE
);

-- 3. Remember Me Tokens Table (Persistent Login)
CREATE TABLE user_tokens (
    token_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) NOT NULL,
    token VARCHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- 4. Products Table - to store product catalog
CREATE TABLE products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    category VARCHAR(50) NOT NULL,
    stock INT NOT NULL,
    image VARCHAR(255) NOT NULL
);

-- 5. Orders Table - stores user's order history
CREATE TABLE orders (
    order_id VARCHAR(50) PRIMARY KEY,
    user_id VARCHAR(50) NOT NULL,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    shipped_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estimated_delivery TIMESTAMP DEFAULT NULL,
    shipping_method VARCHAR(50) NOT NULL DEFAULT 'Standard',
    shipping_address VARCHAR(400) NOT NULL,
    tracking_number VARCHAR(50) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE
);

-- 6. Order Items Table - stores each order's individual items.
CREATE TABLE order_items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(50) NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON DELETE CASCADE
);

-- ============================================================
-- Seed data: 16 products, 4 per category (Top, Bottom, Shoe, Accessories)
-- Images point to assets/images/ -- swap filenames for your own photos.
-- ============================================================

INSERT INTO products (name, price, category, stock, image) VALUES
-- Top (4)
('Classic White Tee',          15.99, 'Top',        40, 'assets/images/top1.jpg'),
('Denim Jacket',               59.99, 'Top',        15, 'assets/images/top2.jpg'),
('Striped Long Sleeve',        24.50, 'Top',        25, 'assets/images/top3.jpg'),
('Hooded Sweatshirt',          34.00, 'Top',         0, 'assets/images/top4.jpg'),

-- Bottom (4)
('Slim Fit Jeans',             45.00, 'Bottom',     30, 'assets/images/bottom1.jpg'),
('Cargo Shorts',               29.99, 'Bottom',     20, 'assets/images/bottom2.jpg'),
('Chino Trousers',             39.50, 'Bottom',     18, 'assets/images/bottom3.jpg'),
('Jogger Sweatpants',          27.99, 'Bottom',      0, 'assets/images/bottom4.jpg'),

-- Shoe (4)
('Running Sneakers',           64.99, 'Shoe',       22, 'assets/images/shoe1.jpg'),
('Leather Boots',              89.99, 'Shoe',       10, 'assets/images/shoe2.jpg'),
('Canvas Slip-Ons',            34.99, 'Shoe',       16, 'assets/images/shoe3.jpg'),
('Sport Sandals',              19.99, 'Shoe',        0, 'assets/images/shoe4.jpg'),

-- Accessories (4)
('Leather Belt',               18.00, 'Accessories', 35, 'assets/images/acc1.jpg'),
('Knit Beanie',                12.50, 'Accessories', 28, 'assets/images/acc2.jpg'),
('Aviator Sunglasses',         22.99, 'Accessories', 14, 'assets/images/acc3.jpg'),
('Canvas Tote Bag',            16.75, 'Accessories',  0, 'assets/images/acc4.jpg');
