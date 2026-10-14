<?php
require_once '../../includes/session.php';
checkStudent();
require_once '../../config/database.php';
header('Content-Type: application/json');

$conn    = (new Database())->getConnection();
$user_id = (int)$_SESSION['user_id'];
$id      = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT o.*, u.full_name, u.email, u.phone, c.title as course_title
    FROM orders o JOIN users u ON o.user_id=u.id LEFT JOIN courses c ON o.course_id=c.id
    WHERE o.id=? AND o.user_id=?");
$stmt->execute([$id, $user_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) { http_response_code(404); echo json_encode(['error' => 'Not found']); exit; }
echo json_encode(['order' => $order]);
