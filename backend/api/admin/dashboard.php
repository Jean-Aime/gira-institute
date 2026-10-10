<?php
require_once '../../includes/session.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit; }

$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['admin', 'manager'])) {
    http_response_code(403); echo json_encode(['error' => 'Forbidden']); exit;
}

$db   = new Database();
$conn = $db->getConnection();

// Stats
$stats = [];

$rows = [
    'courses'          => "SELECT COUNT(*) FROM courses WHERE is_active = 1",
    'students'         => "SELECT COUNT(*) FROM users WHERE user_type = 'client' AND is_approved = 1",
    'active_enrollments' => "SELECT COUNT(*) FROM enrollments WHERE status = 'active'",
    'pending_orders'   => "SELECT COUNT(*) FROM orders WHERE payment_status = 'pending'",
    'revenue'          => "SELECT COALESCE(SUM(amount),0) FROM orders WHERE payment_status = 'paid'",
];
foreach ($rows as $key => $sql) {
    $stats[$key] = (int) $conn->query($sql)->fetchColumn();
}

// Recent enrollments (last 8)
$recent = $conn->query(
    "SELECT u.full_name, c.title AS course_title, e.enrollment_date, e.status
     FROM enrollments e
     JOIN users u ON e.user_id = u.id
     JOIN courses c ON e.course_id = c.id
     ORDER BY e.enrollment_date DESC LIMIT 8"
)->fetchAll(PDO::FETCH_ASSOC);

// Top courses by enrollment
$top = $conn->query(
    "SELECT c.title, c.price,
            COUNT(e.id) AS enrollments,
            COALESCE(SUM(o.amount),0) AS revenue
     FROM courses c
     LEFT JOIN enrollments e ON c.id = e.course_id
     LEFT JOIN orders o ON c.id = o.course_id AND o.payment_status = 'paid'
     WHERE c.is_active = 1
     GROUP BY c.id
     ORDER BY enrollments DESC
     LIMIT 6"
)->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'stats'   => $stats,
    'recent'  => $recent,
    'top'     => $top,
    'role'    => $role,
]);
