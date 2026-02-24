<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$database = new Database();
$db = $database->getConnection();

$action = $_GET['action'] ?? '';
$courseId = $_GET['course_id'] ?? 0;

switch ($action) {
    case 'structure':
        echo json_encode(getStructure($db, $courseId));
        break;
    
    case 'content':
        $type = $_GET['type'] ?? '';
        $id = $_GET['id'] ?? 0;
        echo json_encode(getContent($db, $type, $id));
        break;
    
    default:
        echo json_encode(['error' => 'Invalid action']);
}

function getStructure($db, $courseId) {
    $structure = ['chapters' => [], 'headers' => []];
    
    // Get chapters
    $stmt = $db->prepare("SELECT * FROM course_chapters WHERE course_id = ? ORDER BY chapter_number");
    $stmt->execute([$courseId]);
    $structure['chapters'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get headers
    $stmt = $db->prepare("SELECT * FROM course_headers WHERE course_id = ? ORDER BY display_order");
    $stmt->execute([$courseId]);
    $structure['headers'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return $structure;
}

function getContent($db, $type, $id) {
    $table = $type === 'chapter' ? 'course_chapters' : 'course_headers';
    
    $stmt = $db->prepare("SELECT * FROM $table WHERE id = ?");
    $stmt->execute([$id]);
    $content = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $content ?: ['error' => 'Content not found'];
}
?>