<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../config/database.php';
$conn = (new Database())->getConnection();

try {
    $conn->exec("CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        image_url VARCHAR(500),
        category VARCHAR(100),
        stock_quantity INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {}

$stmt = $conn->prepare("SELECT id, name, description, price, image_url, category, stock_quantity FROM products WHERE is_active=1 ORDER BY created_at DESC");
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($products as &$p) {
    $p['id']             = (int)$p['id'];
    $p['price']          = (float)$p['price'];
    $p['stock_quantity'] = (int)$p['stock_quantity'];
}

$catStmt = $conn->query("SELECT DISTINCT category FROM products WHERE is_active=1 AND category IS NOT NULL ORDER BY category");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

echo json_encode(['products' => $products, 'categories' => $categories]);
