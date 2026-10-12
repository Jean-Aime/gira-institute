<?php
require_once '../../includes/session.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
if (!in_array($_SESSION['role']??'', ['admin','manager'])) { http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }

$db   = new Database();
$conn = $db->getConnection();

$conn->exec("CREATE TABLE IF NOT EXISTS advertisement_banners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    subtitle TEXT,
    image_path VARCHAR(500),
    link_url VARCHAR(500),
    is_active TINYINT(1) DEFAULT 1,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    $conn->prepare("DELETE FROM advertisement_banners WHERE id=?")->execute([$id]);
    echo json_encode(['ok'=>true]); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $b  = json_decode(file_get_contents('php://input'), true);
    $id = (int)($b['id'] ?? 0);
    $conn->prepare(
        "UPDATE advertisement_banners SET title=?,subtitle=?,link_url=?,is_active=? WHERE id=?"
    )->execute([$b['title'],$b['subtitle']??'',$b['link_url']??'',(int)($b['is_active']??1),$id]);
    echo json_encode(['ok'=>true]); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title    = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $link     = trim($_POST['link_url'] ?? '');
    $active   = (int)($_POST['is_active'] ?? 1);

    $image = '';
    if (!empty($_FILES['banner_image']['tmp_name'])) {
        $dir = '../../uploads/banners/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $ext  = pathinfo($_FILES['banner_image']['name'], PATHINFO_EXTENSION);
        $name = 'banner_'.time().'_'.uniqid().'.'.$ext;
        if (move_uploaded_file($_FILES['banner_image']['tmp_name'], $dir.$name))
            $image = 'uploads/banners/'.$name;
    }

    $conn->prepare(
        "INSERT INTO advertisement_banners (title,subtitle,image_path,link_url,is_active) VALUES (?,?,?,?,?)"
    )->execute([$title,$subtitle,$image,$link,$active]);
    echo json_encode(['id'=>(int)$conn->lastInsertId()]); exit;
}

// GET
$stmt = $conn->prepare("SELECT * FROM advertisement_banners ORDER BY created_at DESC");
$stmt->execute();
echo json_encode(['banners' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
