-- Campus Delivery Management System - Complete Database Schema
-- Author: GitHub Copilot
-- Description: SQL schema for campus delivery system with all tables, relationships, and sample data

-- Create database
DROP DATABASE IF EXISTS campus_delivery;
CREATE DATABASE campus_delivery CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campus_delivery;

-- Table 1: Users (for all roles: admin, vendor, customer, delivery)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'vendor', 'customer', 'delivery') NOT NULL DEFAULT 'customer',
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB;

-- Table 2: Vendors (additional vendor details)
CREATE TABLE vendors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    shop_name VARCHAR(150) NOT NULL,
    shop_description TEXT,
    shop_image VARCHAR(255),
    location VARCHAR(200),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB;

-- Table 3: Products
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    image VARCHAR(255),
    category VARCHAR(50),
    stock_quantity INT DEFAULT 0,
    is_available TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE,
    INDEX idx_vendor_id (vendor_id),
    INDEX idx_available (is_available),
    INDEX idx_category (category)
) ENGINE=InnoDB;

-- Table 4: Orders
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    vendor_id INT NOT NULL,
    delivery_person_id INT,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    total_amount DECIMAL(10, 2) NOT NULL,
    delivery_address TEXT NOT NULL,
    delivery_phone VARCHAR(20) NOT NULL,
    status ENUM('pending', 'confirmed', 'preparing', 'ready', 'picked_up', 'delivered', 'cancelled') DEFAULT 'pending',
    payment_method ENUM('cash_on_delivery', 'online') DEFAULT 'cash_on_delivery',
    payment_status ENUM('pending', 'paid', 'refunded') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE,
    FOREIGN KEY (delivery_person_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_customer_id (customer_id),
    INDEX idx_vendor_id (vendor_id),
    INDEX idx_delivery_person_id (delivery_person_id),
    INDEX idx_status (status),
    INDEX idx_order_number (order_number)
) ENGINE=InnoDB;

-- Table 5: Order Items
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_order_id (order_id),
    INDEX idx_product_id (product_id)
) ENGINE=InnoDB;

