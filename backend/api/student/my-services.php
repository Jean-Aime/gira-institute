<?php
require_once '../../includes/session.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error' => 'Unauthenticated']); exit; }

$uid  = getUserId();
$db   = (new Database())->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

/* ── POST: cancel a request ──────────────────────────────── */
if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $id   = (int)($body['id'] ?? 0);
    if (!$id) { http_response_code(422); echo json_encode(['error' => 'ID required']); exit; }

    // only allow cancel if it belongs to this user and is still pending
    $stmt = $db->prepare("UPDATE service_requests SET status='cancelled', updated_at=NOW()
                          WHERE id=? AND user_id=? AND status='pending'");
    $stmt->execute([$id, $uid]);
    echo json_encode(['ok' => true, 'affected' => $stmt->rowCount()]);
    exit;
}

/* ── GET ─────────────────────────────────────────────────── */
$status = trim($_GET['status'] ?? '');

$where  = ['sr.user_id = ?'];
$params = [$uid];

if ($status !== '') {
    $where[]  = 'sr.status = ?';
    $params[] = $status;
}

$sql = implode(' AND ', $where);

try {
    $stmt = $db->prepare(
        "SELECT sr.id, sr.title, sr.description, sr.requirements, sr.urgency,
                sr.status, sr.created_at, sr.deadline, sr.updated_at,
                COALESCE(sr.payment_status, 'pending') AS payment_status,
                COALESCE(s.base_price, sr.base_price, 0) AS base_price,
                s.name  AS service_name,
                sc.name AS category_name,
                sr.admin_notes
         FROM service_requests sr
         LEFT JOIN services s          ON sr.service_id = s.id
         LEFT JOIN service_categories sc ON s.category_id = sc.id
         WHERE $sql
         ORDER BY sr.created_at DESC"
    );
    $stmt->execute($params);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $requests = [];
}

foreach ($requests as &$r) {
    $r['id']         = (int)$r['id'];
    $r['base_price'] = (float)$r['base_price'];
}

// per-user stats
try {
    $s = $db->prepare(
        "SELECT
            COUNT(*)                          AS total,
            SUM(status='pending')             AS pending,
            SUM(status='assigned')            AS assigned,
            SUM(status='in_progress')         AS in_progress,
            SUM(status='completed')           AS completed,
            SUM(status='cancelled')           AS cancelled
         FROM service_requests WHERE user_id=?"
    );
    $s->execute([$uid]);
    $stats = $s->fetch(PDO::FETCH_ASSOC);
    foreach ($stats as &$v) $v = (int)$v;
} catch (Exception $e) {
    $stats = ['total'=>0,'pending'=>0,'assigned'=>0,'in_progress'=>0,'completed'=>0,'cancelled'=>0];
}

echo json_encode(['requests' => $requests, 'stats' => $stats]);
