-- CampusEat MySQL Database Schema
-- Run this file to initialize the database

CREATE DATABASE IF NOT EXISTS campuseat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campuseat;

-- Users table (admin, staff, student)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    admission_number VARCHAR(50) UNIQUE DEFAULT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(15) DEFAULT '',
    password VARCHAR(255) NOT NULL,
    role ENUM('ADMIN','STAFF','STUDENT') NOT NULL DEFAULT 'STUDENT',
    is_blocked TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Categories
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Items
CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    category_id INT NOT NULL,
    description TEXT DEFAULT '',
    price DECIMAL(8,2) NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- Menu (daily)
CREATE TABLE IF NOT EXISTS menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    date_added DATE NOT NULL DEFAULT (CURRENT_DATE),
    time_added TIME NOT NULL DEFAULT (CURRENT_TIME),
    status ENUM('AVAILABLE','UNAVAILABLE') NOT NULL DEFAULT 'AVAILABLE',
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
);

-- Cart
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Cart Items
CREATE TABLE IF NOT EXISTS cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cart_id INT NOT NULL,
    order_id INT DEFAULT NULL,
    item_id INT NOT NULL,
    price DECIMAL(8,2) NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (cart_id) REFERENCES cart(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
);

-- Orders
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    accepted_by INT DEFAULT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('PENDING','CONFIRMED','PREPARING','READY','COMPLETED','CANCELLED','REJECTED','DELIVERED') NOT NULL DEFAULT 'PENDING',
    date DATE NOT NULL DEFAULT (CURRENT_DATE),
    ordered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    delivered_at DATETIME DEFAULT NULL,
    rejected_reason TEXT DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (accepted_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Add FK for cart_items -> orders (separate to avoid circular ref)
ALTER TABLE cart_items ADD CONSTRAINT fk_cartitems_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL;

-- Wallet transactions
CREATE TABLE IF NOT EXISTS wallet (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    balance DECIMAL(10,2) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    transaction_type ENUM('CREDIT','DEBIT','RETURN') NOT NULL,
    order_id INT DEFAULT NULL,
    date DATE NOT NULL DEFAULT (CURRENT_DATE),
    time TIME NOT NULL DEFAULT (CURRENT_TIME),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
);

-- Default admin account (password: admin123)
INSERT IGNORE INTO users (name, email, password, role) VALUES ('Admin', 'admin@campuseat.com', 'admin123', 'ADMIN');
