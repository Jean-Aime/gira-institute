<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

if ($is_admin) {
    // Get new messages for admin
    $query = "SELECT COUNT(*) as count FROM chat_messages 
              WHERE receiver_id = ? AND is_read = 0";
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode(['new_messages' => $result['count']]);
} else {
    // Get admin ID
    $query = "SELECT id FROM users WHERE user_type = 'admin' OR role = 'admin' LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    $admin_id = $admin ? $admin['id'] : 1;
    
    // Get new messages for student
    $query = "SELECT COUNT(*) as count FROM chat_messages 
              WHERE sender_id = ? AND receiver_id = ? AND is_read = 0";
    $stmt = $db->prepare($query);
    $stmt->execute([$admin_id, $user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode(['new_messages' => $result['count']]);
}
?>