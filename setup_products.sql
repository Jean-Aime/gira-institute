-- GIRA Products Database Setup (Execute this file)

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

-- 3. Create Orders Table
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

-- 4. Create Shopping Cart Table
CREATE TABLE IF NOT EXISTS shopping_cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product (user_id, product_id)
);