<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $input = json_decode(file_get_contents('php://input'), true);
    $doc_id = $input['doc_id'] ?? null;
    
    if ($doc_id) {
        $database = new Database();
        $db = $database->getConnection();
        
        $stmt = $db->prepare("
            UPDATE shared_documents 
            SET is_downloaded = 1, downloaded_at = NOW() 
            WHERE id = ? AND student_id = ?
        ");
        $stmt->execute([$doc_id, $_SESSION['user_id']]);
        
        echo json_encode(['success' => true]);
    }
}
?>