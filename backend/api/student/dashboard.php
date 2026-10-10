<?php
require_once '../../config/database.php';
require_once '../../includes/session.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthenticated']);
    exit;
}

$uid = getUserId();
$db  = (new Database())->getConnection();

// Stats
$stmt = $db->prepare("SELECT
    COUNT(*) as total,
    SUM(status = 'completed') as completed,
    SUM(status = 'active' AND progress_percentage > 0) as in_progress,
    ROUND(AVG(progress_percentage)) as avg_progress
  FROM enrollments WHERE user_id = ?");
$stmt->execute([$uid]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Learning streak (distinct days in last 7)
$stmt = $db->prepare("SELECT COUNT(DISTINCT DATE(last_accessed)) as streak
  FROM enrollments WHERE user_id = ? AND last_accessed >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$stmt->execute([$uid]);
$streak = (int)$stmt->fetchColumn();

// Recent enrollments (last 6)
$stmt = $db->prepare("SELECT e.course_id, e.status, e.progress_percentage, e.enrollment_date,
    c.title, c.image_url, c.duration
  FROM enrollments e
  JOIN courses c ON c.id = e.course_id
  WHERE e.user_id = ?
  ORDER BY e.enrollment_date DESC LIMIT 6");
$stmt->execute([$uid]);
$enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'stats'       => array_merge($stats, ['streak' => $streak]),
    'enrollments' => $enrollments,
]);
