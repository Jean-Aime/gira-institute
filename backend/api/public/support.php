<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/../../config/database.php';
$conn = (new Database())->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['error' => 'Method not allowed']); exit;
}

$body = json_decode(file_get_contents('php://input'), true);

$type    = trim($body['type']    ?? '');
$name    = trim($body['name']    ?? '');
$email   = trim($body['email']   ?? '');
$subject = trim($body['subject'] ?? '');
$details = trim($body['message'] ?? '');

if (!in_array($type, ['student', 'technical'], true)) {
    http_response_code(400); echo json_encode(['error' => 'Invalid support type']); exit;
}
if (!$name || !$email || !$details) {
    http_response_code(400); echo json_encode(['error' => 'All fields are required']); exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400); echo json_encode(['error' => 'Invalid email address']); exit;
}

$prefix  = $type === 'student' ? '[Student Support]' : '[Technical Support]';
$subject = $prefix . ' ' . ($subject !== '' ? $subject : 'Support request from ' . $name);

try {
    // Reuses the existing contact_messages inbox monitored in the admin portal — no schema change.
    $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?,?,?,?)");
    $stmt->execute([$name, $email, mb_substr($subject, 0, 500), $details]);
    echo json_encode(['success' => true, 'id' => (int)$conn->lastInsertId()]);
} catch (PDOException $e) {
    error_log('Support ticket error: ' . $e->getMessage());
    http_response_code(500); echo json_encode(['error' => 'Failed to submit support request']);
}
