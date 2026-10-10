<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');

require_once '../../config/database.php';
require_once '../../includes/session.php';

if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error' => 'Unauthenticated']); exit; }

$uid = getUserId();
$db  = (new Database())->getConnection();

$stmt = $db->prepare("SELECT
    e.id,
    e.course_id,
    e.completion_date,
    e.progress_percentage,
    CONCAT('CERT-', YEAR(e.completion_date), '-', LPAD(e.id, 6, '0')) AS certificate_number,
    c.title  AS course_title,
    c.image_url,
    c.duration,
    c.course_level,
    sc.name  AS category_name,
    (SELECT COUNT(*) FROM course_lessons cl
     JOIN course_chapters cc ON cl.chapter_id = cc.id
     WHERE cc.course_id = c.id) AS total_lessons
  FROM enrollments e
  JOIN courses c ON c.id = e.course_id
  LEFT JOIN service_categories sc ON sc.id = c.category_id
  WHERE e.user_id = ? AND e.status = 'completed' AND e.certificate_issued = 1
  ORDER BY e.completion_date DESC");
$stmt->execute([$uid]);
$certs = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($certs as &$c) {
    $c['id']                 = (int)$c['id'];
    $c['course_id']          = (int)$c['course_id'];
    $c['progress_percentage']= (int)$c['progress_percentage'];
    $c['total_lessons']      = (int)$c['total_lessons'];
}

$year  = date('Y');
$month = date('Y-m');
$stats = [
    'total'      => count($certs),
    'this_year'  => count(array_filter($certs, fn($c) => substr($c['completion_date'] ?? '', 0, 4) === $year)),
    'this_month' => count(array_filter($certs, fn($c) => substr($c['completion_date'] ?? '', 0, 7) === $month)),
];

echo json_encode(['certificates' => $certs, 'stats' => $stats]);
