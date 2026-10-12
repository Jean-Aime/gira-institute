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

// KPI stats
$stats = $conn->query("
    SELECT
        (SELECT COUNT(*) FROM orders) AS total_orders,
        (SELECT COUNT(*) FROM orders WHERE payment_status = 'paid') AS paid_orders,
        (SELECT COUNT(*) FROM orders WHERE payment_status = 'pending') AS pending_orders,
        (SELECT COALESCE(SUM(amount),0) FROM orders WHERE payment_status = 'paid') AS revenue,
        (SELECT COUNT(*) FROM users WHERE user_type = 'client') AS total_students,
        (SELECT COUNT(*) FROM enrollments WHERE status = 'active') AS active_enrollments
")->fetch(PDO::FETCH_ASSOC);

// Recent orders (last 8)
$recentOrders = $conn->query("
    SELECT o.id, o.order_number, o.amount, o.payment_status, o.order_date,
           u.full_name, u.email,
           COALESCE(c.title,'N/A') AS course_title
    FROM orders o
    JOIN users u ON o.user_id = u.id
    LEFT JOIN courses c ON o.course_id = c.id
    ORDER BY o.order_date DESC
    LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

// Revenue last 7 days
$revSeries = $conn->query("
    SELECT DATE(order_date) AS day,
           COALESCE(SUM(CASE WHEN payment_status='paid' THEN amount ELSE 0 END),0) AS revenue,
           COUNT(*) AS orders
    FROM orders
    WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(order_date)
    ORDER BY day ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Top 5 courses by enrollment
$topCourses = $conn->query("
    SELECT c.title, COUNT(e.id) AS enrollments,
           COALESCE(SUM(CASE WHEN o.payment_status='paid' THEN o.amount ELSE 0 END),0) AS revenue
    FROM courses c
    LEFT JOIN enrollments e ON e.course_id = c.id
    LEFT JOIN orders o ON o.course_id = c.id
    GROUP BY c.id
    ORDER BY enrollments DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'stats'        => $stats,
    'recent_orders'=> $recentOrders,
    'rev_series'   => $revSeries,
    'top_courses'  => $topCourses,
]);