-- Table 6: Delivery (tracking delivery assignments and status)
CREATE TABLE delivery (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    delivery_person_id INT NOT NULL,
    pickup_time DATETIME,
    delivery_time DATETIME,
    status ENUM('assigned', 'picked_up', 'in_transit', 'delivered', 'failed') DEFAULT 'assigned',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (delivery_person_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_order_id (order_id),
    INDEX idx_delivery_person_id (delivery_person_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- ========================================
-- SAMPLE DATA INSERTION
-- ========================================

-- Insert sample users (password is 'password123' hashed using PHP password_hash())
-- Hash: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
INSERT INTO users (name, email, password, role, phone, address) VALUES
('Admin User', 'admin@campus.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '555-0001', 'Admin Building, Campus'),
('Pizza Paradise', 'vendor1@campus.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendor', '555-0002', 'Food Court A, Campus'),
('Burger House', 'vendor2@campus.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendor', '555-0003', 'Food Court B, Campus'),
('Coffee Corner', 'vendor3@campus.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'vendor', '555-0004', 'Library Building, Campus'),
('John Doe', 'customer1@campus.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', '555-0005', 'Dorm A, Room 101'),
('Jane Smith', 'customer2@campus.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', '555-0006', 'Dorm B, Room 205'),
('Mike Wilson', 'delivery1@campus.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'delivery', '555-0007', 'Campus Delivery Center'),
('Sarah Johnson', 'delivery2@campus.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'delivery', '555-0008', 'Campus Delivery Center');

-- Insert vendors
INSERT INTO vendors (user_id, shop_name, shop_description, shop_image, location, is_active) VALUES
(2, 'Pizza Paradise', 'Best pizzas on campus! Hot, fresh, and delicious.', 'pizza_shop.jpg', 'Food Court A', 1),
(3, 'Burger House', 'Juicy burgers and crispy fries delivered fast!', 'burger_shop.jpg', 'Food Court B', 1),
(4, 'Coffee Corner', 'Premium coffee and fresh pastries to fuel your studies.', 'coffee_shop.jpg', 'Library Building', 1);

-- Insert products
INSERT INTO products (vendor_id, name, description, price, image, category, stock_quantity, is_available) VALUES
-- Pizza Paradise products
(1, 'Margherita Pizza', 'Classic tomato sauce, mozzarella, and fresh basil', 12.99, 'margherita.jpg', 'Pizza', 50, 1),
(1, 'Pepperoni Pizza', 'Loaded with pepperoni and extra cheese', 14.99, 'pepperoni.jpg', 'Pizza', 40, 1),
(1, 'Veggie Supreme Pizza', 'Fresh vegetables with mozzarella', 13.99, 'veggie.jpg', 'Pizza', 30, 1),
(1, 'Garlic Bread', 'Crispy garlic bread with herb butter', 5.99, 'garlic_bread.jpg', 'Sides', 60, 1),
-- Burger House products
(2, 'Classic Burger', 'Beef patty with lettuce, tomato, and special sauce', 9.99, 'classic_burger.jpg', 'Burgers', 45, 1),
(2, 'Cheese Burger', 'Double cheese with beef patty', 11.99, 'cheese_burger.jpg', 'Burgers', 35, 1),
(2, 'Chicken Burger', 'Grilled chicken with mayo and lettuce', 10.99, 'chicken_burger.jpg', 'Burgers', 40, 1),
(2, 'French Fries', 'Crispy golden fries', 4.99, 'fries.jpg', 'Sides', 70, 1),
-- Coffee Corner products
(3, 'Espresso', 'Strong Italian espresso', 3.99, 'espresso.jpg', 'Coffee', 100, 1),
(3, 'Cappuccino', 'Espresso with steamed milk foam', 5.99, 'cappuccino.jpg', 'Coffee', 80, 1),
(3, 'Latte', 'Smooth espresso with steamed milk', 5.49, 'latte.jpg', 'Coffee', 90, 1),
(3, 'Croissant', 'Fresh buttery croissant', 3.99, 'croissant.jpg', 'Pastries', 50, 1),
(3, 'Chocolate Muffin', 'Rich chocolate chip muffin', 4.49, 'muffin.jpg', 'Pastries', 40, 1);

-- Insert sample orders
INSERT INTO orders (customer_id, vendor_id, delivery_person_id, order_number, total_amount, delivery_address, delivery_phone, status, payment_method, payment_status) VALUES
(5, 1, 7, 'ORD-2024-001', 33.97, 'Dorm A, Room 101', '555-0005', 'delivered', 'cash_on_delivery', 'paid'),
(6, 2, 7, 'ORD-2024-002', 26.97, 'Dorm B, Room 205', '555-0006', 'picked_up', 'cash_on_delivery', 'pending'),
(5, 3, 8, 'ORD-2024-003', 15.47, 'Dorm A, Room 101', '555-0005', 'preparing', 'cash_on_delivery', 'pending');

-- Insert order items
INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) VALUES
-- Order 1 items
(1, 1, 2, 12.99, 25.98),
(1, 4, 1, 5.99, 5.99),
-- Order 2 items
(2, 5, 2, 9.99, 19.98),
(2, 8, 1, 4.99, 4.99),
-- Order 3 items
(3, 9, 2, 3.99, 7.98),
(3, 11, 1, 5.49, 5.49);

-- Insert delivery records
INSERT INTO delivery (order_id, delivery_person_id, pickup_time, delivery_time, status) VALUES
(1, 7, '2024-11-01 12:30:00', '2024-11-01 13:00:00', 'delivered'),
(2, 7, '2024-11-01 14:15:00', NULL, 'picked_up'),
(3, 8, NULL, NULL, 'assigned');

-- ========================================
-- CREATE VIEWS FOR COMMON QUERIES
-- ========================================

-- View for order details with customer and vendor info
DROP VIEW IF EXISTS order_details_view;
CREATE VIEW order_details_view AS
SELECT 
    o.id,
    o.order_number,
    o.total_amount,
    o.status,
    o.created_at,
    c.name AS customer_name,
    c.email AS customer_email,
    vend.shop_name AS vendor_name,
    d.name AS delivery_person_name
FROM orders o
JOIN users c ON o.customer_id = c.id
JOIN vendors vend ON o.vendor_id = vend.id
JOIN users v ON vend.user_id = v.id
LEFT JOIN users d ON o.delivery_person_id = d.id;

-- View for product catalog with vendor info
DROP VIEW IF EXISTS product_catalog_view;
CREATE VIEW product_catalog_view AS
SELECT 
    p.id,
    p.name,
    p.description,
    p.price,
    p.category,
    p.is_available,
    v.shop_name AS vendor_name,
    v.id AS vendor_id
FROM products p
JOIN vendors v ON p.vendor_id = v.id
WHERE p.is_available = 1 AND v.is_active = 1;

-- ========================================
-- DATABASE SETUP COMPLETE
-- ========================================

-- Display setup confirmation
SELECT 'Database setup completed successfully!' AS message;
SELECT COUNT(*) AS total_users FROM users;
SELECT COUNT(*) AS total_vendors FROM vendors;
SELECT COUNT(*) AS total_products FROM products;
SELECT COUNT(*) AS total_orders FROM orders;
