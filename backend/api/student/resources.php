<?php
/**
 * Resources an instructor shared with this student.
 *
 * Reads the deployed 1:1 `shared_resources` shape (admin_id, student_id,
 * resource_type, file_path, video_url, external_link, is_read). The previous
 * version assumed a community model with approval columns that do not exist and
 * created the table at runtime, so the student Resources page fataled. Students
 * no longer "share to the community" — that flow never worked against this
 * schema; resources are pushed to a student by an admin, and this endpoint reads
 * and acknowledges them.
 */

require_once '../../includes/session.php';
apiRequireRole(['student']);
require_once '../../config/database.php';

header('Content-Type: application/json');

$conn = (new Database())->getConnection();
$uid  = (int) $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $conn->prepare(
        "SELECT r.*, a.full_name AS admin_name
         FROM shared_resources r
         LEFT JOIN users a ON a.id = r.admin_id
         WHERE r.student_id = ?
         ORDER BY r.created_at DESC, r.id DESC"
    );
    $stmt->execute([$uid]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$r) {
        $r['id']      = (int) $r['id'];
        $r['is_read'] = (bool) $r['is_read'];
        // Legacy rows stored paths relative to admin/ ("../uploads/...").
        if (is_string($r['file_path']) && $r['file_path'] !== '') {
            $r['file_path'] = ltrim(preg_replace('#^(\.\./)+#', '', $r['file_path']), '/');
        }
        $r['url'] = $r['resource_type'] === 'link'
            ? $r['external_link']
            : ($r['resource_type'] === 'video'
                ? ($r['video_url'] ?: $r['file_path'])
                : $r['file_path']);
    }
    unset($r);

    echo json_encode([
        'resources' => $rows,
        'unread'    => count(array_filter($rows, fn($r) => !$r['is_read'])),
    ]);
    exit;
}

if ($method === 'POST') {
    $body   = json_decode(file_get_contents('php://input'), true);
    $action = $body['action'] ?? '';
    $ids    = $body['ids'] ?? [];

    // Opening a resource marks it read; "mark all" clears the badge.
    if ($action === 'read') {
        $id = (int) ($body['id'] ?? 0);
        if ($id > 0) {
            $conn->prepare("UPDATE shared_resources SET is_read = 1 WHERE id = ? AND student_id = ?")
                 ->execute([$id, $uid]);
        }
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'read_all' || $ids === 'all') {
        $conn->prepare("UPDATE shared_resources SET is_read = 1 WHERE student_id = ?")->execute([$uid]);
        echo json_encode(['success' => true]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Unknown action']);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
