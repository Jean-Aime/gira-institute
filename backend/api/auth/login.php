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

// Login establishes a session, so refuse cross-site submissions outright.
require_once __DIR__ . '/../../includes/origin-guard.php';
reject_untrusted_origin();

// Brute-force throttle: refuse the identity before checking its password.
require_once __DIR__ . '/../../includes/login-throttle.php';

require_once __DIR__ . '/../../config/database.php';

$input    = json_decode(file_get_contents('php://input'), true);
$email    = trim($input['email']    ?? '');
$password = trim($input['password'] ?? '');

if (!$email || !$password) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Email and password are required']);
    exit;
}

login_throttle_check($email);

$database = new Database();
$conn     = $database->getConnection();

if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

$stmt = $conn->prepare('SELECT id, full_name, email, password, role FROM users WHERE email = ? AND is_active = 1');
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user['password'])) {
    login_throttle_fail($email);
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
    exit;
}

login_throttle_success($email);

// Upgrade legacy hashes to the current default algorithm in place.
if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
    $conn->prepare('UPDATE users SET password = ? WHERE id = ?')
         ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
}

session_regenerate_id(true);
$_SESSION['user_id']   = $user['id'];
$_SESSION['email']     = $user['email'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['role']      = $user['role'] ?? 'student';

// New privilege level, new token: a token obtained while signed out must not
// keep working once this session is authenticated.
$csrf_token = gira_csrf_rotate();

echo json_encode([
    'success' => true,
    'csrf_token' => $csrf_token,
    'user' => [
        'id'        => (int)$user['id'],
        'full_name' => $user['full_name'],
        'email'     => $user['email'],
        'role'      => $user['role'] ?? 'student',
    ],
]);
?>
