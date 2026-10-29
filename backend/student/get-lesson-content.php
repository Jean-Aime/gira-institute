<?php
/**
 * One lesson's content, for the legacy reader's AJAX calls.
 *
 * Progress comes from `user_section_progress`, the only table any installed
 * database has; the earlier `user_lesson_progress` join (and its `is_completed`
 * / `completion_date` columns) never existed, so every call threw on the join.
 * Lesson rows are keyed by `section_id`, which is how `course-pro.php` and
 * `api/student/course-player.php` record them.
 */

require_once __DIR__ . '/../includes/session.php';
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_GET['lesson_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$database  = new Database();
$db        = $database->getConnection();
$user_id   = $_SESSION['user_id'];
$lesson_id = (int)$_GET['lesson_id'];

$query = "SELECT cl.*, cc.title as chapter_title,
          (SELECT COUNT(*) FROM user_section_progress usp
           WHERE usp.section_id = cl.id AND usp.user_id = ? AND usp.is_completed = 1) as is_completed,
          (SELECT MAX(usp.completed_at) FROM user_section_progress usp
           WHERE usp.section_id = cl.id AND usp.user_id = ? AND usp.is_completed = 1) as completion_date
          FROM course_lessons cl
          LEFT JOIN course_chapters cc ON cl.chapter_id = cc.id
          WHERE cl.id = ?";

$stmt = $db->prepare($query);
$stmt->execute([$user_id, $user_id, $lesson_id]);
$lesson = $stmt->fetch(PDO::FETCH_ASSOC);

if ($lesson) {
    echo json_encode([
        'success' => true,
        'lesson'  => $lesson,
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Lesson not found',
    ]);
}
