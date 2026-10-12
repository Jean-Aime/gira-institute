<?php
require_once '../../includes/session.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$db   = new Database();
$conn = $db->getConnection();

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare(
    "SELECT s.*, sc.name as category_name
     FROM services s
     LEFT JOIN service_categories sc ON s.category_id=sc.id
     WHERE s.id=? AND s.is_active=1"
);
$stmt->execute([$id]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$service) { http_response_code(404); echo json_encode(['error'=>'Not found']); exit; }

$service['features'] = json_decode($service['features'] ?? '[]', true) ?: [];

echo json_encode(['service'=>$service]);
