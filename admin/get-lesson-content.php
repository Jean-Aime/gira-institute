<?php
require_once '../includes/session.php';
require_once '../config/database.php';
checkAdmin();

$database = new Database();
$conn = $database->getConnection();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$type = isset($_GET['type']) ? $_GET['type'] : '';

if (!$id || !$type) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    exit();
}

try {
    if ($type === 'lesson') {
        $query = "SELECT cs.title, cs.content, cl.video_url 
                  FROM course_subheaders cs 
                  LEFT JOIN course_lessons cl ON cs.id = cl.chapter_id 
                  WHERE cs.id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'title' => $result['title'],
                'content' => $result['content'],
                'video_url' => $result['video_url']
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Lesson not found']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid type']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>