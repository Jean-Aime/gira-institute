<?php
/**
 * Student order history — course purchases and store purchases in one feed.
 *
 * Course rows come from `orders`; product rows from `product_orders` (written by
 * api/product-checkout.php), with their `order_items` attached so the history and
 * invoice pages can render line items without a second round-trip.
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/session.php';

header('Content-Type: application/json');
require_once __DIR__ . '/../../config/cors.php';
cors('GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error' => 'Unauthenticated']); exit; }

$uid    = getUserId();
$db     = (new Database())->getConnection();

/* ── POST: cancel a pending, unpaid order ─────────────────────────────────
 * Used to live in backend/student/cancel-order.php outside the API tree. The
 * rule is unchanged: the order must belong to this student, still be pending
 * and unpaid. A paid order goes through support, never a self-serve cancel. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $id   = (int) ($body['order_id'] ?? $body['id'] ?? 0);

    if ($id <= 0) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Order ID is required']);
        exit;
    }

    $stmt = $db->prepare(
        "UPDATE orders SET status = 'cancelled', updated_at = NOW()
         WHERE id = ? AND user_id = ? AND status = 'pending' AND payment_status != 'paid'"
    );
    $stmt->execute([$id, $uid]);

    if ($stmt->rowCount() === 0) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Order not found or cannot be cancelled']);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'Order cancelled successfully']);
    exit;
}
$status = trim($_GET['status'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 10;
$offset = ($page - 1) * $limit;

/* Both branches share these columns so the feed can be ordered and paginated as one. */
$courseSQL =
    "SELECT 'course' AS kind,
            o.id,
            COALESCE(o.invoice_number, CONCAT('ORD-', LPAD(o.id, 6, '0'))) AS order_number,
            o.amount, o.payment_status, o.payment_method,
            o.order_date AS created_at,
            COALESCE(c.title, 'N/A') AS title,
            c.id AS course_id, c.image_url,
            e.status AS enrollment_status,
            e.progress_percentage,
            NULL AS fulfilment_status,
            NULL AS shipping_address
     FROM orders o
     LEFT JOIN courses c ON c.id = o.course_id
     LEFT JOIN enrollments e ON e.course_id = o.course_id AND e.user_id = o.user_id
     WHERE o.user_id = ?";

$productSQL =
    "SELECT 'product' AS kind,
            po.id, po.order_number, po.total_amount AS amount, po.payment_status, po.payment_method,
            po.created_at,
            NULL AS title,
            NULL AS course_id, NULL AS image_url,
            NULL AS enrollment_status,
            0 AS progress_percentage,
            po.status AS fulfilment_status,
            po.shipping_address
     FROM product_orders po
     WHERE po.user_id = ?";

if ($status !== '') {
    $courseSQL  .= ' AND o.payment_status = ?';
    $productSQL .= ' AND po.payment_status = ?';
    // Placeholders bind in union order: course (uid, status), product (uid, status).
    $feedParams = [$uid, $status, $uid, $status];
} else {
    $feedParams = [$uid, $uid];
}

$feedSQL = "SELECT t.* FROM ($courseSQL UNION ALL $productSQL) t";

$countStmt = $db->prepare("SELECT COUNT(*) FROM ($courseSQL UNION ALL $productSQL) t");
$countStmt->execute($feedParams);
$total = (int)$countStmt->fetchColumn();

$stmt = $db->prepare("$feedSQL ORDER BY t.created_at DESC, t.id DESC LIMIT $limit OFFSET $offset");
$stmt->execute($feedParams);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* Attach product line items in one query. */
$productIds = [];
foreach ($rows as $row) {
    if ($row['kind'] === 'product') $productIds[] = (int)$row['id'];
}

$itemsByOrder = [];
if ($productIds) {
    $in   = implode(',', array_fill(0, count($productIds), '?'));
    $iStmt = $db->prepare(
        "SELECT oi.order_id, oi.product_id, oi.quantity, oi.unit_price, oi.total_price,
                p.name, p.image_url
         FROM order_items oi
         LEFT JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id IN ($in)
         ORDER BY oi.id"
    );
    $iStmt->execute($productIds);
    foreach ($iStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $itemsByOrder[(int)$item['order_id']][] = [
            'product_id'  => (int)$item['product_id'],
            'name'        => $item['name'],
            'image_url'   => $item['image_url'],
            'quantity'    => (int)$item['quantity'],
            'unit_price'  => $item['unit_price'],
            'total_price' => $item['total_price'],
        ];
    }
}

foreach ($rows as &$r) {
    $r['id']                  = (int)$r['id'];
    $r['course_id']           = $r['course_id'] ? (int)$r['course_id'] : null;
    $r['progress_percentage'] = (int)($r['progress_percentage'] ?? 0);
    $r['order_date']          = $r['created_at'];           // legacy key
    if ($r['kind'] === 'product') {
        $r['items'] = $itemsByOrder[$r['id']] ?? [];
    }
}
unset($r);

/* Summary across both purchase types — always all-time, independent of the status filter. */
$sumStmt = $db->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(payment_status = 'paid')    AS paid,
        SUM(payment_status = 'pending') AS pending,
        COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN amount ELSE 0 END), 0) AS total_spent,
        SUM(kind = 'course')  AS course_total,
        SUM(kind = 'product') AS product_total
     FROM (
        SELECT 'course' AS kind, o.amount, o.payment_status FROM orders o WHERE o.user_id = ?
        UNION ALL
        SELECT 'product' AS kind, po.total_amount AS amount, po.payment_status
        FROM product_orders po WHERE po.user_id = ?
     ) t"
);
$sumStmt->execute([$uid, $uid]);
$summary = $sumStmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'orders'  => $rows,
    'total'   => $total,
    'page'    => $page,
    'pages'   => max(1, (int)ceil($total / $limit)),
    'summary' => $summary,
]);
