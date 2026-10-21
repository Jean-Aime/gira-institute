<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/cors.php';
cors('POST, OPTIONS');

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

// Enrolling creates an order and an enrolment — same-origin submissions only.
require_once __DIR__ . '/../../includes/origin-guard.php';
reject_untrusted_origin();

$body           = json_decode(file_get_contents('php://input'), true);
$course_id      = (int)($body['course_id']      ?? 0);
$payment_method = trim($body['payment_method']  ?? '');

if (!$course_id || !$payment_method) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing course_id or payment_method']);
    exit;
}

// Only the manual methods are live: Mobile Money and Bank Transfer. Card
// payments are not available, so reject anything else rather than storing a
// method the buyer cannot actually use.
if (!in_array($payment_method, ['mobile_money', 'bank_transfer'], true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Please choose Mobile Money or Bank Transfer.']);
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

    // The live `orders` table stores the reference in `invoice_number` (there is
    // no `order_number` column — see docs/ audit note U1). Generate a readable
    // reference and store it there, exactly like legacy checkout.php does.
    $order_number = 'ORD-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

    $stmt = $db->prepare("INSERT INTO orders (user_id, course_id, amount, payment_method, payment_status, invoice_number)
                          VALUES (?, ?, ?, ?, 'pending', ?)");
    $stmt->execute([$uid, $course_id, $course['price'], $payment_method, $order_number]);

    // Enrolment starts as `pending` so the course player stays gated until a
    // manager confirms the manual payment (manager/orders.php flips it to
    // `active`). The `pending` enum member is added by
    // backend/migrations/002_enrollments_pending_status.sql.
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
