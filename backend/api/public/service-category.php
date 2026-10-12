<?php
require_once '../../includes/session.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$db   = new Database();
$conn = $db->getConnection();

$id     = (int)($_GET['id'] ?? 0);
$search = trim($_GET['search'] ?? '');
$price  = trim($_GET['price'] ?? '');

// Category
$stmt = $conn->prepare("SELECT * FROM service_categories WHERE id=? AND is_active=1");
$stmt->execute([$id]);
$cat = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$cat) { http_response_code(404); echo json_encode(['error'=>'Not found']); exit; }

// Services
$where  = 'WHERE category_id=? AND is_active=1';
$params = [$id];
if ($search) {
    $where .= ' AND (name LIKE ? OR description LIKE ? OR subservice_name LIKE ?)';
    $params = array_merge($params, ["%$search%","%$search%","%$search%"]);
}
if ($price === '0-500000')       { $where .= ' AND base_price BETWEEN 0 AND 500000'; }
elseif ($price === '500000-1m')  { $where .= ' AND base_price BETWEEN 500000 AND 1000000'; }
elseif ($price === '1m+')        { $where .= ' AND base_price > 1000000'; }

$stmt = $conn->prepare("SELECT id,name,subservice_name,description,base_price,price_range_min,price_range_max,pricing_unit,duration,delivery_method,features FROM services $where ORDER BY name");
$stmt->execute($params);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['category'=>$cat, 'services'=>$services]);
