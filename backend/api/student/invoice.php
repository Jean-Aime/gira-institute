<?php
/**
 * Student invoice — course orders and product orders.
 *
 * GET ?id=<order id>[&type=product]
 * Returns a normalized order shape either way: course invoices keep the original
 * keys (`amount`, `course_title`, `created_at`) so existing links keep working.
 */

require_once __DIR__ . '/../../includes/session.php';
apiRequireRole(['student']);
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

$conn    = (new Database())->getConnection();
$user_id = (int)$_SESSION['user_id'];
$id      = (int)($_GET['id'] ?? 0);
$type    = ($_GET['type'] ?? 'course') === 'product' ? 'product' : 'course';

if (!$id) { http_response_code(400); echo json_encode(['error' => 'Invoice id is required']); exit; }

if ($type === 'product') {
    $stmt = $conn->prepare(
        "SELECT po.id, po.order_number, po.total_amount, po.status, po.payment_status,
                po.payment_method, po.shipping_address, po.notes, po.created_at,
                u.full_name, u.email, u.phone
         FROM product_orders po
         LEFT JOIN users u ON u.id = po.user_id
         WHERE po.id = ? AND po.user_id = ?"
    );
    $stmt->execute([$id, $user_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) { http_response_code(404); echo json_encode(['error' => 'Not found']); exit; }

    $itemsStmt = $conn->prepare(
        "SELECT oi.product_id, oi.quantity, oi.unit_price, oi.total_price, p.name
         FROM order_items oi
         LEFT JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id = ?
         ORDER BY oi.id"
    );
    $itemsStmt->execute([$id]);

    $order['kind']         = 'product';
    $order['amount']       = $order['total_amount'];   // shared key with course invoices
    $order['fulfilment']   = $order['status'];
    $order['course_title'] = null;
    $order['items']        = array_map(static fn($i) => [
        'product_id'  => (int)$i['product_id'],
        'name'        => $i['name'],
        'quantity'    => (int)$i['quantity'],
        'unit_price'  => $i['unit_price'],
        'total_price' => $i['total_price'],
    ], $itemsStmt->fetchAll(PDO::FETCH_ASSOC));

    echo json_encode(['order' => $order]);
    exit;
}

$stmt = $conn->prepare(
    "SELECT o.*,
            COALESCE(o.invoice_number, CONCAT('ORD-', LPAD(o.id, 6, '0'))) AS order_number,
            u.full_name, u.email, u.phone, c.title as course_title
     FROM orders o
     JOIN users u ON o.user_id = u.id
     LEFT JOIN courses c ON o.course_id = c.id
     WHERE o.id = ? AND o.user_id = ?"
);
$stmt->execute([$id, $user_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) { http_response_code(404); echo json_encode(['error' => 'Not found']); exit; }

$order['kind'] = 'course';
echo json_encode(['order' => $order]);
