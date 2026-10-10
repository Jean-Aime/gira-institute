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
$b    = json_decode(file_get_contents('php://input'), true) ?? [];

$type = $_GET['type'] ?? 'chapter'; // 'chapter' | 'lesson'

// ── DELETE ────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if ($type === 'lesson') {
        $conn->prepare("DELETE FROM course_lessons WHERE id=?")->execute([$id]);
    } else {
        $conn->prepare("DELETE FROM course_lessons WHERE chapter_id=?")->execute([$id]);
        $conn->prepare("DELETE FROM course_chapters WHERE id=?")->execute([$id]);
    }
    echo json_encode(['ok'=>true]); exit;
}

// ── PUT — update ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $id = (int)($b['id'] ?? 0);
    if ($type === 'lesson') {
        $conn->prepare(
            "UPDATE course_lessons SET title=?,content=?,video_url=?,duration=?,updated_at=NOW() WHERE id=?"
        )->execute([$b['title'], $b['content']??'', $b['video_url']??null, $b['duration']??null, $id]);
    } else {
        $conn->prepare(
            "UPDATE course_chapters SET title=?,description=?,display_order=?,updated_at=NOW() WHERE id=?"
        )->execute([$b['title'], $b['description']??'', $b['display_order']??0, $id]);
    }
    echo json_encode(['ok'=>true]); exit;
}

// ── POST — create ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($type === 'lesson') {
        $chapter_id = (int)($b['chapter_id'] ?? 0);
        if (!$chapter_id) { http_response_code(400); echo json_encode(['error'=>'chapter_id required']); exit; }
        $stmt = $conn->prepare(
            "INSERT INTO course_lessons (chapter_id,title,content,video_url,duration) VALUES (?,?,?,?,?)"
        );
        $stmt->execute([$chapter_id, $b['title']??'New Lesson', $b['content']??'', $b['video_url']??null, $b['duration']??null]);
        echo json_encode(['id'=>(int)$conn->lastInsertId()]); exit;
    } else {
        $course_id = (int)($b['course_id'] ?? 0);
        if (!$course_id) { http_response_code(400); echo json_encode(['error'=>'course_id required']); exit; }
        // next chapter number
        $num = (int)$conn->prepare("SELECT COALESCE(MAX(chapter_number),0)+1 FROM course_chapters WHERE course_id=?")
                         ->execute([$course_id]) ? $conn->prepare("SELECT COALESCE(MAX(chapter_number),0)+1 FROM course_chapters WHERE course_id=?") : 1;
        $numStmt = $conn->prepare("SELECT COALESCE(MAX(chapter_number),0)+1 FROM course_chapters WHERE course_id=?");
        $numStmt->execute([$course_id]);
        $num = (int)$numStmt->fetchColumn();

        $stmt = $conn->prepare(
            "INSERT INTO course_chapters (course_id,chapter_number,title,description,display_order,is_active)
             VALUES (?,?,?,?,?,1)"
        );
        $stmt->execute([$course_id, $num, $b['title']??'New Chapter', $b['description']??'', $num]);
        echo json_encode(['id'=>(int)$conn->lastInsertId()]); exit;
    }
}

// ── GET — chapters + lessons for a course ─────────────────────────────────────
$course_id = (int)($_GET['course_id'] ?? 0);
if (!$course_id) { http_response_code(400); echo json_encode(['error'=>'course_id required']); exit; }

// Also return course meta + categories
$course = $conn->prepare(
    "SELECT c.*,sc.name AS category_name FROM courses c
     LEFT JOIN service_categories sc ON c.category_id=sc.id WHERE c.id=?"
);
$course->execute([$course_id]);
$courseRow = $course->fetch(PDO::FETCH_ASSOC);
if (!$courseRow) { http_response_code(404); echo json_encode(['error'=>'Not found']); exit; }

$chapStmt = $conn->prepare(
    "SELECT * FROM course_chapters WHERE course_id=? ORDER BY display_order,chapter_number"
);
$chapStmt->execute([$course_id]);
$chapters = $chapStmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($chapters as &$ch) {
    $lesStmt = $conn->prepare("SELECT * FROM course_lessons WHERE chapter_id=? ORDER BY created_at,id");
    $lesStmt->execute([$ch['id']]);
    $ch['lessons'] = $lesStmt->fetchAll(PDO::FETCH_ASSOC);
}
unset($ch);

$cats = $conn->query("SELECT id,name FROM service_categories WHERE is_active=1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['course'=>$courseRow, 'chapters'=>$chapters, 'categories'=>$cats]);
