<?php
require_once '../../includes/session.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
require_once __DIR__ . '/../../config/cors.php';
cors('GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit; }

$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['admin', 'manager'])) {
    http_response_code(403); echo json_encode(['error' => 'Forbidden']); exit;
}

$db   = new Database();
$conn = $db->getConnection();

// POST — update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body   = json_decode(file_get_contents('php://input'), true);
    $id     = (int)($body['order_id'] ?? 0);
    $status = $body['status'] ?? '';

    if (!$id || !in_array($status, ['paid', 'pending', 'unpaid'])) {
        http_response_code(400); echo json_encode(['error' => 'Invalid input']); exit;
    }

    $conn->prepare("UPDATE orders SET payment_status = ? WHERE id = ?")->execute([$status, $id]);

    if ($status === 'paid') {
        $oStmt = $conn->prepare(
            "SELECT o.user_id, COALESCE(o.invoice_number, CONCAT('ORD-', LPAD(o.id, 6, '0'))) AS order_number,
                    COALESCE(c.title,'your course') AS course_title, c.id AS course_id
             FROM orders o LEFT JOIN courses c ON c.id = o.course_id WHERE o.id = ?"
        );
        $oStmt->execute([$id]);
        $order = $oStmt->fetch(PDO::FETCH_ASSOC);

        if ($order) {
            $oUid     = (int)$order['user_id'];
            $cTitle   = $order['course_title'];
            $cId      = (int)$order['course_id'];
            $oNum     = $order['order_number'];

            $conn->prepare(
                "UPDATE enrollments e
                 JOIN orders o ON e.course_id = o.course_id AND e.user_id = o.user_id
                 SET e.status = 'active' WHERE o.id = ?"
            )->execute([$id]);

            $conn->exec("
                CREATE TABLE IF NOT EXISTS `notifications` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `user_id` INT UNSIGNED NOT NULL,
                    `type` VARCHAR(50) NOT NULL,
                    `title` VARCHAR(255) NOT NULL,
                    `body` VARCHAR(500) NOT NULL DEFAULT '',
                    `link` VARCHAR(255) NOT NULL DEFAULT '',
                    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_user_read` (`user_id`, `is_read`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");

            $conn->prepare(
                "INSERT INTO notifications (user_id, type, title, body, link)
                 VALUES (?, 'order_approved', ?, ?, '/orders')"
            )->execute([$oUid, "Payment confirmed for \"$cTitle\"", "Order #$oNum has been marked as paid."]);

            $conn->prepare(
                "INSERT INTO notifications (user_id, type, title, body, link)
                 VALUES (?, 'enrollment_active', ?, 'Your enrollment is active. Start learning now!', ?)"
            )->execute([$oUid, "You are now enrolled in \"$cTitle\"", "/learn/$cId"]);
        }
    }

    echo json_encode(['ok' => true]);
    exit;
}

// GET — list orders with summary
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;

$where  = ['1=1'];
$params = [];

if ($search) {
    $where[]  = "(u.full_name LIKE ? OR u.email LIKE ? OR c.title LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status) {
    $where[]  = "o.payment_status = ?";
    $params[] = $status;
}

$whereSQL = implode(' AND ', $where);

$countStmt = $conn->prepare(
    "SELECT COUNT(*) FROM orders o
     JOIN users u ON o.user_id = u.id
     LEFT JOIN courses c ON o.course_id = c.id
     WHERE $whereSQL"
);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$listStmt = $conn->prepare(
    "SELECT o.id, COALESCE(o.invoice_number, CONCAT('ORD-', LPAD(o.id, 6, '0'))) AS order_number,
            o.amount, o.payment_status, o.payment_method, o.order_date,
            u.full_name, u.email,
            COALESCE(c.title, 'N/A') AS course_title
     FROM orders o
     JOIN users u ON o.user_id = u.id
     LEFT JOIN courses c ON o.course_id = c.id
     WHERE $whereSQL
     ORDER BY o.order_date DESC
     LIMIT $limit OFFSET $offset"
);
$listStmt->execute($params);
$orders = $listStmt->fetchAll(PDO::FETCH_ASSOC);

// Summary counts (unfiltered)
$summaryStmt = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(payment_status = 'paid') AS paid,
        SUM(payment_status = 'pending') AS pending,
        SUM(payment_status = 'unpaid') AS unpaid,
        COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN amount ELSE 0 END), 0) AS revenue
     FROM orders"
);
$summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'orders'  => $orders,
    'total'   => $total,
    'page'    => $page,
    'pages'   => max(1, (int)ceil($total / $limit)),
    'summary' => $summary,
]);
