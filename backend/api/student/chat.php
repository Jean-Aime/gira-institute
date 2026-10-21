<?php
require_once '../../includes/session.php';
apiRequireRole(['student']);
require_once '../../config/database.php';
header('Content-Type: application/json');

$db         = (new Database())->getConnection();
$student_id = (int)$_SESSION['user_id'];

// Get admin id
$admin = $db->query("SELECT id FROM users WHERE role='admin' OR user_type='admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$admin_id = $admin ? (int)$admin['id'] : 1;

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    try {
        $stmt = $db->prepare("SELECT cm.*, u.full_name as sender_name
            FROM chat_messages cm JOIN users u ON cm.sender_id=u.id
            WHERE (cm.sender_id=? AND cm.receiver_id=?) OR (cm.sender_id=? AND cm.receiver_id=?)
            ORDER BY cm.created_at ASC");
        $stmt->execute([$student_id, $admin_id, $admin_id, $student_id]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { $messages = []; }

    // Mark admin messages as read
    try {
        $db->prepare("UPDATE chat_messages SET is_read=1 WHERE receiver_id=? AND sender_id=?")
           ->execute([$student_id, $admin_id]);
    } catch (PDOException $e) {}

    echo json_encode(['messages' => $messages, 'admin_id' => $admin_id]);

} elseif ($method === 'POST') {
    $d       = json_decode(file_get_contents('php://input'), true);
    $message = trim($d['message'] ?? '');
    if (!$message) { http_response_code(400); echo json_encode(['error' => 'Empty']); exit; }

    $db->prepare("INSERT INTO chat_messages (sender_id,receiver_id,message) VALUES (?,?,?)")
       ->execute([$student_id, $admin_id, $message]);
    $mid = (int)$db->lastInsertId();

    try {
        $db->prepare("INSERT INTO chat_conversations (student_id,admin_id,last_message_id) VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE last_message_id=?, updated_at=NOW()")
           ->execute([$student_id, $admin_id, $mid, $mid]);
    } catch (PDOException $e) {}

    echo json_encode(['id' => $mid]);
}
