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
    $status = $b['status'] ?? 'active';
    $conn->prepare("UPDATE enrollments SET status=? WHERE id=?")->execute([$status, $id]);
    echo json_encode(['ok'=>true]); exit;
}

// GET
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$type   = trim($_GET['type'] ?? '');

$where  = 'WHERE 1=1';
$params = [];
if ($search) {
    $where .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR c.title LIKE ?)';
    $params = array_merge($params, ["%$search%","%$search%","%$search%"]);
}
if ($status) { $where .= ' AND e.status=?'; $params[] = $status; }
if ($type === 'course') { $where .= ' AND e.course_id IS NOT NULL'; }

$stmt = $conn->prepare(
    "SELECT e.id, e.status, e.enrollment_date, e.certificate_issued,
            u.full_name, u.email,
            c.title as course_title, c.price
     FROM enrollments e
     JOIN users u ON e.user_id=u.id
     LEFT JOIN courses c ON e.course_id=c.id
     $where
     ORDER BY e.enrollment_date DESC
     LIMIT 200"
);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$s = $conn->query("SELECT COUNT(*) as total,
    SUM(status='active') as active,
    SUM(status='completed') as completed,
    SUM(certificate_issued=1) as certs
    FROM enrollments")->fetch(PDO::FETCH_ASSOC);

echo json_encode(['enrollments'=>$rows, 'stats'=>$s]);
