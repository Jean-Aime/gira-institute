<?php
require_once '../../includes/session.php';
apiRequireRole(['admin']);
require_once '../../config/database.php';
header('Content-Type: application/json');

$conn = (new Database())->getConnection();

// Ensure table exists
$conn->exec("CREATE TABLE IF NOT EXISTS hero_videos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    youtube_url VARCHAR(500) NOT NULL,
    description TEXT,
    is_active TINYINT(1) DEFAULT 1,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $conn->query("SELECT * FROM hero_videos ORDER BY display_order, title");
    echo json_encode(['videos' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);

} elseif ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true);
    $stmt = $conn->prepare("INSERT INTO hero_videos (title, youtube_url, description, display_order) VALUES (?,?,?,?)");
    $stmt->execute([$d['title'], $d['youtube_url'], $d['description'] ?? '', $d['display_order'] ?? 0]);
    echo json_encode(['id' => (int)$conn->lastInsertId()]);

} elseif ($method === 'PUT') {
    $d = json_decode(file_get_contents('php://input'), true);
    $stmt = $conn->prepare("UPDATE hero_videos SET title=?, youtube_url=?, description=?, display_order=?, is_active=? WHERE id=?");
    $stmt->execute([$d['title'], $d['youtube_url'], $d['description'] ?? '', $d['display_order'] ?? 0, $d['is_active'] ?? 1, $d['id']]);
    echo json_encode(['ok' => true]);

} elseif ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    $conn->prepare("DELETE FROM hero_videos WHERE id=?")->execute([$id]);
    echo json_encode(['ok' => true]);
}
