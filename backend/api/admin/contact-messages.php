<?php
require_once '../../includes/session.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
if ($_SESSION['role'] !== 'admin') { http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }

$db   = new Database();
$conn = $db->getConnection();

$conn->exec("CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(500) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('unread','read','replied') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    $conn->prepare("DELETE FROM contact_messages WHERE id=?")->execute([$id]);
    echo json_encode(['ok'=>true]); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b  = json_decode(file_get_contents('php://input'), true);
    $id = (int)($b['id'] ?? 0);
    $status = $b['status'] ?? 'read';
    $conn->prepare("UPDATE contact_messages SET status=? WHERE id=?")->execute([$status, $id]);
    echo json_encode(['ok'=>true]); exit;
}

// GET
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$where  = 'WHERE 1=1';
$params = [];
if ($search) { $where .= ' AND (name LIKE ? OR email LIKE ? OR subject LIKE ?)'; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
if ($status) { $where .= ' AND status=?'; $params[] = $status; }

$stmt = $conn->prepare("SELECT * FROM contact_messages $where ORDER BY created_at DESC");
$stmt->execute($params);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

$counts = ['unread'=>0,'read'=>0,'replied'=>0];
foreach ($messages as $m) { if (isset($counts[$m['status']])) $counts[$m['status']]++; }

echo json_encode(['messages'=>$messages,'counts'=>$counts]);
