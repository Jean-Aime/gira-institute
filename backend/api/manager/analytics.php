<?php
require_once '../../includes/session.php';
apiRequireRole(['admin', 'manager']);
require_once '../../config/database.php';
header('Content-Type: application/json');

$conn = (new Database())->getConnection();

$stats = $conn->query("SELECT
    (SELECT COUNT(*) FROM users WHERE role='student') as students,
    (SELECT COUNT(*) FROM courses WHERE is_active=1) as courses,
    (SELECT COUNT(*) FROM enrollments) as enrollments,
    (SELECT COUNT(*) FROM enrollments WHERE status='completed') as completions,
    (SELECT COALESCE(SUM(amount),0) FROM orders WHERE payment_status='paid') as revenue,
    (SELECT COUNT(*) FROM orders WHERE payment_status='pending') as pending_orders
")->fetch(PDO::FETCH_ASSOC);

// Revenue last 14 days
$rev = $conn->query("SELECT DATE(order_date) as day,
    COALESCE(SUM(CASE WHEN payment_status='paid' THEN amount ELSE 0 END),0) as revenue,
    COUNT(*) as orders
    FROM orders WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
    GROUP BY DATE(order_date) ORDER BY day ASC")->fetchAll(PDO::FETCH_ASSOC);

// Top courses
$top = $conn->query("SELECT c.title, COUNT(e.id) as enrollments,
    COALESCE(SUM(o.amount),0) as revenue
    FROM courses c
    LEFT JOIN enrollments e ON c.id=e.course_id
    LEFT JOIN orders o ON c.id=o.course_id AND o.payment_status='paid'
    WHERE c.is_active=1 GROUP BY c.id ORDER BY enrollments DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);

// Enrollment status breakdown
$breakdown = $conn->query("SELECT status, COUNT(*) as count FROM enrollments GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['stats' => $stats, 'revenue' => $rev, 'top_courses' => $top, 'breakdown' => $breakdown]);
