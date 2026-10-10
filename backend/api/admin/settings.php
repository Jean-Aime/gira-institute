<?php
require_once '../../includes/session.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit; }

$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['admin', 'manager'])) {
    http_response_code(403); echo json_encode(['error' => 'Forbidden']); exit;
}

$db   = new Database();
$conn = $db->getConnection();
$uid  = (int)$_SESSION['user_id'];

// POST — update profile or change password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b      = json_decode(file_get_contents('php://input'), true);
    $action = $b['action'] ?? '';

    if ($action === 'profile') {
        $name  = trim($b['full_name'] ?? '');
        $email = trim($b['email'] ?? '');
        if (!$name || !$email) { http_response_code(400); echo json_encode(['error' => 'Name and email required']); exit; }

        // check email not taken by another user
        $chk = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $chk->execute([$email, $uid]);
        if ($chk->fetch()) { http_response_code(409); echo json_encode(['error' => 'Email already in use']); exit; }

        $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?")->execute([$name, $email, $uid]);
        $_SESSION['full_name'] = $name;
        $_SESSION['email']     = $email;
        echo json_encode(['ok' => true, 'full_name' => $name, 'email' => $email]);
        exit;
    }

    if ($action === 'password') {
        $current = $b['current_password'] ?? '';
        $new     = $b['new_password']     ?? '';
        if (strlen($new) < 6) { http_response_code(400); echo json_encode(['error' => 'Password must be at least 6 characters']); exit; }

        $row = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $row->execute([$uid]);
        $hash = $row->fetchColumn();
        if (!password_verify($current, $hash)) { http_response_code(401); echo json_encode(['error' => 'Current password is incorrect']); exit; }

        $conn->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(400); echo json_encode(['error' => 'Unknown action']); exit;
}

// GET — profile + system stats
$user = $conn->prepare("SELECT id, full_name, email, created_at FROM users WHERE id = ?");
$user->execute([$uid]);
$profile = $user->fetch(PDO::FETCH_ASSOC);

$stats = $conn->query(
    "SELECT
        (SELECT COUNT(*) FROM users WHERE user_type='client')  AS total_students,
        (SELECT COUNT(*) FROM courses)                          AS total_courses,
        (SELECT COUNT(*) FROM enrollments)                      AS total_enrollments,
        (SELECT COALESCE(SUM(amount),0) FROM orders WHERE payment_status='paid') AS total_revenue"
)->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'profile' => $profile,
    'stats'   => $stats,
    'server'  => [
        'php_version' => phpversion(),
        'server_time' => date('Y-m-d H:i:s'),
    ],
]);
