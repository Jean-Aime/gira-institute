<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../config/database.php';
$conn = (new Database())->getConnection();

$team = [];
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS team_members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        position VARCHAR(255) NOT NULL,
        bio TEXT,
        image_url VARCHAR(500),
        linkedin_url VARCHAR(500),
        email VARCHAR(255),
        phone VARCHAR(50),
        is_active TINYINT(1) DEFAULT 1,
        is_future TINYINT(1) DEFAULT 0,
        display_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $stmt = $conn->prepare("SELECT id, name, position, bio, image_url, linkedin_url, email, phone, is_future FROM team_members WHERE is_active=1 ORDER BY is_future, display_order, name");
    $stmt->execute();
    $team = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($team as &$m) { $m['id'] = (int)$m['id']; $m['is_future'] = (bool)$m['is_future']; }
} catch (PDOException $e) {}

echo json_encode(['team' => $team]);
