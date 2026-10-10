<?php
require_once '../../includes/session.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit; }

$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['admin', 'manager'])) {
    http_response_code(403); echo json_encode(['error' => 'Forbidden']); exit;
}

$db   = new Database();
$conn = $db->getConnection();

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';   // '' | 'approved' | 'pending'
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;

$where  = ["u.user_type = 'client'"];
$params = [];

if ($search) {
    $where[]  = "(u.full_name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status === 'approved') {
    $where[] = "u.is_approved = 1";
} elseif ($status === 'pending') {
    $where[] = "u.is_approved = 0";
}

$whereSQL = implode(' AND ', $where);

$countStmt = $conn->prepare("SELECT COUNT(*) FROM users u WHERE $whereSQL");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$listStmt = $conn->prepare(
    "SELECT u.id, u.full_name, u.email, u.phone, u.is_approved, u.created_at,
            COUNT(DISTINCT e.id) AS enrollment_count,
            COUNT(DISTINCT o.id) AS order_count
     FROM users u
     LEFT JOIN enrollments e ON e.user_id = u.id
     LEFT JOIN orders o ON o.user_id = u.id
     WHERE $whereSQL
     GROUP BY u.id
     ORDER BY u.created_at DESC
     LIMIT $limit OFFSET $offset"
);
$listStmt->execute($params);
$students = $listStmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'students' => $students,
    'total'    => $total,
    'page'     => $page,
    'pages'    => max(1, (int)ceil($total / $limit)),
]);
