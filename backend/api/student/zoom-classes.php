<?php
require_once '../../includes/session.php';
apiRequireRole(['student']);
require_once '../../config/database.php';
header('Content-Type: application/json');

$conn    = (new Database())->getConnection();
$user_id = (int)$_SESSION['user_id'];

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    try {
        $stmt = $conn->prepare("SELECT zc.*, c.title as course_title, zcs.status as student_status
            FROM zoom_classes zc
            JOIN zoom_class_students zcs ON zc.id=zcs.class_id
            JOIN courses c ON zc.course_id=c.id
            WHERE zcs.student_id=?
            ORDER BY zc.scheduled_datetime ASC");
        $stmt->execute([$user_id]);
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { $classes = []; }

    $now = new DateTime();
    foreach ($classes as &$cl) {
        $s = new DateTime($cl['scheduled_datetime']);
        $e = (clone $s)->modify("+{$cl['duration_minutes']} minutes");
        $cl['class_status'] = $now < $s ? 'upcoming' : ($now <= $e ? 'live' : 'completed');
    }
    echo json_encode(['classes' => $classes]);

} elseif ($method === 'POST') {
    $d      = json_decode(file_get_contents('php://input'), true);
    $action = $d['action'] ?? '';
    $id     = (int)($d['class_id'] ?? 0);
    if ($action === 'accept') {
        $conn->prepare("UPDATE zoom_class_students SET status='accepted' WHERE class_id=? AND student_id=?")->execute([$id, $user_id]);
    } elseif ($action === 'decline') {
        $conn->prepare("UPDATE zoom_class_students SET status='declined' WHERE class_id=? AND student_id=?")->execute([$id, $user_id]);
    }
    echo json_encode(['ok' => true]);
}
