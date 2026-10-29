<?php
require_once '../includes/session.php';
require_once '../config/database.php';

// Reject a write that did not come from a page of this application.
gira_csrf_require();
checkAdmin();

$database = new Database();
$conn = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_POST['action']) {
            case 'generate_certificate':
                $user_id = intval($_POST['user_id']);
                $course_id = intval($_POST['course_id']);
                
                // Check if course is completed
                $query = "SELECT e.*, c.title FROM enrollments e 
                          JOIN courses c ON e.course_id = c.id 
                          WHERE e.user_id = ? AND e.course_id = ? AND e.progress_percentage = 100";
                $stmt = $conn->prepare($query);
                $stmt->execute([$user_id, $course_id]);
                $enrollment = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$enrollment) {
                    echo json_encode(['success' => false, 'error' => 'Course not completed']);
                    exit();
                }
                
                // Check if certificate already exists
                $query = "SELECT id FROM certificates WHERE user_id = ? AND course_id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$user_id, $course_id]);
                
                if (!$stmt->fetch()) {
                    // Generate certificate
                    $certificate_number = 'GIRA-' . date('Y') . '-' . str_pad($course_id, 3, '0', STR_PAD_LEFT) . '-' . str_pad($user_id, 4, '0', STR_PAD_LEFT);
                    
                    $query = "INSERT INTO certificates (user_id, course_id, certificate_number, completion_date) VALUES (?, ?, ?, NOW())";
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$user_id, $course_id, $certificate_number]);
                    
                    // Update enrollment
                    $query = "UPDATE enrollments SET certificate_issued = 1, status = 'completed' WHERE user_id = ? AND course_id = ?";
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$user_id, $course_id]);
                }
                
                echo json_encode(['success' => true]);
                break;
                
            default:
                echo json_encode(['success' => false, 'error' => 'Invalid action']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
?>