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

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    $conn->prepare("DELETE FROM publications WHERE id=?")->execute([$id]);
    echo json_encode(['ok'=>true]); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $b  = json_decode(file_get_contents('php://input'), true);
    $id = (int)($b['id'] ?? 0);
    $conn->prepare(
        "UPDATE publications SET title=?,excerpt=?,content=?,category=?,author=?,is_published=?,is_featured=? WHERE id=?"
    )->execute([$b['title'],$b['excerpt']??'',$b['content']??'',$b['category']??'blog',$b['author']??'GIRA Team',(int)($b['is_published']??1),(int)($b['is_featured']??0),$id]);
    echo json_encode(['ok'=>true]); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // multipart — image upload
    $title      = trim($_POST['title'] ?? '');
    $excerpt    = trim($_POST['excerpt'] ?? '');
    $content    = trim($_POST['content'] ?? '');
    $category   = $_POST['category'] ?? 'blog';
    $author     = trim($_POST['author'] ?? '') ?: 'GIRA Team';
    $published  = (int)($_POST['is_published'] ?? 1);
    $featured   = (int)($_POST['is_featured'] ?? 0);

    $image = '';
    if (!empty($_FILES['featured_image']['tmp_name'])) {
        $dir = '../../uploads/publications/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $ext  = pathinfo($_FILES['featured_image']['name'], PATHINFO_EXTENSION);
        $name = 'pub_'.time().'_'.uniqid().'.'.$ext;
        if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $dir.$name))
            $image = 'uploads/publications/'.$name;
    }

    $conn->prepare(
        "INSERT INTO publications (title,excerpt,content,featured_image,category,author,is_published,is_featured) VALUES (?,?,?,?,?,?,?,?)"
    )->execute([$title,$excerpt,$content,$image,$category,$author,$published,$featured]);
    echo json_encode(['id'=>(int)$conn->lastInsertId()]); exit;
}

// GET
$search = trim($_GET['search'] ?? '');
$where  = $search ? "WHERE title LIKE ? OR category LIKE ?" : '';
$params = $search ? ["%$search%","%$search%"] : [];
$stmt   = $conn->prepare("SELECT id,title,excerpt,category,author,is_published,is_featured,featured_image,created_at FROM publications $where ORDER BY created_at DESC");
$stmt->execute($params);
echo json_encode(['publications' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
