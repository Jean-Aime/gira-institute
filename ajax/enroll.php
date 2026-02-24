<?php
require_once '../config/database.php';
require_once '../classes/Course.php';
require_once '../includes/session.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$course_id = $input['course_id'] ?? 0;

if (!$course_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid course ID']);
    exit();
}

$database = new Database();
$db = $database->getConnection();

$course = new Course($db);
$course->id = $course_id;

// Check if already enrolled
if ($course->isEnrolled(getUserId())) {
    echo json_encode(['success' => false, 'message' => 'Already enrolled in this course']);
    exit();
}

// Enroll user
if ($course->enroll(getUserId())) {
    echo json_encode(['success' => true, 'message' => 'Successfully enrolled!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Enrollment failed']);
}
?>