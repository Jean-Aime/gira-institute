<?php
require_once '../../includes/session.php';
apiRequireRole(['student']);
require_once '../../config/database.php';
header('Content-Type: application/json');

$conn    = (new Database())->getConnection();
$user_id = (int)$_SESSION['user_id'];

$conn->exec("CREATE TABLE IF NOT EXISTS shared_resources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    file_path VARCHAR(500),
    file_type VARCHAR(50),
    shared_by INT NOT NULL,
    shared_by_role ENUM('admin','student') NOT NULL,
    is_approved TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $conn->prepare("SELECT sr.*, u.full_name as shared_by_name FROM shared_resources sr LEFT JOIN users u ON sr.shared_by = u.id WHERE sr.is_approved=1 OR (sr.shared_by=? AND sr.shared_by_role='student') ORDER BY sr.created_at DESC");
    $stmt->execute([$user_id]);
    echo json_encode(['resources' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);

} elseif ($method === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $file_path = ''; $file_type = '';
    if (isset($_FILES['file']) && $_FILES['file']['error'] === 0) {
        $dir = '../../uploads/resources/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $ext      = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        $filename = 'student_resource_' . time() . '_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['file']['tmp_name'], $dir . $filename);
        $file_path = 'uploads/resources/' . $filename;
        $file_type = $ext;
    }
    $stmt = $conn->prepare("INSERT INTO shared_resources (title,description,file_path,file_type,shared_by,shared_by_role,is_approved) VALUES (?,?,?,?,?,'student',0)");
    $stmt->execute([$title, $description, $file_path, $file_type, $user_id]);
    echo json_encode(['id' => (int)$conn->lastInsertId(), 'message' => 'Submitted for approval']);
}
