<?php
require_once '../../includes/session.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
if (!in_array($_SESSION['role']??'', ['admin','manager'])) { http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }

$db   = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b  = json_decode(file_get_contents('php://input'), true);
    $id = (int)($b['id'] ?? 0);
    $status = $b['status'] ?? 'pending';
    $conn->prepare("UPDATE service_requests SET status=?, updated_at=NOW() WHERE id=?")->execute([$status, $id]);
    if ($status === 'completed') {
        try { $conn->prepare("UPDATE service_requests SET completed_at=NOW() WHERE id=?")->execute([$id]); } catch(Exception $e){}
    }
    echo json_encode(['ok'=>true]); exit;
}

// GET
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$where  = 'WHERE 1=1';
$params = [];
if ($status) { $where .= ' AND sr.status=?'; $params[] = $status; }
if ($search) {
    $where .= ' AND (sr.title LIKE ? OR u.full_name LIKE ? OR s.name LIKE ?)';
    $params = array_merge($params, ["%$search%","%$search%","%$search%"]);
}

try {
    $stmt = $conn->prepare(
        "SELECT sr.id, sr.title, sr.description, sr.requirements, sr.urgency, sr.status,
                sr.created_at, sr.deadline,
                COALESCE(sr.payment_status,'pending') as payment_status,
                COALESCE(s.base_price, sr.base_price, 0) as base_price,
                s.name as service_name, sc.name as category_name,
                u.full_name as user_name, u.email as user_email, u.phone as user_phone
         FROM service_requests sr
         LEFT JOIN services s ON sr.service_id = s.id
         LEFT JOIN service_categories sc ON s.category_id = sc.id
         LEFT JOIN users u ON sr.user_id = u.id
         $where
         ORDER BY sr.created_at DESC"
    );
    $stmt->execute($params);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $requests = [];
}

// stats
try {
    $s = $conn->query("SELECT
        COUNT(*) as total,
        SUM(status='pending') as pending,
        SUM(status='in_progress') as in_progress,
        SUM(status='completed') as completed
        FROM service_requests")->fetch(PDO::FETCH_ASSOC);
} catch(Exception $e) { $s = ['total'=>0,'pending'=>0,'in_progress'=>0,'completed'=>0]; }

echo json_encode(['requests'=>$requests,'stats'=>$s]);
