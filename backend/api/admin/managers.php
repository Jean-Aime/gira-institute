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

// DELETE — remove manager role
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    $conn->prepare("DELETE FROM managers WHERE user_id=?")->execute([$id]);
    $conn->prepare("UPDATE users SET role='student' WHERE id=?")->execute([$id]);
    echo json_encode(['ok'=>true]); exit;
}

// PUT — update permissions
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $b  = json_decode(file_get_contents('php://input'), true);
    $id = (int)($b['user_id'] ?? 0);
    $perms = json_encode($b['permissions'] ?? []);
    $conn->prepare("UPDATE managers SET permissions=?, updated_at=NOW() WHERE user_id=?")->execute([$perms, $id]);
    echo json_encode(['ok'=>true]); exit;
}

// POST — add manager
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b        = json_decode(file_get_contents('php://input'), true);
    $name     = trim($b['full_name'] ?? '');
    $email    = trim($b['email'] ?? '');
    $password = $b['password'] ?? '';
    $perms    = json_encode($b['permissions'] ?? []);

    if (!$name || !$email || !$password) {
        http_response_code(400); echo json_encode(['error'=>'Name, email and password required']); exit;
    }

    $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) { http_response_code(409); echo json_encode(['error'=>'Email already exists']); exit; }

    $username = strtolower(str_replace(' ', '', $name)) . rand(100,999);
    $hash     = password_hash($password, PASSWORD_DEFAULT);
    $conn->prepare("INSERT INTO users (full_name,email,username,password,role,is_active,email_verified) VALUES (?,?,?,?,'manager',1,1)")
         ->execute([$name,$email,$username,$hash]);
    $uid = (int)$conn->lastInsertId();
    $conn->prepare("INSERT INTO managers (user_id,permissions,created_by) VALUES (?,?,?)")
         ->execute([$uid,$perms,$_SESSION['user_id']]);
    echo json_encode(['id'=>$uid]); exit;
}

// GET
$stmt = $conn->prepare(
    "SELECT u.id, u.full_name, u.email, u.created_at, m.permissions, m.created_at as manager_since
     FROM users u LEFT JOIN managers m ON u.id=m.user_id
     WHERE u.role='manager' ORDER BY u.created_at DESC"
);
$stmt->execute();
echo json_encode(['managers' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
