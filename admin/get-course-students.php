<?php
require_once '../includes/session.php';
require_once '../config/database.php';
checkAdmin();

$database = new Database();
$conn = $database->getConnection();

$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : null;

if (!$course_id) {
    echo json_encode(['success' => false, 'error' => 'Course ID required']);
    exit();
}

try {
    // Get enrolled students for the course
    $query = "SELECT DISTINCT u.id, u.full_name, u.email 
              FROM users u 
              JOIN enrollments e ON u.id = e.user_id 
              WHERE e.course_id = ? AND e.access_granted = 1 AND u.is_active = 1
              ORDER BY u.full_name";
    $stmt = $conn->prepare($query);
    $stmt->execute([$course_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $selectedStudents = [];
    if ($class_id) {
        // Get already selected students for this class
        $query = "SELECT student_id FROM zoom_class_students WHERE class_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$class_id]);
        $selectedStudents = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    echo json_encode([
        'success' => true,
        'students' => $students,
        'selectedStudents' => $selectedStudents
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>