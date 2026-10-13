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

// ── DELETE — toggle is_active ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error'=>'Missing id']); exit; }
    $conn->prepare("UPDATE courses SET is_active = NOT is_active WHERE id=?")->execute([$id]);
    echo json_encode(['ok'=>true]); exit;
}

// ── PUT — update course ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // Support both JSON body and multipart/form-data (for image upload)
    $isMultipart = isset($_POST['id']);
    $b  = $isMultipart ? $_POST : json_decode(file_get_contents('php://input'), true);
    $id = (int)($b['id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error'=>'Missing id']); exit; }

    $imageSql = '';
    $imageVal = null;
    if ($isMultipart && isset($_FILES['course_image']) && $_FILES['course_image']['error'] === UPLOAD_ERR_OK) {
        $ext     = strtolower(pathinfo($_FILES['course_image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp','gif'];
        if (in_array($ext, $allowed)) {
            $uploadDir = __DIR__ . '/../../uploads/courses/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $filename  = 'course_' . $id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['course_image']['tmp_name'], $uploadDir . $filename)) {
                $imageSql = ', image_url=?';
                $imageVal = 'uploads/courses/' . $filename;
            }
        }
    }

    $params = [
        $b['title'], $b['description'], $b['detailed_description']??'',
        $b['category_id']??null, $b['price'], $b['duration'],
        $b['course_level'], $b['delivery_mode'],
        $b['prerequisites']??'', $b['target_audience']??'',
        $b['learning_objectives']??'',
    ];
    if ($imageVal) $params[] = $imageVal;
    $params[] = $id;

    $conn->prepare(
        "UPDATE courses SET title=?,description=?,detailed_description=?,category_id=?,
         price=?,duration=?,course_level=?,delivery_mode=?,prerequisites=?,
         target_audience=?,learning_objectives=?$imageSql,updated_at=NOW()
         WHERE id=?"
    )->execute($params);

    $row = $conn->prepare("SELECT image_url FROM courses WHERE id=?")->execute([$id])
        ? $conn->prepare("SELECT image_url FROM courses WHERE id=?") : null;
    if ($row) { $row->execute([$id]); $img = $row->fetchColumn(); }
    else $img = null;

    echo json_encode(['ok' => true, 'image_url' => $img ?? null]); exit;
}

// ── POST — create course ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b = json_decode(file_get_contents('php://input'), true);
    if (empty($b['title'])) { http_response_code(400); echo json_encode(['error'=>'Title required']); exit; }

    $stmt = $conn->prepare(
        "INSERT INTO courses (title,description,detailed_description,category_id,price,duration,
         course_level,delivery_mode,prerequisites,target_audience,learning_objectives,
         created_by,is_active)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,1)"
    );
    $stmt->execute([
        $b['title'], $b['description']??'', $b['detailed_description']??'',
        $b['category_id']??null, $b['price']??0, $b['duration']??'',
        $b['course_level']??'beginner', $b['delivery_mode']??'online',
        $b['prerequisites']??'', $b['target_audience']??'',
        $b['learning_objectives']??'', $_SESSION['user_id'],
    ]);
    echo json_encode(['id'=>(int)$conn->lastInsertId()]); exit;
}

// ── GET — list courses ────────────────────────────────────────────────────────
$search = trim($_GET['search'] ?? '');
$where  = $search ? "WHERE c.title LIKE ?" : '';
$params = $search ? ["%$search%"] : [];

$stmt = $conn->prepare(
    "SELECT c.id, c.title, c.price, c.duration, c.course_level, c.delivery_mode,
            c.is_active, c.created_at,
            sc.name AS category_name,
            COUNT(DISTINCT e.id) AS enrollments
     FROM courses c
     LEFT JOIN service_categories sc ON c.category_id = sc.id
     LEFT JOIN enrollments e ON c.id = e.course_id
     $where
     GROUP BY c.id
     ORDER BY c.created_at DESC"
);
$stmt->execute($params);
echo json_encode(['courses' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
