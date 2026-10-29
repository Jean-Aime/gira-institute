<?php
/**
 * Deliverables exchanged on service requests (admin side).
 *
 * Admin uploads a file against a request; the student sees it in My Services.
 * The student is notified through the existing `notifications` table using the
 * 'system' type, de-duplicated by (related_type, related_id) is not possible for
 * every upload, so a new row is added per file and linked to the resource id.
 */

require_once '../../includes/session.php';
apiRequireRole(['admin']);
require_once '../../config/database.php';
require_once '../../includes/upload.php';

header('Content-Type: application/json');

$conn   = (new Database())->getConnection();
$uid    = (int) $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

const SERVICE_RESOURCE_EXTS = [
    'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip', 'rar',
    'jpg', 'jpeg', 'png', 'webp', 'mp4', 'webm', 'mov',
];

if ($method === 'GET') {
    $requestId = (int) ($_GET['request_id'] ?? 0);

    $sql = "SELECT r.id, r.service_request_id, r.title, r.description, r.file_path,
                   r.file_type, r.shared_by, r.shared_by_role, r.created_at,
                   sr.title AS request_title, sr.user_id AS student_id,
                   s.name AS service_name, u.full_name AS shared_by_name,
                   c.full_name AS student_name
            FROM service_resources r
            JOIN service_requests sr ON sr.id = r.service_request_id
            LEFT JOIN services s ON s.id = sr.service_id
            LEFT JOIN users u ON u.id = r.shared_by
            LEFT JOIN users c ON c.id = sr.user_id";
    $params = [];

    if ($requestId > 0) {
        $sql .= " WHERE r.service_request_id = ?";
        $params[] = $requestId;
    }

    $stmt = $conn->prepare($sql . " ORDER BY r.created_at DESC, r.id DESC");
    $stmt->execute($params);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        $r['id']                 = (int) $r['id'];
        $r['service_request_id'] = (int) $r['service_request_id'];
        $r['shared_by']          = (int) $r['shared_by'];
        $r['student_id']         = (int) $r['student_id'];
    }
    unset($r);

    // Counts for the page header, independent of the request filter.
    $counts = $conn->query(
        "SELECT COUNT(*) AS total,
                SUM(shared_by_role = 'admin')   AS from_admin,
                SUM(shared_by_role = 'student') AS from_students
         FROM service_resources"
    )->fetch(PDO::FETCH_ASSOC);

    echo json_encode(['resources' => $rows, 'stats' => $counts]);
    exit;
}

if ($method === 'POST') {
    $requestId = (int) ($_POST['service_request_id'] ?? 0);
    $title     = trim((string) ($_POST['title'] ?? ''));
    $desc      = trim((string) ($_POST['description'] ?? ''));

    if ($requestId <= 0 || $title === '') {
        http_response_code(400); echo json_encode(['error' => 'Request and title are required']); exit;
    }

    $req = $conn->prepare(
        "SELECT sr.id, sr.user_id, sr.title, s.name AS service_name
         FROM service_requests sr
         LEFT JOIN services s ON s.id = sr.service_id
         WHERE sr.id = ?"
    );
    $req->execute([$requestId]);
    $request = $req->fetch(PDO::FETCH_ASSOC);
    if (!$request) { http_response_code(404); echo json_encode(['error' => 'Service request not found']); exit; }

    $saved = gira_store_upload(
        $_FILES['file'] ?? [],
        __DIR__ . '/../../uploads/service_resources/',
        SERVICE_RESOURCE_EXTS,
        'service_' . $requestId
    );
    if ($saved === null) {
        http_response_code(400); echo json_encode(['error' => 'A valid file is required (max 25 MB)']); exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO service_resources
            (service_request_id, title, description, file_path, file_type, shared_by, shared_by_role)
         VALUES (?, ?, ?, ?, ?, ?, 'admin')"
    );
    $stmt->execute([
        $requestId,
        $title,
        $desc,
        'uploads/service_resources/' . $saved,
        strtolower((string) pathinfo($saved, PATHINFO_EXTENSION)),
        $uid,
    ]);
    $resourceId = (int) $conn->lastInsertId();

    // Tell the student a deliverable is waiting. Best-effort: the file is
    // already stored, so a notification failure must not fail the upload.
    if (!empty($request['user_id'])) {
        try {
            $label = $request['service_name'] ?: $request['title'];
            $conn->prepare(
                "INSERT INTO notifications (user_id, title, message, type, related_id, related_type, is_read)
                 VALUES (?, ?, ?, 'system', ?, 'service_resource', 0)"
            )->execute([
                (int) $request['user_id'],
                'New file on your service request',
                'A new file "' . $title . '" was added to "' . $label . '".',
                $resourceId,
            ]);
        } catch (Throwable $e) {
            error_log('Service resource notification failed: ' . $e->getMessage());
        }
    }

    echo json_encode(['success' => true, 'id' => $resourceId]);
    exit;
}

if ($method === 'DELETE') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) { http_response_code(400); echo json_encode(['error' => 'Missing id']); exit; }

    $row = $conn->prepare("SELECT file_path FROM service_resources WHERE id = ?");
    $row->execute([$id]);
    $path = $row->fetchColumn();

    $conn->prepare("DELETE FROM service_resources WHERE id = ?")->execute([$id]);

    if (is_string($path) && str_starts_with($path, 'uploads/')) {
        $absolute = realpath(__DIR__ . '/../..');
        $target   = realpath($absolute . '/' . $path);
        if ($target && $absolute && str_starts_with($target, $absolute . DIRECTORY_SEPARATOR . 'uploads')) {
            @unlink($target);
        }
    }

    echo json_encode(['success' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
