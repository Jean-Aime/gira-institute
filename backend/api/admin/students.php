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

// POST — toggle approval
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    $id   = (int)($body['user_id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'Invalid input']); exit; }

    $conn->prepare("UPDATE users SET is_approved = NOT is_approved WHERE id = ? AND user_type = 'client'")->execute([$id]);
    $row = $conn->prepare("SELECT is_approved, full_name FROM users WHERE id = ?");
    $row->execute([$id]);
    $user = $row->fetch(PDO::FETCH_ASSOC);
    $isApproved = (int)$user['is_approved'];

    // Inject welcome notification when newly approved
    if ($isApproved === 1) {
        $conn->exec("
            CREATE TABLE IF NOT EXISTS `notifications` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT UNSIGNED NOT NULL,
                `type` VARCHAR(50) NOT NULL,
                `title` VARCHAR(255) NOT NULL,
                `body` VARCHAR(500) NOT NULL DEFAULT '',
                `link` VARCHAR(255) NOT NULL DEFAULT '',
                `is_read` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_user_read` (`user_id`, `is_read`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $conn->prepare(
            "INSERT INTO notifications (user_id, type, title, body, link)
             VALUES (?, 'welcome', 'Your account has been approved! 🎉', 'You can now browse and enroll in courses.', '/courses')"
        )->execute([$id]);
    }

    echo json_encode(['ok' => true, 'is_approved' => $isApproved]);
    exit;
}

// GET ?id=N  — single student enrollments
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare(
        "SELECT e.id, c.title AS course_title, e.status, e.progress_percentage,
                e.enrollment_date, e.certificate_issued
         FROM enrollments e
         JOIN courses c ON e.course_id = c.id
         WHERE e.user_id = ?
         ORDER BY e.enrollment_date DESC"
    );
    $stmt->execute([$id]);
    echo json_encode(['enrollments' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

// GET — paginated list
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;

$where  = ["u.user_type = 'client'"];
$params = [];

if ($search) {
    $where[]  = "(u.full_name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status !== '') {
    $where[]  = "u.is_approved = ?";
    $params[] = (int)$status;
}

$whereSQL = implode(' AND ', $where);

$countStmt = $conn->prepare("SELECT COUNT(*) FROM users u WHERE $whereSQL");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$listStmt = $conn->prepare(
    "SELECT u.id, u.full_name, u.email, u.phone, u.is_approved, u.created_at,
            COUNT(DISTINCT e.id)  AS enrollment_count,
            COUNT(DISTINCT o.id)  AS order_count,
            COALESCE(SUM(CASE WHEN o.payment_status='paid' THEN o.amount ELSE 0 END), 0) AS total_spent
     FROM users u
     LEFT JOIN enrollments e ON e.user_id = u.id
     LEFT JOIN orders o ON o.user_id = u.id
     WHERE $whereSQL
     GROUP BY u.id
     ORDER BY u.created_at DESC
     LIMIT $limit OFFSET $offset"
);
$listStmt->execute($params);
$students = $listStmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'students' => $students,
    'total'    => $total,
    'page'     => $page,
    'pages'    => max(1, (int)ceil($total / $limit)),
]);
