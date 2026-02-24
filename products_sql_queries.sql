-- GIRA Products Database Schema and Queries

-- 1. Create Products Table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image_url VARCHAR(500),
    category VARCHAR(100),
    stock_quantity INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. Insert Sample Products
INSERT INTO products (name, description, price, image_url, category, stock_quantity) VALUES
('Research Methodology Handbook', 'Comprehensive guide to research methods and techniques', 25000.00, 'https://images.unsplash.com/photo-1481627834876-b7833e8f5570?w=400', 'Books', 50),
('Statistical Analysis Software License', 'Professional statistical analysis software for researchers', 150000.00, 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=400', 'Software', 25),
('Academic Writing Kit', 'Complete toolkit for academic writing and citation', 35000.00, 'https://images.unsplash.com/photo-1456324504439-367cee3b3c32?w=400', 'Stationery', 100),
('Data Collection Templates', 'Ready-to-use templates for various research data collection', 15000.00, 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=400', 'Digital Products', 200),
('Professional Calculator', 'Scientific calculator for advanced calculations', 45000.00, 'https://images.unsplash.com/photo-1611224923853-80b023f02d71?w=400', 'Equipment', 30);

-- 3. Basic Product Queries

-- Get all active products
SELECT * FROM products WHERE is_active = 1 ORDER BY created_at DESC;

-- Get products by category
SELECT * FROM products WHERE category = 'Books' AND is_active = 1;

-- Search products by name
SELECT * FROM products WHERE name LIKE '%research%' AND is_active = 1;

-- Get products with stock
SELECT * FROM products WHERE stock_quantity > 0 AND is_active = 1;

-- Get product categories
SELECT DISTINCT category FROM products WHERE is_active = 1 AND category IS NOT NULL ORDER BY category;

-- 4. Admin Management Queries

-- Add new product
INSERT INTO products (name, description, price, image_url, category, stock_quantity) 
VALUES (?, ?, ?, ?, ?, ?);

-- Update product
UPDATE products 
SET name=?, description=?, price=?, image_url=?, category=?, stock_quantity=?, is_active=? 
WHERE id=?;

-- Delete product
DELETE FROM products WHERE id=?;

-- Deactivate product (soft delete)
UPDATE products SET is_active = 0 WHERE id=?;

-- Update stock quantity
UPDATE products SET stock_quantity = stock_quantity - ? WHERE id=? AND stock_quantity >= ?;

-- 5. E-commerce Related Queries

-- Create orders table for product purchases
CREATE TABLE IF NOT EXISTS product_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'paid', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Create shopping cart table
CREATE TABLE IF NOT EXISTS shopping_cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product (user_id, product_id)
);

-- 6. Shopping Cart Queries

-- Add to cart
INSERT INTO shopping_cart (user_id, product_id, quantity) 
VALUES (?, ?, ?) 
ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity);

-- Get user cart
SELECT c.*, p.name, p.price, p.image_url, p.stock_quantity,
       (c.quantity * p.price) as total_price
FROM shopping_cart c 
JOIN products p ON c.product_id = p.id 
WHERE c.user_id = ? AND p.is_active = 1;

-- Update cart quantity
UPDATE shopping_cart SET quantity = ? WHERE user_id = ? AND product_id = ?;

-- Remove from cart
DELETE FROM shopping_cart WHERE user_id = ? AND product_id = ?;

-- Clear cart
DELETE FROM shopping_cart WHERE user_id = ?;

-- 7. Order Processing Queries

-- Create order from cart
INSERT INTO product_orders (user_id, product_id, quantity, unit_price, total_price)
SELECT user_id, product_id, quantity, p.price, (quantity * p.price)
FROM shopping_cart c
JOIN products p ON c.product_id = p.id
WHERE user_id = ?;

-- Get user orders
SELECT o.*, p.name as product_name, p.image_url
FROM product_orders o
JOIN products p ON o.product_id = p.id
WHERE o.user_id = ?
ORDER BY o.order_date DESC;

-- Update order status
UPDATE product_orders SET status = ? WHERE id = ?;

-- 8. Analytics Queries

-- Best selling products
SELECT p.name, SUM(o.quantity) as total_sold, SUM(o.total_price) as total_revenue
FROM products p
JOIN product_orders o ON p.id = o.product_id
WHERE o.status IN ('paid', 'shipped', 'delivered')
GROUP BY p.id, p.name
ORDER BY total_sold DESC
LIMIT 10;

-- Revenue by category
SELECT p.category, SUM(o.total_price) as category_revenue
FROM products p
JOIN product_orders o ON p.id = o.product_id
WHERE o.status IN ('paid', 'shipped', 'delivered')
GROUP BY p.category
ORDER BY category_revenue DESC;

-- Low stock products
SELECT * FROM products 
WHERE stock_quantity <= 10 AND is_active = 1 
ORDER BY stock_quantity ASC;

-- Monthly sales report
SELECT 
    DATE_FORMAT(order_date, '%Y-%m') as month,
    COUNT(*) as total_orders,
    SUM(total_price) as total_revenue
FROM product_orders 
WHERE status IN ('paid', 'shipped', 'delivered')
GROUP BY DATE_FORMAT(order_date, '%Y-%m')
ORDER BY month DESC;

-- 9. Inventory Management

-- Update stock after purchase
UPDATE products 
SET stock_quantity = stock_quantity - ? 
WHERE id = ? AND stock_quantity >= ?;

-- Restock product
UPDATE products 
SET stock_quantity = stock_quantity + ? 
WHERE id = ?;

-- Get inventory status
SELECT 
    id,
    name,
    category,
    stock_quantity,
    CASE 
        WHEN stock_quantity = 0 THEN 'Out of Stock'
        WHEN stock_quantity <= 10 THEN 'Low Stock'
        ELSE 'In Stock'
    END as stock_status
FROM products 
WHERE is_active = 1
ORDER BY stock_quantity ASC;

-- 10. Product Statistics

-- Total products count
SELECT COUNT(*) as total_products FROM products WHERE is_active = 1;

-- Products by category count
SELECT category, COUNT(*) as product_count 
FROM products 
WHERE is_active = 1 AND category IS NOT NULL
GROUP BY category 
ORDER BY product_count DESC;

-- Average product price
SELECT AVG(price) as average_price FROM products WHERE is_active = 1;

-- Price range analysis
SELECT 
    MIN(price) as min_price,
    MAX(price) as max_price,
    AVG(price) as avg_price,
    COUNT(*) as total_products
FROM products 
WHERE is_active = 1;