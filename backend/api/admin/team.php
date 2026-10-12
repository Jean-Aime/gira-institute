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
if ($_SESSION['role'] !== 'admin') { http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }

$db   = new Database();
$conn = $db->getConnection();

$conn->exec("CREATE TABLE IF NOT EXISTS team_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    position VARCHAR(255) NOT NULL,
    bio TEXT,
    image_url VARCHAR(500),
    linkedin_url VARCHAR(500),
    email VARCHAR(255),
    phone VARCHAR(50),
    is_active TINYINT(1) DEFAULT 1,
    is_future TINYINT(1) DEFAULT 0,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    $conn->prepare("DELETE FROM team_members WHERE id=?")->execute([$id]);
    echo json_encode(['ok'=>true]); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $b  = json_decode(file_get_contents('php://input'), true);
    $id = (int)($b['id'] ?? 0);
    $conn->prepare(
        "UPDATE team_members SET name=?,position=?,bio=?,email=?,phone=?,linkedin_url=?,display_order=?,is_active=?,is_future=? WHERE id=?"
    )->execute([$b['name'],$b['position'],$b['bio']??'',$b['email']??'',$b['phone']??'',$b['linkedin_url']??'',(int)($b['display_order']??0),(int)($b['is_active']??1),(int)($b['is_future']??0),$id]);
    echo json_encode(['ok'=>true]); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $bio      = trim($_POST['bio'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $linkedin = trim($_POST['linkedin_url'] ?? '');
    $order    = (int)($_POST['display_order'] ?? 0);
    $future   = (int)($_POST['is_future'] ?? 0);

    $image = '';
    if (!empty($_FILES['profile_image']['tmp_name'])) {
        $dir = '../../uploads/team/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $ext  = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
        $name2 = uniqid().'.'.$ext;
        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $dir.$name2))
            $image = 'uploads/team/'.$name2;
    }

    $conn->prepare(
        "INSERT INTO team_members (name,position,bio,email,phone,linkedin_url,image_url,display_order,is_future) VALUES (?,?,?,?,?,?,?,?,?)"
    )->execute([$name,$position,$bio,$email,$phone,$linkedin,$image,$order,$future]);
    echo json_encode(['id'=>(int)$conn->lastInsertId()]); exit;
}

// GET
$stmt = $conn->prepare("SELECT * FROM team_members ORDER BY is_future, display_order, name");
$stmt->execute();
echo json_encode(['members' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
