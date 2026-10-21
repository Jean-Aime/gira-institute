<?php
require_once '../../includes/session.php';
apiRequireRole(['admin']);
require_once '../../config/database.php';
header('Content-Type: application/json');

$db       = (new Database())->getConnection();
$admin_id = (int)$_SESSION['user_id'];

foreach ([
    "CREATE TABLE IF NOT EXISTS chat_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        receiver_id INT NOT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS chat_conversations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        admin_id INT NOT NULL,
        last_message_id INT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_conv (student_id, admin_id)
    )"
] as $sql) { try { $db->exec($sql); } catch (PDOException $e) {} }

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

    if ($student_id) {
        // Messages for a specific conversation
        $stmt = $db->prepare("SELECT cm.*, u.full_name as sender_name
            FROM chat_messages cm JOIN users u ON cm.sender_id = u.id
            WHERE (cm.sender_id=? AND cm.receiver_id=?) OR (cm.sender_id=? AND cm.receiver_id=?)
            ORDER BY cm.created_at ASC");
        $stmt->execute([$admin_id, $student_id, $student_id, $admin_id]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Mark as read
        $db->prepare("UPDATE chat_messages SET is_read=1 WHERE receiver_id=? AND sender_id=?")
           ->execute([$admin_id, $student_id]);

        echo json_encode(['messages' => $messages]);
    } else {
        // Conversations list
        $stmt = $db->prepare("SELECT cc.*, u.full_name as student_name, u.email,
            (SELECT COUNT(*) FROM chat_messages WHERE sender_id=cc.student_id AND receiver_id=? AND is_read=0) as unread
            FROM chat_conversations cc JOIN users u ON cc.student_id=u.id
            WHERE cc.admin_id=? ORDER BY cc.updated_at DESC");
        $stmt->execute([$admin_id, $admin_id]);
        echo json_encode(['conversations' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

} elseif ($method === 'POST') {
    $d          = json_decode(file_get_contents('php://input'), true);
    $student_id = (int)($d['student_id'] ?? 0);
    $message    = trim($d['message'] ?? '');
    if (!$student_id || !$message) { http_response_code(400); echo json_encode(['error' => 'Invalid']); exit; }

    $db->prepare("INSERT INTO chat_messages (sender_id,receiver_id,message) VALUES (?,?,?)")
       ->execute([$admin_id, $student_id, $message]);
    $mid = (int)$db->lastInsertId();

    $db->prepare("INSERT INTO chat_conversations (student_id,admin_id,last_message_id) VALUES (?,?,?)
        ON DUPLICATE KEY UPDATE last_message_id=?, updated_at=NOW()")
       ->execute([$student_id, $admin_id, $mid, $mid]);

    echo json_encode(['id' => $mid]);
}
