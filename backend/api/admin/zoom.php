<?php
require_once '../../includes/session.php';
apiRequireRole(['admin']);
require_once '../../config/database.php';
header('Content-Type: application/json');

$conn = (new Database())->getConnection();

foreach ([
    "CREATE TABLE IF NOT EXISTS zoom_classes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        zoom_link VARCHAR(500) NOT NULL,
        scheduled_datetime DATETIME NOT NULL,
        duration_minutes INT DEFAULT 60,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS zoom_class_students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_id INT NOT NULL,
        student_id INT NOT NULL,
        status ENUM('pending','accepted','declined') DEFAULT 'pending'
    )"
] as $sql) { try { $conn->exec($sql); } catch (PDOException $e) {} }

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Stats + classes list
    $classes = $conn->query("SELECT zc.*, c.title as course_title,
        (SELECT COUNT(*) FROM zoom_class_students WHERE class_id=zc.id) as student_count
        FROM zoom_classes zc JOIN courses c ON zc.course_id=c.id
        ORDER BY zc.scheduled_datetime DESC")->fetchAll(PDO::FETCH_ASSOC);

    $courses = $conn->query("SELECT id, title FROM courses WHERE is_active=1 ORDER BY title")->fetchAll(PDO::FETCH_ASSOC);

    $now = new DateTime();
    $upcoming = $completed = $live = 0;
    foreach ($classes as $cl) {
        $s = new DateTime($cl['scheduled_datetime']);
        $e = (clone $s)->modify("+{$cl['duration_minutes']} minutes");
        if ($now < $s) $upcoming++;
        elseif ($now <= $e) $live++;
        else $completed++;
    }
    echo json_encode(['classes' => $classes, 'courses' => $courses,
        'stats' => ['total' => count($classes), 'upcoming' => $upcoming, 'live' => $live, 'completed' => $completed]]);

} elseif ($method === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true);
    $stmt = $conn->prepare("INSERT INTO zoom_classes (course_id,title,description,zoom_link,scheduled_datetime,duration_minutes,created_by) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([$d['course_id'], $d['title'], $d['description'] ?? '', $d['zoom_link'], $d['scheduled_datetime'], $d['duration_minutes'] ?? 60, $_SESSION['user_id']]);
    $class_id = (int)$conn->lastInsertId();
    if (!empty($d['student_ids'])) {
        $ins = $conn->prepare("INSERT IGNORE INTO zoom_class_students (class_id,student_id) VALUES (?,?)");
        foreach ($d['student_ids'] as $sid) $ins->execute([$class_id, (int)$sid]);
    }
    echo json_encode(['id' => $class_id]);

} elseif ($method === 'PUT') {
    $d = json_decode(file_get_contents('php://input'), true);
    $conn->prepare("UPDATE zoom_classes SET title=?,description=?,zoom_link=?,scheduled_datetime=?,duration_minutes=? WHERE id=?")
         ->execute([$d['title'], $d['description'] ?? '', $d['zoom_link'], $d['scheduled_datetime'], $d['duration_minutes'] ?? 60, $d['id']]);
    $conn->prepare("DELETE FROM zoom_class_students WHERE class_id=?")->execute([$d['id']]);
    if (!empty($d['student_ids'])) {
        $ins = $conn->prepare("INSERT IGNORE INTO zoom_class_students (class_id,student_id) VALUES (?,?)");
        foreach ($d['student_ids'] as $sid) $ins->execute([$d['id'], (int)$sid]);
    }
    echo json_encode(['ok' => true]);

} elseif ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    $conn->prepare("DELETE FROM zoom_class_students WHERE class_id=?")->execute([$id]);
    $conn->prepare("DELETE FROM zoom_classes WHERE id=?")->execute([$id]);
    echo json_encode(['ok' => true]);
}
