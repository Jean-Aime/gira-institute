<?php
/**
 * Files exchanged on a student's service requests.
 *
 * `service_resources` is the deployed per-request table:
 *   id, service_request_id, title, description, file_path, file_type,
 *   shared_by, shared_by_role ENUM('admin','student'), created_at
 *
 * A student sees every file on their own requests and may attach working files
 * once the request has been assigned. The legacy page created the table at
 * runtime; the schema exists, so this endpoint only reads and writes it.
 */

require_once '../../includes/session.php';
apiRequireRole(['student']);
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
                   sr.title AS request_title, s.name AS service_name,
                   u.full_name AS shared_by_name
            FROM service_resources r
            JOIN service_requests sr ON sr.id = r.service_request_id
            LEFT JOIN services s ON s.id = sr.service_id
            LEFT JOIN users u ON u.id = r.shared_by
            WHERE sr.user_id = ?";
    $params = [$uid];

    if ($requestId > 0) {
        $sql .= " AND r.service_request_id = ?";
        $params[] = $requestId;
    }

    $stmt = $conn->prepare($sql . " ORDER BY r.created_at DESC, r.id DESC");
    $stmt->execute($params);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        $r['id']                 = (int) $r['id'];
        $r['service_request_id'] = (int) $r['service_request_id'];
        $r['shared_by']          = (int) $r['shared_by'];
    }
    unset($r);

    echo json_encode(['resources' => $rows]);
    exit;
}

if ($method === 'POST') {
    $requestId = (int) ($_POST['service_request_id'] ?? 0);
    $title     = trim((string) ($_POST['title'] ?? ''));
    $desc      = trim((string) ($_POST['description'] ?? ''));

    if ($requestId <= 0 || $title === '') {
        http_response_code(400); echo json_encode(['error' => 'Request and title are required']); exit;
    }

    // The request must belong to this student and be past the pending stage.
    $chk = $conn->prepare(
        "SELECT id FROM service_requests
         WHERE id = ? AND user_id = ? AND status IN ('assigned', 'in_progress', 'completed')"
    );
    $chk->execute([$requestId, $uid]);
    if (!$chk->fetch()) {
        http_response_code(403); echo json_encode(['error' => 'You cannot attach files to this request yet']); exit;
    }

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
         VALUES (?, ?, ?, ?, ?, ?, 'student')"
    );
    $stmt->execute([
        $requestId,
        $title,
        $desc,
        'uploads/service_resources/' . $saved,
        strtolower((string) pathinfo($saved, PATHINFO_EXTENSION)),
        $uid,
    ]);

    echo json_encode(['success' => true, 'id' => (int) $conn->lastInsertId()]);
    exit;
}

if ($method === 'DELETE') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) { http_response_code(400); echo json_encode(['error' => 'Missing id']); exit; }

    // A student may only remove a file they uploaded themselves.
    $stmt = $conn->prepare(
        "DELETE r FROM service_resources r
         JOIN service_requests sr ON sr.id = r.service_request_id
         WHERE r.id = ? AND sr.user_id = ? AND r.shared_by = ? AND r.shared_by_role = 'student'"
    );
    $stmt->execute([$id, $uid, $uid]);

    echo json_encode(['success' => true, 'deleted' => $stmt->rowCount() > 0]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
