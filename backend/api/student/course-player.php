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

$db   = new Database();
$conn = $db->getConnection();
$uid  = getUserId();

// ── POST: mark lesson complete ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body      = json_decode(file_get_contents('php://input'), true);
    $course_id = (int)($body['course_id'] ?? 0);
    $lesson_id = (int)($body['lesson_id'] ?? 0);

    if (!$course_id || !$lesson_id) {
        http_response_code(400); echo json_encode(['error' => 'Missing params']); exit;
    }

    // Verify enrollment
    $enroll = $conn->prepare(
        "SELECT id FROM enrollments WHERE user_id=? AND course_id=? AND status='active'"
    );
    $enroll->execute([$uid, $course_id]);
    if (!$enroll->fetch()) {
        http_response_code(403); echo json_encode(['error' => 'Not enrolled']); exit;
    }

    // Insert progress (ignore duplicate)
    $conn->prepare(
        "INSERT IGNORE INTO user_section_progress
         (user_id, course_id, section_id, section_type, is_completed, completed_at)
         VALUES (?, ?, ?, 'chapter', 1, NOW())"
    )->execute([$uid, $course_id, $lesson_id]);

    // Recalculate progress
    $total = (int)$conn->prepare(
        "SELECT COUNT(*) FROM course_lessons cl
         JOIN course_chapters cc ON cl.chapter_id = cc.id
         WHERE cc.course_id = ?"
    )->execute([$course_id]) ? $conn->prepare(
        "SELECT COUNT(*) FROM course_lessons cl
         JOIN course_chapters cc ON cl.chapter_id = cc.id
         WHERE cc.course_id = ?"
    ) : null;

    $totalStmt = $conn->prepare(
        "SELECT COUNT(*) FROM course_lessons cl
         JOIN course_chapters cc ON cl.chapter_id=cc.id WHERE cc.course_id=?"
    );
    $totalStmt->execute([$course_id]);
    $total = (int)$totalStmt->fetchColumn();

    $doneStmt = $conn->prepare(
        "SELECT COUNT(*) FROM user_section_progress usp
         JOIN course_lessons cl ON usp.section_id=cl.id
         JOIN course_chapters cc ON cl.chapter_id=cc.id
         WHERE usp.user_id=? AND cc.course_id=? AND usp.is_completed=1"
    );
    $doneStmt->execute([$uid, $course_id]);
    $done = (int)$doneStmt->fetchColumn();

    $pct    = $total > 0 ? round(($done / $total) * 100) : 0;
    $status = $pct >= 100 ? 'completed' : 'active';

    $conn->prepare(
        "UPDATE enrollments SET progress_percentage=?, status=?,
         last_accessed=NOW(), current_lesson_id=?
         WHERE user_id=? AND course_id=?"
    )->execute([$pct, $status, $lesson_id, $uid, $course_id]);

    // Issue certificate if just completed
    if ($status === 'completed') {
        $conn->prepare(
            "UPDATE enrollments SET certificate_issued=1, completion_date=NOW()
             WHERE user_id=? AND course_id=? AND certificate_issued=0"
        )->execute([$uid, $course_id]);
    }

    echo json_encode(['progress' => $pct, 'status' => $status]);
    exit;
}

// ── GET: course structure ─────────────────────────────────────────────────────
$course_id = (int)($_GET['course_id'] ?? 0);
if (!$course_id) { http_response_code(400); echo json_encode(['error' => 'Missing course_id']); exit; }

// Verify enrollment
$enrollStmt = $conn->prepare(
    "SELECT e.progress_percentage, e.status, e.current_lesson_id,
            c.title, c.description, c.image_url, c.duration
     FROM enrollments e
     JOIN courses c ON e.course_id = c.id
     WHERE e.user_id=? AND e.course_id=? AND e.status IN ('active','completed')"
);
$enrollStmt->execute([$uid, $course_id]);
$enrollment = $enrollStmt->fetch(PDO::FETCH_ASSOC);

if (!$enrollment) {
    http_response_code(403); echo json_encode(['error' => 'Not enrolled']); exit;
}

// Chapters + lessons with completion
$chapStmt = $conn->prepare(
    "SELECT cc.id, cc.title, cc.description, cc.display_order
     FROM course_chapters cc
     WHERE cc.course_id=? AND cc.is_active=1
     ORDER BY cc.display_order, cc.chapter_number"
);
$chapStmt->execute([$course_id]);
$chapters = $chapStmt->fetchAll(PDO::FETCH_ASSOC);

// Completed lesson IDs for this user/course
$doneStmt = $conn->prepare(
    "SELECT section_id FROM user_section_progress
     WHERE user_id=? AND course_id=? AND is_completed=1"
);
$doneStmt->execute([$uid, $course_id]);
$doneIds = array_column($doneStmt->fetchAll(PDO::FETCH_ASSOC), 'section_id');
$doneSet = array_flip($doneIds);

foreach ($chapters as &$ch) {
    $lesStmt = $conn->prepare(
        "SELECT id, title, content, video_url, duration
         FROM course_lessons WHERE chapter_id=?
         ORDER BY created_at, id"
    );
    $lesStmt->execute([$ch['id']]);
    $lessons = $lesStmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($lessons as &$l) {
        $l['is_completed'] = isset($doneSet[$l['id']]);
        $l['duration']     = $l['duration'] ? (int)$l['duration'] : null;
    }
    $ch['lessons']           = $lessons;
    $ch['lesson_count']      = count($lessons);
    $ch['completed_count']   = count(array_filter($lessons, fn($l) => $l['is_completed']));
}
unset($ch);

echo json_encode([
    'course'     => $enrollment,
    'course_id'  => $course_id,
    'chapters'   => $chapters,
]);
