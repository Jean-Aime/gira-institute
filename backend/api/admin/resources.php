<?php
/**
 * Admin → student resource library.
 *
 * The live `shared_resources` table is the original 1:1 model:
 *
 *   id, admin_id, student_id, title, description,
 *   resource_type ENUM('document','video','link'),
 *   file_path, file_name, video_url, external_link, is_read, created_at
 *
 * The previous version of this endpoint assumed a community model
 * (`shared_by`, `shared_by_role`, `is_approved`, `is_active`) that never existed
 * in this database, and created the table at runtime — a no-op against the real
 * table — so every request selected missing columns and fataled. It now speaks
 * the schema that is actually deployed.
 */

require_once '../../includes/session.php';
apiRequireRole(['admin']);
require_once '../../config/database.php';
require_once '../../includes/upload.php';

header('Content-Type: application/json');

$conn = (new Database())->getConnection();

const ALLOWED_DOCS  = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip', 'rar'];
const ALLOWED_VIDEO = ['mp4', 'webm', 'mov', 'avi', 'mkv'];

$method = $_SERVER['REQUEST_METHOD'];

/* ── Students for the "share with" picker ─────────────────────────────── */
if ($method === 'GET' && isset($_GET['students'])) {
    $stmt = $conn->query(
        "SELECT id, full_name, email
         FROM users
         WHERE (role = 'student' OR user_type = 'client') AND is_active = 1
         ORDER BY full_name"
    );
    echo json_encode(['students' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

if ($method === 'GET') {
    $stmt = $conn->query(
        "SELECT r.*, s.full_name AS student_name, s.email AS student_email,
                a.full_name AS admin_name
         FROM shared_resources r
         JOIN users s ON s.id = r.student_id
         LEFT JOIN users a ON a.id = r.admin_id
         ORDER BY r.created_at DESC, r.id DESC"
    );
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$r) {
        $r['id']         = (int) $r['id'];
        $r['student_id'] = (int) $r['student_id'];
        $r['admin_id']   = (int) $r['admin_id'];
        $r['is_read']    = (bool) $r['is_read'];
        // Legacy rows stored paths relative to admin/ ("../uploads/...").
        // Normalise them to the backend-root form the SPA links against.
        if (is_string($r['file_path']) && $r['file_path'] !== '') {
            $r['file_path'] = ltrim(preg_replace('#^(\.\./)+#', '', $r['file_path']), '/');
        }
        // One URL the page can open, whatever the resource type.
        $r['url'] = $r['resource_type'] === 'link'
            ? $r['external_link']
            : ($r['resource_type'] === 'video'
                ? ($r['video_url'] ?: $r['file_path'])
                : $r['file_path']);
    }
    unset($r);

    $total     = count($rows);
    $documents = count(array_filter($rows, fn($r) => $r['resource_type'] === 'document'));
    $videos    = count(array_filter($rows, fn($r) => $r['resource_type'] === 'video'));
    $links     = count(array_filter($rows, fn($r) => $r['resource_type'] === 'link'));

    echo json_encode([
        'resources' => $rows,
        'stats'     => [
            'total'     => $total,
            'documents' => $documents,
            'videos'    => $videos,
            'links'     => $links,
            'unread'    => count(array_filter($rows, fn($r) => !$r['is_read'])),
        ],
    ]);
    exit;
}

/* ── Create ───────────────────────────────────────────────────────────── */
if ($method === 'POST') {
    $studentId = (int) ($_POST['student_id'] ?? 0);
    $title     = trim((string) ($_POST['title'] ?? ''));
    $desc      = trim((string) ($_POST['description'] ?? ''));
    $type      = (string) ($_POST['resource_type'] ?? 'document');

    if (!in_array($type, ['document', 'video', 'link'], true)) {
        http_response_code(400); echo json_encode(['error' => 'Invalid resource type']); exit;
    }
    if ($studentId <= 0 || $title === '') {
        http_response_code(400); echo json_encode(['error' => 'Student and title are required']); exit;
    }

    $chk = $conn->prepare("SELECT id FROM users WHERE id = ? AND (role = 'student' OR user_type = 'client')");
    $chk->execute([$studentId]);
    if (!$chk->fetch()) {
        http_response_code(404); echo json_encode(['error' => 'Student not found']); exit;
    }

    $filePath = null;
    $fileName = null;
    $videoUrl = null;
    $link     = null;
    $file     = $_FILES['file'] ?? [];

    if ($type === 'link') {
        $link = trim((string) ($_POST['external_link'] ?? ''));
        if (!filter_var($link, FILTER_VALIDATE_URL)) {
            http_response_code(400); echo json_encode(['error' => 'A valid link URL is required']); exit;
        }
    } elseif ($type === 'video') {
        $videoUrl = trim((string) ($_POST['video_url'] ?? ''));
        $saved    = gira_store_upload($file, __DIR__ . '/../../uploads/shared/videos/', ALLOWED_VIDEO, 'video');
        if ($saved !== null) {
            $filePath = 'uploads/shared/videos/' . $saved;
            $fileName = $file['name'];
        } elseif ($videoUrl === '' || !filter_var($videoUrl, FILTER_VALIDATE_URL)) {
            http_response_code(400); echo json_encode(['error' => 'Upload a video or provide a video URL']); exit;
        }
    } else {
        $saved = gira_store_upload($file, __DIR__ . '/../../uploads/shared/', ALLOWED_DOCS, 'doc');
        if ($saved === null) {
            http_response_code(400); echo json_encode(['error' => 'A valid document is required (pdf, doc, xls, ppt, txt, csv, zip)']); exit;
        }
        $filePath = 'uploads/shared/' . $saved;
        $fileName = $file['name'];
    }

    $stmt = $conn->prepare(
        "INSERT INTO shared_resources
            (admin_id, student_id, title, description, resource_type, file_path, file_name, video_url, external_link, is_read)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)"
    );
    $stmt->execute([
        (int) $_SESSION['user_id'], $studentId, $title, $desc, $type,
        $filePath, $fileName, $videoUrl, $link,
    ]);

    echo json_encode(['success' => true, 'id' => (int) $conn->lastInsertId()]);
    exit;
}

/* ── Delete ───────────────────────────────────────────────────────────── */
if ($method === 'DELETE') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) { http_response_code(400); echo json_encode(['error' => 'Missing id']); exit; }

    $row = $conn->prepare("SELECT file_path FROM shared_resources WHERE id = ?");
    $row->execute([$id]);
    $path = $row->fetchColumn();

    $conn->prepare("DELETE FROM shared_resources WHERE id = ?")->execute([$id]);

    // Remove the stored file too, but only inside our own uploads tree.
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
