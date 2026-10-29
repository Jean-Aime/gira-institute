<?php
require_once '../includes/session.php';
require_once '../config/database.php';

// Reject a write that did not come from a page of this application.
gira_csrf_require();
checkAdmin();

$database = new Database();
$conn = $database->getConnection();

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Create table if not exists
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS service_resources (
        id INT AUTO_INCREMENT PRIMARY KEY,
        service_request_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        file_path VARCHAR(500),
        file_type VARCHAR(50),
        shared_by INT NOT NULL,
        shared_by_role ENUM('admin','student') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    // Table creation failed
}

// Handle admin resource sharing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!gira_csrf_is_valid(gira_csrf_submitted_token())) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid request']);
        exit();
    }
    
    header('Content-Type: application/json');
    
    try {
        if ($_POST['action'] === 'share_admin_resource') {
            $service_request_id = intval($_POST['service_request_id']);
            $title = trim($_POST['title']);
            $description = trim($_POST['description']);
            
            // Verify the service request exists
            $query = "SELECT * FROM service_requests WHERE id = ?";
            $stmt = $conn->prepare($query);
            $stmt->execute([$service_request_id]);
            $service_request = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$service_request) {
                echo json_encode(['success' => false, 'error' => 'Service request not found']);
                exit();
            }
            
            // Handle file upload
            $file_path = '';
            $file_type = '';
            if (isset($_FILES['resource_file']) && $_FILES['resource_file']['error'] === 0) {
                $upload_dir = '../uploads/service_resources/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = pathinfo($_FILES['resource_file']['name'], PATHINFO_EXTENSION);
                $filename = 'admin_resource_' . $service_request_id . '_' . time() . '_' . uniqid() . '.' . $file_extension;
                $file_path = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['resource_file']['tmp_name'], $file_path)) {
                    $file_path = 'uploads/service_resources/' . $filename;
                    $file_type = $file_extension;
                } else {
                    echo json_encode(['success' => false, 'error' => 'Failed to upload file']);
                    exit();
                }
            }
            
            $query = "INSERT INTO service_resources (service_request_id, title, description, file_path, file_type, shared_by, shared_by_role) VALUES (?, ?, ?, ?, ?, ?, 'admin')";
            $stmt = $conn->prepare($query);
            $stmt->execute([$service_request_id, $title, $description, $file_path, $file_type, $_SESSION['user_id']]);
            
            echo json_encode(['success' => true, 'message' => 'Resource shared successfully with student']);
            exit();
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit();
    }
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed']);
?>