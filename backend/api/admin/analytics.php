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
$stats = $conn->query(
    "SELECT
        (SELECT COUNT(*) FROM users WHERE user_type = 'client') AS total_students,
        (SELECT COUNT(*) FROM courses WHERE is_active = 1)      AS total_courses,
        (SELECT COUNT(*) FROM enrollments)                       AS total_enrollments,
        (SELECT COUNT(*) FROM enrollments WHERE status = 'completed') AS completions,
        (SELECT COALESCE(SUM(amount),0) FROM orders WHERE payment_status = 'paid') AS total_revenue,
        (SELECT COUNT(*) FROM orders WHERE payment_status = 'pending') AS pending_orders"
)->fetch(PDO::FETCH_ASSOC);

// 30-day revenue series (fill missing days with 0)
$revenueRows = $conn->query(
    "SELECT DATE(order_date) AS day, SUM(amount) AS revenue, COUNT(*) AS orders
     FROM orders
     WHERE payment_status = 'paid' AND order_date >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
     GROUP BY DATE(order_date)
     ORDER BY day ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$revenueMap = [];
foreach ($revenueRows as $r) $revenueMap[$r['day']] = ['revenue' => (float)$r['revenue'], 'orders' => (int)$r['orders']];

$revenue_series = [];
for ($i = 29; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $revenue_series[] = [
        'day'     => $day,
        'revenue' => $revenueMap[$day]['revenue'] ?? 0,
        'orders'  => $revenueMap[$day]['orders']  ?? 0,
    ];
}

// 30-day user growth series
$userRows = $conn->query(
    "SELECT DATE(created_at) AS day, COUNT(*) AS new_users
     FROM users
     WHERE user_type = 'client' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
     GROUP BY DATE(created_at)
     ORDER BY day ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$userMap = [];
foreach ($userRows as $r) $userMap[$r['day']] = (int)$r['new_users'];

$user_series = [];
for ($i = 29; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $user_series[] = ['day' => $day, 'new_users' => $userMap[$day] ?? 0];
}

// Course performance (top 10)
$courses = $conn->query(
    "SELECT c.title, c.price,
            COUNT(DISTINCT e.id)  AS enrollments,
            COUNT(DISTINCT CASE WHEN e.status='completed' THEN e.id END) AS completions,
            COALESCE(SUM(CASE WHEN o.payment_status='paid' THEN o.amount ELSE 0 END), 0) AS revenue
     FROM courses c
     LEFT JOIN enrollments e ON e.course_id = c.id
     LEFT JOIN orders o ON o.course_id = c.id
     GROUP BY c.id
     ORDER BY enrollments DESC
     LIMIT 10"
)->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(compact('stats', 'revenue_series', 'user_series', 'courses'));
