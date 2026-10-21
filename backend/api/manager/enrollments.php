<?php
require_once '../../includes/session.php';
apiRequireRole(['admin', 'manager']);
require_once '../../config/database.php';
header('Content-Type: application/json');

$conn = (new Database())->getConnection();

// Stats
$stats = $conn->query("SELECT
    COUNT(*) as total,
    SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) as cancelled,
    ROUND(AVG(progress_percentage),1) as avg_progress
    FROM enrollments")->fetch(PDO::FETCH_ASSOC);

// Enrollments list
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;

$where = []; $params = [];
if ($search) { $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR c.title LIKE ?)'; $s = "%$search%"; $params = array_merge($params, [$s,$s,$s]); }
if ($status) { $where[] = 'e.status=?'; $params[] = $status; }
$wSql = $where ? 'WHERE '.implode(' AND ', $where) : '';

$total = $conn->prepare("SELECT COUNT(*) FROM enrollments e JOIN users u ON e.user_id=u.id JOIN courses c ON e.course_id=c.id $wSql");
$total->execute($params); $total = (int)$total->fetchColumn();

$stmt = $conn->prepare("SELECT e.id, e.status, e.progress_percentage, e.enrollment_date,
    u.full_name, u.email, c.title as course_title, c.price
    FROM enrollments e JOIN users u ON e.user_id=u.id JOIN courses c ON e.course_id=c.id
    $wSql ORDER BY e.enrollment_date DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params);

echo json_encode([
    'enrollments' => $stmt->fetchAll(PDO::FETCH_ASSOC),
    'stats'  => $stats,
    'total'  => $total,
    'page'   => $page,
    'pages'  => max(1, ceil($total / $limit)),
]);
