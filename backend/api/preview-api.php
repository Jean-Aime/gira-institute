<?php
/**
 * Legacy course-content endpoint (chapter/header structure and bodies).
 *
 * The React player uses api/student/course-player.php; this file only remains
 * for the legacy course viewer pages. It previously served paid course content
 * with no authentication at all — now every request must come from a logged-in
 * student who is enrolled in that course (admins and managers may preview).
 */
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthenticated']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

$action   = $_GET['action'] ?? '';
$courseId = (int)($_GET['course_id'] ?? 0);
$userId   = (int)($_SESSION['user_id']);
$role     = $_SESSION['role'] ?? '';

function gira_can_access_course(PDO $db, int $userId, string $role, int $courseId): bool {
    if (in_array($role, ['admin', 'manager'], true)) {
        return true;
    }
    $stmt = $db->prepare(
        "SELECT 1 FROM enrollments
         WHERE user_id = ? AND course_id = ? AND status IN ('active','completed')"
    );
    $stmt->execute([$userId, $courseId]);
    return (bool) $stmt->fetchColumn();
}

if (!gira_can_access_course($db, $userId, $role, $courseId)) {
    http_response_code(403);
    echo json_encode(['error' => 'Enroll in this course to access its content.']);
    exit;
}

switch ($action) {
    case 'structure':
        echo json_encode(getStructure($db, $courseId));
        break;

    case 'content':
        $type = $_GET['type'] ?? '';
        $id = (int)($_GET['id'] ?? 0);
        echo json_encode(getContent($db, $type, $id, $userId, $role, $courseId));
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
}

function getStructure($db, $courseId) {
    $structure = ['chapters' => [], 'headers' => []];

    // Get chapters
    $stmt = $db->prepare("SELECT * FROM course_chapters WHERE course_id = ? ORDER BY chapter_number");
    $stmt->execute([$courseId]);
    $structure['chapters'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get headers
    $stmt = $db->prepare("SELECT * FROM course_headers WHERE course_id = ? ORDER BY display_order");
    $stmt->execute([$courseId]);
    $structure['headers'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return $structure;
}

function getContent($db, $type, $id, $userId, $role, $courseId) {
    $table = $type === 'chapter' ? 'course_chapters' : 'course_headers';

    // Belt and braces: the content row must belong to the course that was
    // already authorised for this user.
    $stmt = $db->prepare("SELECT * FROM $table WHERE id = ? AND course_id = ?");
    $stmt->execute([$id, $courseId]);
    $content = $stmt->fetch(PDO::FETCH_ASSOC);

    return $content ?: ['error' => 'Content not found'];
}
