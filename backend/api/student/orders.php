<?php
require_once '../../config/database.php';
require_once '../../includes/session.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error' => 'Unauthenticated']); exit; }

$uid    = getUserId();
$db     = (new Database())->getConnection();
$status = trim($_GET['status'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 10;
$offset = ($page - 1) * $limit;

$where  = ['o.user_id = ?'];
$params = [$uid];

if ($status) {
    $where[]  = 'o.payment_status = ?';
    $params[] = $status;
}

$whereSQL = implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM orders o WHERE $whereSQL");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$stmt = $db->prepare(
    "SELECT o.id, o.order_number, o.amount, o.payment_status, o.payment_method, o.order_date,
            COALESCE(c.title, 'N/A') AS course_title,
            c.id AS course_id,
            c.image_url,
            e.status AS enrollment_status,
            e.progress_percentage
     FROM orders o
     LEFT JOIN courses c ON c.id = o.course_id
     LEFT JOIN enrollments e ON e.course_id = o.course_id AND e.user_id = o.user_id
     WHERE $whereSQL
     ORDER BY o.order_date DESC
     LIMIT $limit OFFSET $offset"
);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($orders as &$r) {
    $r['id']                  = (int)$r['id'];
    $r['course_id']           = $r['course_id'] ? (int)$r['course_id'] : null;
    $r['progress_percentage'] = (int)($r['progress_percentage'] ?? 0);
}

// Summary counts
$summary = $db->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(payment_status='paid')    AS paid,
        SUM(payment_status='pending') AS pending,
        COALESCE(SUM(CASE WHEN payment_status='paid' THEN amount ELSE 0 END), 0) AS total_spent
     FROM orders WHERE user_id = ?"
);
$summary->execute([$uid]);
$counts = $summary->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'orders'  => $orders,
    'total'   => $total,
    'page'    => $page,
    'pages'   => max(1, (int)ceil($total / $limit)),
    'summary' => $counts,
]);
