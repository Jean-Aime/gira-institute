<?php
/**
 * Student notification feed.
 *
 * The live `notifications` table is the legacy one:
 *
 *   id, user_id, title, message, type ENUM('order','payment','course','system'),
 *   related_id, related_type, is_read, created_at
 *
 * Earlier revisions of this endpoint assumed a newer shape (`body`, `link`, an
 * open-ended `type` string) and created the table at runtime, which is a no-op
 * when the table already exists. Every request then selected columns that were
 * not there: that is what took the notification bell down on every page.
 *
 * This file now:
 *   - reads only the columns that exist;
 *   - maps the typed event onto the `body` / `link` keys the SPA already renders;
 *   - seeds real events (paid orders, active and completed enrollments) into the
 *     existing enum values, de-duplicated by (related_type, related_id);
 *   - no longer runs CREATE TABLE — schema belongs in migrations, not requests.
 */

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

/**
 * Insert one notification per matching event, skipping events that already have
 * one. `related_id` is the event's own primary key, so this stays correct even
 * when an order is edited later — unlike matching on a formatted string.
 *
 * Best-effort: a schema drift must never take the whole feed down, so failures
 * are logged and the feed still renders.
 */
function gira_seed_notifications(PDO $conn, int $uid): void
{
    $orderRef = "COALESCE(o.invoice_number, CONCAT('ORD-', LPAD(o.id, 6, '0')))";

    try {
        $conn->prepare("
            INSERT INTO notifications (user_id, title, message, type, related_id, related_type, is_read, created_at)
            SELECT o.user_id,
                   CONCAT('Payment confirmed for \"', COALESCE(c.title, 'your course'), '\"'),
                   CONCAT('Order #', $orderRef, ' has been marked as paid.'),
                   'order', o.id, 'order', 0, o.order_date
            FROM orders o
            LEFT JOIN courses c ON c.id = o.course_id
            WHERE o.user_id = ?
              AND o.payment_status = 'paid'
              AND NOT EXISTS (
                  SELECT 1 FROM notifications n
                  WHERE n.user_id = o.user_id
                    AND n.related_type = 'order'
                    AND n.related_id = o.id
              )
        ")->execute([$uid]);

        $conn->prepare("
            INSERT INTO notifications (user_id, title, message, type, related_id, related_type, is_read, created_at)
            SELECT e.user_id,
                   CONCAT('You are now enrolled in \"', c.title, '\"'),
                   'Your enrollment is active. Start learning now!',
                   'course', e.id, 'enrollment', 0, e.enrollment_date
            FROM enrollments e
            JOIN courses c ON c.id = e.course_id
            WHERE e.user_id = ?
              AND e.status = 'active'
              AND NOT EXISTS (
                  SELECT 1 FROM notifications n
                  WHERE n.user_id = e.user_id
                    AND n.related_type = 'enrollment'
                    AND n.related_id = e.id
              )
        ")->execute([$uid]);

        $conn->prepare("
            INSERT INTO notifications (user_id, title, message, type, related_id, related_type, is_read, created_at)
            SELECT e.user_id,
                   CONCAT('🎉 You completed \"', c.title, '\"'),
                   'Your certificate is ready to download.',
                   'course', e.id, 'certificate', 0,
                   COALESCE(e.completion_date, e.last_accessed, e.enrollment_date)
            FROM enrollments e
            JOIN courses c ON c.id = e.course_id
            WHERE e.user_id = ?
              AND e.status = 'completed'
              AND NOT EXISTS (
                  SELECT 1 FROM notifications n
                  WHERE n.user_id = e.user_id
                    AND n.related_type = 'certificate'
                    AND n.related_id = e.id
              )
        ")->execute([$uid]);
    } catch (Throwable $e) {
        error_log('Notifications seeding failed: ' . $e->getMessage());
    }
}

/* POST — mark notifications read */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    $ids  = is_array($body) ? ($body['ids'] ?? []) : [];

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

gira_seed_notifications($conn, $uid);

/* GET — list + unread count */
$limit = 20;
$stmt  = $conn->prepare(
    "SELECT n.id, n.type, n.title, n.message, n.related_id, n.related_type,
            n.is_read, n.created_at, e.course_id
     FROM notifications n
     LEFT JOIN enrollments e
            ON n.related_type IN ('enrollment', 'certificate') AND e.id = n.related_id
     WHERE n.user_id = ?
     ORDER BY n.created_at DESC, n.id DESC
     LIMIT $limit"
);
$stmt->execute([$uid]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($notifications as &$n) {
    $n['id']      = (int) $n['id'];
    $n['is_read'] = (bool) $n['is_read'];
    $n['body']    = (string) $n['message'];     // key the bell renders
    // `related_type` is written both by this seeder ('order', 'enrollment',
    // 'certificate') and by includes/notify.php (e.g. 'order_approved'), so the
    // link is derived tolerantly rather than from an exhaustive list.
    $related = (string) $n['related_type'];
    $n['link'] = match (true) {
        $related === 'enrollment'                     => $n['course_id'] ? '/learn/' . (int) $n['course_id'] : '/my-courses',
        $related === 'certificate'                    => '/certificates',
        $related === 'service_resource'               => '/my-services',
        $related === 'order'                          => '/orders',
        str_contains($related, 'order')               => '/orders',
        str_contains($related, 'course')
        || str_contains($related, 'enrollment')       => '/my-courses',
        default                                       => '',
    };
    unset($n['message'], $n['course_id']);
}
unset($n);

$countStmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$countStmt->execute([$uid]);
$unread = (int) $countStmt->fetchColumn();

echo json_encode([
    'notifications' => $notifications,
    'unread'        => $unread,
]);
