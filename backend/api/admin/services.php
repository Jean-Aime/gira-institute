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
if (!in_array($_SESSION['role']??'', ['admin','manager'])) { http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }

$db   = new Database();
$conn = $db->getConnection();

// Toggle active
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    $conn->prepare("UPDATE services SET is_active = NOT is_active WHERE id=?")->execute([$id]);
    echo json_encode(['ok'=>true]); exit;
}

// GET
$search = trim($_GET['search'] ?? '');
$where  = $search ? "WHERE (s.name LIKE ? OR s.description LIKE ? OR sc.name LIKE ?)" : '';
$params = $search ? ["%$search%","%$search%","%$search%"] : [];

$stmt = $conn->prepare(
    "SELECT s.id, s.name, s.subservice_name, s.description, s.base_price,
            s.price_range_min, s.price_range_max, s.pricing_unit, s.is_active,
            s.created_at, sc.name AS category_name,
            (SELECT COUNT(*) FROM service_requests sr WHERE sr.service_id = s.id) AS request_count
     FROM services s
     LEFT JOIN service_categories sc ON s.category_id = sc.id
     $where
     ORDER BY s.created_at DESC"
);
$stmt->execute($params);
echo json_encode(['services' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
