<?php
require_once '../../includes/session.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
require_once __DIR__ . '/../../config/cors.php';
cors('GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit; }

$db   = new Database();
$conn = $db->getConnection();
$uid  = (int) $_SESSION['user_id'];

// Auto-create table if missing
$conn->exec("
    CREATE TABLE IF NOT EXISTS `notifications` (
        `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id`    INT UNSIGNED NOT NULL,
        `type`       VARCHAR(50)  NOT NULL,
        `title`      VARCHAR(255) NOT NULL,
        `body`       VARCHAR(500) NOT NULL DEFAULT '',
        `link`       VARCHAR(255) NOT NULL DEFAULT '',
        `is_read`    TINYINT(1)   NOT NULL DEFAULT 0,
        `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_user_read` (`user_id`, `is_read`),
        KEY `idx_created`   (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// Seed notifications from real events (orders + enrollments) not yet notified.
// Best-effort by design: a drifted table or missing column must never take the
// whole feed down, so the block runs inside a try/catch and writes nothing on
// failure. The live `orders` table stores its reference in `invoice_number`
// (there is no `order_number` column) — expose it uniformly as `order_number`.
$orderRef = "COALESCE(o.invoice_number, CONCAT('ORD-', LPAD(o.id, 6, '0')))";

try {
    // Order approved → paid
    $conn->prepare("
        INSERT INTO notifications (user_id, type, title, body, link, is_read, created_at)
        SELECT o.user_id, 'order_approved',
               CONCAT('Payment confirmed for \"', COALESCE(c.title,'your course'), '\"'),
               CONCAT('Order #', $orderRef, ' has been marked as paid.'),
               '/orders', 0, o.order_date
        FROM orders o
        LEFT JOIN courses c ON c.id = o.course_id
        WHERE o.payment_status = 'paid'
          AND o.user_id = ?
          AND NOT EXISTS (
              SELECT 1 FROM notifications n
              WHERE n.user_id = o.user_id
                AND n.type = 'order_approved'
                AND n.body LIKE CONCAT('%', $orderRef, '%')
          )
    ")->execute([$uid]);

    // Enrollment activated
    $conn->prepare("
        INSERT INTO notifications (user_id, type, title, body, link, is_read, created_at)
        SELECT e.user_id, 'enrollment_active',
               CONCAT('You are now enrolled in \"', c.title, '\"'),
               'Your enrollment is active. Start learning now!',
               CONCAT('/learn/', c.id),
               0, e.enrollment_date
        FROM enrollments e
        JOIN courses c ON c.id = e.course_id
        WHERE e.status = 'active'
          AND e.user_id = ?
          AND NOT EXISTS (
              SELECT 1 FROM notifications n
              WHERE n.user_id = e.user_id
                AND n.type = 'enrollment_active'
                AND n.link = CONCAT('/learn/', c.id)
          )
    ")->execute([$uid]);

    // Course completed — enrollments has no `updated_at`; fall back to the
    // completion timestamp, then last access, then the enrollment date.
    $conn->prepare("
        INSERT INTO notifications (user_id, type, title, body, link, is_read, created_at)
        SELECT e.user_id, 'course_completed',
               CONCAT('🎉 You completed \"', c.title, '\"'),
               'Your certificate is ready to download.',
               '/certificates',
               0, COALESCE(e.completion_date, e.last_accessed, e.enrollment_date)
        FROM enrollments e
        JOIN courses c ON c.id = e.course_id
        WHERE e.status = 'completed'
          AND e.user_id = ?
          AND NOT EXISTS (
              SELECT 1 FROM notifications n
              WHERE n.user_id = e.user_id
                AND n.type = 'course_completed'
                AND n.body LIKE CONCAT('%', c.title, '%')
          )
    ")->execute([$uid]);
} catch (Throwable $e) {
    error_log('Notifications seeding failed: ' . $e->getMessage());
}

// POST — mark notifications read
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    $ids  = $body['ids'] ?? [];   // array of ints, or 'all'

    if ($ids === 'all' || (is_array($ids) && count($ids) === 0)) {
        $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$uid]);
    } elseif (is_array($ids) && count($ids) > 0) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND id IN ($placeholders)")
             ->execute(array_merge([$uid], array_map('intval', $ids)));
    }

    echo json_encode(['ok' => true]);
    exit;
}

// GET — list + unread count
$limit = 20;
$stmt  = $conn->prepare(
    "SELECT id, type, title, body, link, is_read, created_at
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT $limit"
);
$stmt->execute([$uid]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($notifications as &$n) {
    $n['id']      = (int) $n['id'];
    $n['is_read'] = (bool) $n['is_read'];
}
unset($n);

$countStmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$countStmt->execute([$uid]);
$unread = (int) $countStmt->fetchColumn();

echo json_encode([
    'notifications' => $notifications,
    'unread'        => $unread,
]);
