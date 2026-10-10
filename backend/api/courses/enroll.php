<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once '../../config/database.php';
require_once '../../includes/session.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$body           = json_decode(file_get_contents('php://input'), true);
$course_id      = (int)($body['course_id']      ?? 0);
$payment_method = trim($body['payment_method']  ?? '');

if (!$course_id || !$payment_method) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing course_id or payment_method']);
    exit;
}

$uid = getUserId();
$db  = (new Database())->getConnection();

// Verify course exists
$stmt = $db->prepare("SELECT id, title, price FROM courses WHERE id = ? AND is_active = 1");
$stmt->execute([$course_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$course) {
    http_response_code(404);
    echo json_encode(['error' => 'Course not found']);
    exit;
}

// Already enrolled?
$stmt = $db->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->execute([$uid, $course_id]);
if ($stmt->fetch()) {
    echo json_encode(['success' => true, 'already_enrolled' => true]);
    exit;
}

try {
    $db->beginTransaction();

    $order_number = 'ORD-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

    $stmt = $db->prepare("INSERT INTO orders (user_id, course_id, amount, payment_method, payment_status, order_number)
                          VALUES (?, ?, ?, ?, 'pending', ?)");
    $stmt->execute([$uid, $course_id, $course['price'], $payment_method, $order_number]);

    $stmt = $db->prepare("INSERT INTO enrollments (user_id, course_id, enrollment_date, status)
                          VALUES (?, ?, NOW(), 'pending')");
    $stmt->execute([$uid, $course_id]);

    $db->commit();

    echo json_encode([
        'success'      => true,
        'order_number' => $order_number,
        'course_title' => $course['title'],
    ]);
} catch (Exception $e) {
    $db->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Failed to process enrollment']);
}
