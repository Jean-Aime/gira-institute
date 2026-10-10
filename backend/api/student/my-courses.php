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

$uid    = getUserId();
$db     = (new Database())->getConnection();
$filter = $_GET['filter'] ?? 'all';   // all | active | completed
$search = trim($_GET['search'] ?? '');

$where  = ['e.user_id = ?'];
$params = [$uid];

if ($filter === 'active')    { $where[] = "e.status = 'active'"; }
if ($filter === 'completed') { $where[] = "e.status = 'completed'"; }
if ($search !== '')          { $where[] = 'c.title LIKE ?'; $params[] = "%$search%"; }

$sql = "SELECT e.course_id, e.status, e.progress_percentage, e.enrollment_date, e.last_accessed,
    c.title, c.image_url, c.duration, c.course_level,
    sc.name AS category_name,
    (SELECT COUNT(*) FROM course_chapters ch WHERE ch.course_id = c.id) AS total_chapters,
    (SELECT COUNT(*) FROM course_lessons cl
     JOIN course_chapters ch ON cl.chapter_id = ch.id
     WHERE ch.course_id = c.id) AS total_lessons
  FROM enrollments e
  JOIN courses c ON c.id = e.course_id
  LEFT JOIN service_categories sc ON sc.id = c.category_id
  WHERE " . implode(' AND ', $where) . "
  ORDER BY e.enrollment_date DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($rows as &$r) {
    $r['course_id']          = (int)$r['course_id'];
    $r['progress_percentage'] = (int)$r['progress_percentage'];
    $r['total_chapters']     = (int)$r['total_chapters'];
    $r['total_lessons']      = (int)$r['total_lessons'];
}

// Counts for filter tabs
$countStmt = $db->prepare("SELECT
    COUNT(*) AS total,
    SUM(status='active') AS active,
    SUM(status='completed') AS completed
  FROM enrollments WHERE user_id = ?");
$countStmt->execute([$uid]);
$counts = $countStmt->fetch(PDO::FETCH_ASSOC);

echo json_encode(['enrollments' => $rows, 'counts' => $counts]);
