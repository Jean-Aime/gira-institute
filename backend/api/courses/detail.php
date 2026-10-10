<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/session.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { http_response_code(400); echo json_encode(['error' => 'Missing id']); exit; }

$db = (new Database())->getConnection();

// Course
$stmt = $db->prepare("SELECT c.*, sc.name AS category_name,
    (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS student_count
  FROM courses c
  LEFT JOIN service_categories sc ON c.category_id = sc.id
  WHERE c.id = ? AND c.is_active = 1");
$stmt->execute([$id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) { http_response_code(404); echo json_encode(['error' => 'Not found']); exit; }

$course['id']            = (int)$course['id'];
$course['price']         = (float)$course['price'];
$course['student_count'] = (int)$course['student_count'];
$course['learning_objectives'] = $course['learning_objectives']
    ? json_decode($course['learning_objectives'], true) : [];

// Chapters
$stmt = $db->prepare("SELECT id, chapter_number, title, description,
    (SELECT COUNT(*) FROM course_lessons l WHERE l.chapter_id = course_chapters.id) AS lesson_count
  FROM course_chapters WHERE course_id = ? AND is_active = 1
  ORDER BY display_order, chapter_number");
$stmt->execute([$id]);
$chapters = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($chapters as &$ch) {
    $ch['id']             = (int)$ch['id'];
    $ch['chapter_number'] = (int)$ch['chapter_number'];
    $ch['lesson_count']   = (int)$ch['lesson_count'];
}

// Enrollment status
$is_enrolled = false;
if (isLoggedIn()) {
    $stmt = $db->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ? AND status = 'active'");
    $stmt->execute([getUserId(), $id]);
    $is_enrolled = (bool)$stmt->fetch();
}

echo json_encode([
    'course'      => $course,
    'chapters'    => $chapters,
    'is_enrolled' => $is_enrolled,
]);
