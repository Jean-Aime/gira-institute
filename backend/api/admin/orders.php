<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/notify.php';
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
    $body = json_decode(file_get_contents('php://input'), true);
    $id     = (int)($body['order_id'] ?? 0);
    $status = $body['status'] ?? '';

    if (!$id || !in_array($status, ['paid', 'pending', 'unpaid'])) {
        http_response_code(400); echo json_encode(['error' => 'Invalid input']); exit;
    }

    $conn->prepare("UPDATE orders SET payment_status = ? WHERE id = ?")->execute([$status, $id]);

    // If marking paid, activate enrollment + inject notifications
    if ($status === 'paid') {
        // Get order details for notification
        $oStmt = $conn->prepare(
            "SELECT o.user_id,
                    COALESCE(o.invoice_number, CONCAT('ORD-', LPAD(o.id, 6, '0'))) AS order_number,
                    COALESCE(c.title,'your course') AS course_title, c.id AS course_id
             FROM orders o LEFT JOIN courses c ON c.id = o.course_id WHERE o.id = ?"
        );
        $oStmt->execute([$id]);
        $order = $oStmt->fetch(PDO::FETCH_ASSOC);

        if ($order) {
            $uid        = (int)$order['user_id'];
            $courseTitle = $order['course_title'];
            $courseId    = (int)$order['course_id'];
            $orderNum    = $order['order_number'];

            // Activate enrollment
            $conn->prepare(
                "UPDATE enrollments e
                 JOIN orders o ON e.course_id = o.course_id AND e.user_id = o.user_id
                 SET e.status = 'active'
                 WHERE o.id = ?"
            )->execute([$id]);

            // Buyer notifications (schema-tolerant — legacy installs use message/related_type)
            notify_user(
                $conn,
                $uid,
                'order_approved',
                "Payment confirmed for \"$courseTitle\"",
                "Order #$orderNum has been marked as paid.",
                '/orders'
            );

            notify_user(
                $conn,
                $uid,
                'enrollment_active',
                "You are now enrolled in \"$courseTitle\"",
                'Your enrollment is active. Start learning now!',
                "/learn/$courseId"
            );
        }
    }

    echo json_encode(['ok' => true]);
    exit;
}

// GET — list orders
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

$total = (int) $conn->prepare(
    "SELECT COUNT(*) FROM orders o
     JOIN users u ON o.user_id = u.id
     LEFT JOIN courses c ON o.course_id = c.id
     WHERE $whereSQL"
)->execute($params) ? $conn->prepare(
    "SELECT COUNT(*) FROM orders o
     JOIN users u ON o.user_id = u.id
     LEFT JOIN courses c ON o.course_id = c.id
     WHERE $whereSQL"
) : 0;

// Re-run count properly
$countStmt = $conn->prepare(
    "SELECT COUNT(*) FROM orders o
     JOIN users u ON o.user_id = u.id
     LEFT JOIN courses c ON o.course_id = c.id
     WHERE $whereSQL"
);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$listStmt = $conn->prepare(
    "SELECT o.id, o.amount, o.payment_status, o.payment_method, o.order_date,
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

$sumStmt = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(payment_status = 'paid') AS paid,
        SUM(payment_status = 'pending') AS pending,
        SUM(payment_status = 'unpaid') AS unpaid,
        COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN amount ELSE 0 END), 0) AS revenue
     FROM orders"
);
$summary = $sumStmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'orders'  => $orders,
    'total'   => $total,
    'page'    => $page,
    'pages'   => max(1, (int)ceil($total / $limit)),
    'summary' => $summary,
]);
