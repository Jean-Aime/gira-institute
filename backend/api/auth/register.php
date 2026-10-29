<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/cors.php';
cors('POST');

require_once __DIR__ . '/../../includes/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Registration creates a session for the new account — same guard as login.
require_once __DIR__ . '/../../includes/origin-guard.php';
reject_untrusted_origin();

require_once __DIR__ . '/../../config/database.php';

$input            = json_decode(file_get_contents('php://input'), true);
$full_name        = trim($input['full_name']        ?? '');
$email            = trim($input['email']            ?? '');
$password         = trim($input['password']         ?? '');
$confirm_password = trim($input['confirm_password'] ?? '');

if (!$full_name || !$email || !$password || !$confirm_password) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit;
}

if ($password !== $confirm_password) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
    exit;
}

if (strlen($password) < 8) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
    exit;
}

$database = new Database();
$conn     = $database->getConnection();

if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

$stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'Email already registered']);
    exit;
}

$username        = strtolower(str_replace(' ', '', $full_name)) . rand(100, 999);
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "INSERT INTO users (full_name, email, username, password, role, is_active, created_at)
     VALUES (?, ?, ?, ?, 'student', 1, NOW())"
);
$stmt->execute([$full_name, $email, $username, $hashed_password]);
$user_id = (int)$conn->lastInsertId();

session_regenerate_id(true);
$_SESSION['user_id']   = $user_id;
$_SESSION['email']     = $email;
$_SESSION['full_name'] = $full_name;
$_SESSION['role']      = 'student';

// Fresh account, fresh token (see login.php).
$csrf_token = gira_csrf_rotate();

echo json_encode([
    'success' => true,
    'csrf_token' => $csrf_token,
    'user' => [
        'id'        => $user_id,
        'full_name' => $full_name,
        'email'     => $email,
        'role'      => 'student',
    ],
]);
?>
