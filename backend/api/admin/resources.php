<?php
require_once '../../includes/session.php';
apiRequireRole(['admin']);
require_once '../../config/database.php';
header('Content-Type: application/json');

$conn = (new Database())->getConnection();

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
    $stmt = $conn->query("SELECT sr.*, u.full_name as shared_by_name FROM shared_resources sr LEFT JOIN users u ON sr.shared_by = u.id ORDER BY sr.created_at DESC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $total   = count($rows);
    $pending = count(array_filter($rows, fn($r) => !$r['is_approved']));
    echo json_encode(['resources' => $rows, 'total' => $total, 'pending' => $pending]);

} elseif ($method === 'POST') {
    // Admin uploads a resource
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $file_path = ''; $file_type = '';
    require_once __DIR__ . '/../../includes/upload.php';
    $saved = gira_store_upload(
        $_FILES['file'] ?? [],
        '../../uploads/resources/',
        ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip', 'rar', 'mp4', 'webm', 'mp3', 'jpg', 'jpeg', 'png'],
        'resource'
    );
    if ($saved !== null) {
        $file_path = 'uploads/resources/' . $saved;
        $file_type = strtolower((string)pathinfo($saved, PATHINFO_EXTENSION));
    }
    $stmt = $conn->prepare("INSERT INTO shared_resources (title,description,file_path,file_type,shared_by,shared_by_role,is_approved) VALUES (?,?,?,?,?,'admin',1)");
    $stmt->execute([$title, $description, $file_path, $file_type, $_SESSION['user_id']]);
    echo json_encode(['id' => (int)$conn->lastInsertId()]);

} elseif ($method === 'PUT') {
    $d  = json_decode(file_get_contents('php://input'), true);
    $id = (int)($d['id'] ?? 0);
    // approve toggle
    $stmt = $conn->prepare("UPDATE shared_resources SET is_approved=? WHERE id=?");
    $stmt->execute([$d['is_approved'], $id]);
    echo json_encode(['ok' => true]);

} elseif ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    $conn->prepare("DELETE FROM shared_resources WHERE id=?")->execute([$id]);
    echo json_encode(['ok' => true]);
}
