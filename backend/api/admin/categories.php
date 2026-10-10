<?php
require_once '../../includes/session.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit; }

$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['admin', 'manager'])) {
    http_response_code(403); echo json_encode(['error' => 'Forbidden']); exit;
}

$db   = new Database();
$conn = $db->getConnection();

// POST — create
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b = json_decode(file_get_contents('php://input'), true);
    $name  = trim($b['name'] ?? '');
    if (!$name) { http_response_code(400); echo json_encode(['error' => 'Name required']); exit; }
    $stmt = $conn->prepare(
        "INSERT INTO service_categories (name, description, display_order, is_active) VALUES (?, ?, ?, 1)"
    );
    $stmt->execute([$name, trim($b['description'] ?? ''), (int)($b['display_order'] ?? 0)]);
    echo json_encode(['id' => (int)$conn->lastInsertId()]);
    exit;
}

// PUT — update
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $b  = json_decode(file_get_contents('php://input'), true);
    $id = (int)($b['id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'Invalid id']); exit; }
    $conn->prepare(
        "UPDATE service_categories SET name=?, description=?, display_order=? WHERE id=?"
    )->execute([trim($b['name'] ?? ''), trim($b['description'] ?? ''), (int)($b['display_order'] ?? 0), $id]);
    echo json_encode(['ok' => true]);
    exit;
}

// DELETE — toggle is_active
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'Invalid id']); exit; }
    $conn->prepare("UPDATE service_categories SET is_active = NOT is_active WHERE id=?")->execute([$id]);
    $row = $conn->prepare("SELECT is_active FROM service_categories WHERE id=?");
    $row->execute([$id]);
    echo json_encode(['ok' => true, 'is_active' => (int)$row->fetchColumn()]);
    exit;
}

// GET — full list with course counts
$rows = $conn->query(
    "SELECT sc.id, sc.name, sc.description, sc.display_order, sc.is_active,
            COUNT(c.id) AS course_count
     FROM service_categories sc
     LEFT JOIN courses c ON c.category_id = sc.id AND c.is_active = 1
     GROUP BY sc.id
     ORDER BY sc.display_order, sc.name"
)->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['categories' => $rows]);
