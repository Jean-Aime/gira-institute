<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once '../../config/database.php';
require_once '../../includes/session.php';

if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error' => 'Unauthenticated']); exit; }

$uid = getUserId();
$db  = (new Database())->getConnection();

/* ── GET ─────────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $db->prepare("SELECT id, full_name, email, phone, address, bio, created_at FROM users WHERE id = ?");
    $stmt->execute([$uid]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Stats
    $stmt = $db->prepare("SELECT
        COUNT(*) AS total_courses,
        SUM(status='completed') AS completed_courses,
        SUM(status='active') AS active_courses,
        ROUND(AVG(progress_percentage)) AS avg_progress
      FROM enrollments WHERE user_id = ?");
    $stmt->execute([$uid]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) AS total_spent FROM orders WHERE user_id = ? AND payment_status='paid'");
    $stmt->execute([$uid]);
    $spent = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND status='completed' AND certificate_issued=1");
    $stmt->execute([$uid]);
    $certs = $stmt->fetchColumn();

    // Recent activity
    $stmt = $db->prepare("SELECT 'course' AS type, c.title AS item, e.last_accessed AS at
        FROM enrollments e JOIN courses c ON c.id=e.course_id
        WHERE e.user_id=? AND e.last_accessed IS NOT NULL
        UNION ALL
        SELECT 'order', COALESCE(c.title,'Service'), o.order_date
        FROM orders o LEFT JOIN courses c ON c.id=o.course_id
        WHERE o.user_id=?
        ORDER BY at DESC LIMIT 6");
    $stmt->execute([$uid, $uid]);
    $activity = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'user'     => $user,
        'stats'    => array_merge($stats, ['total_spent' => (float)$spent, 'certificates' => (int)$certs]),
        'activity' => $activity,
    ]);
    exit;
}

/* ── POST ────────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body   = json_decode(file_get_contents('php://input'), true);
    $action = $body['action'] ?? 'update_profile';

    if ($action === 'update_profile') {
        $full_name = trim($body['full_name'] ?? '');
        $email     = trim($body['email']     ?? '');
        $phone     = trim($body['phone']     ?? '');
        $address   = trim($body['address']   ?? '');
        $bio       = trim($body['bio']       ?? '');

        if (!$full_name || !$email) { http_response_code(400); echo json_encode(['error' => 'Name and email are required']); exit; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { http_response_code(400); echo json_encode(['error' => 'Invalid email address']); exit; }

        // Duplicate email check
        $stmt = $db->prepare("SELECT id FROM users WHERE email=? AND id!=?");
        $stmt->execute([$email, $uid]);
        if ($stmt->fetch()) { http_response_code(409); echo json_encode(['error' => 'Email already in use']); exit; }

        $stmt = $db->prepare("UPDATE users SET full_name=?, email=?, phone=?, address=?, bio=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([$full_name, $email, $phone, $address, $bio, $uid]);

        $_SESSION['full_name'] = $full_name;
        echo json_encode(['success' => true, 'full_name' => $full_name]);
        exit;
    }

    if ($action === 'change_password') {
        $current  = $body['current_password']  ?? '';
        $new_pw   = $body['new_password']      ?? '';
        $confirm  = $body['confirm_password']  ?? '';

        if (!$current || !$new_pw || !$confirm) { http_response_code(400); echo json_encode(['error' => 'All password fields are required']); exit; }
        if ($new_pw !== $confirm) { http_response_code(400); echo json_encode(['error' => 'New passwords do not match']); exit; }
        if (strlen($new_pw) < 6)  { http_response_code(400); echo json_encode(['error' => 'Password must be at least 6 characters']); exit; }

        $stmt = $db->prepare("SELECT password FROM users WHERE id=?");
        $stmt->execute([$uid]);
        $hash = $stmt->fetchColumn();

        if (!password_verify($current, $hash)) { http_response_code(400); echo json_encode(['error' => 'Current password is incorrect']); exit; }

        $stmt = $db->prepare("UPDATE users SET password=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([password_hash($new_pw, PASSWORD_DEFAULT), $uid]);
        echo json_encode(['success' => true]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Unknown action']);
}
