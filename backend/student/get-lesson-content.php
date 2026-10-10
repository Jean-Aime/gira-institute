<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_GET['lesson_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];
$lesson_id = (int)$_GET['lesson_id'];

// Get lesson content with progress
$query = "SELECT cl.*, cc.title as chapter_title,
          CASE WHEN ulp.is_completed = 1 THEN 1 ELSE 0 END as is_completed,
          ulp.completion_date
          FROM course_lessons cl
          LEFT JOIN course_chapters cc ON cl.chapter_id = cc.id
          LEFT JOIN user_lesson_progress ulp ON cl.id = ulp.lesson_id AND ulp.user_id = ?
          WHERE cl.id = ? AND cl.is_active = 1";

$stmt = $db->prepare($query);
$stmt->execute([$user_id, $lesson_id]);
$lesson = $stmt->fetch(PDO::FETCH_ASSOC);

if ($lesson) {
    echo json_encode([
        'success' => true,
        'lesson' => $lesson
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Lesson not found'
    ]);
}
?>