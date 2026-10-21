<?php
/**
 * Admin product-order fulfilment API.
 *
 * GET  — paginated list with customer, line items and summary KPIs.
 * POST — update fulfilment status, payment status, shipping address or notes.
 *
 * Mirrors api/admin/orders.php (course orders) but reads the store tables
 * written by api/product-checkout.php: product_orders + order_items.
 */

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/notify.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');
require_once __DIR__ . '/../../config/cors.php';
cors('GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

if (!isLoggedIn()) {
    http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit;
}

if (!in_array($_SESSION['role'] ?? '', ['admin', 'manager'], true)) {
    http_response_code(403); echo json_encode(['error' => 'Forbidden']); exit;
}

const PO_STATUSES         = ['pending', 'paid', 'processing', 'shipped', 'delivered', 'cancelled'];
const PO_PAYMENT_STATUSES = ['pending', 'paid', 'failed', 'refunded'];

$conn = (new Database())->getConnection();

/** Attach line items to a list of orders, keyed by order id. */
function attachItems(PDO $conn, array $orders): array
{
    if (!$orders) return $orders;

    $ids  = array_map(static fn($o) => (int)$o['id'], $orders);
    $in   = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare(
        "SELECT oi.order_id, oi.product_id, oi.quantity, oi.unit_price, oi.total_price,
                p.name, p.image_url
         FROM order_items oi
         LEFT JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id IN ($in)
         ORDER BY oi.id"
    );
    $stmt->execute($ids);

    $byOrder = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $byOrder[(int)$item['order_id']][] = [
            'product_id'  => (int)$item['product_id'],
            'name'        => $item['name'],
            'image_url'   => $item['image_url'],
            'quantity'    => (int)$item['quantity'],
            'unit_price'  => $item['unit_price'],
            'total_price' => $item['total_price'],
        ];
    }

    foreach ($orders as &$order) {
        $order['items'] = $byOrder[(int)$order['id']] ?? [];
    }
    unset($order);

    return $orders;
}

/* ── POST — update an order ─────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) {
        http_response_code(400); echo json_encode(['error' => 'Invalid JSON body']); exit;
    }

    $id = (int)($body['order_id'] ?? $body['id'] ?? 0);
    if (!$id) {
        http_response_code(400); echo json_encode(['error' => 'order_id is required']); exit;
    }

    $stmt = $conn->prepare(
        "SELECT po.*, u.full_name, u.email
         FROM product_orders po LEFT JOIN users u ON u.id = po.user_id
         WHERE po.id = ?"
    );
    $stmt->execute([$id]);
    $current = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$current) {
        http_response_code(404); echo json_encode(['error' => 'Order not found']); exit;
    }

    $sets   = [];
    $params = [];

    if (array_key_exists('status', $body)) {
        $status = (string)$body['status'];
        if (!in_array($status, PO_STATUSES, true)) {
            http_response_code(400); echo json_encode(['error' => 'Invalid status']); exit;
        }
        $sets[]   = 'status = ?';
        $params[] = $status;
    }

    if (array_key_exists('payment_status', $body)) {
        $paymentStatus = (string)$body['payment_status'];
        if (!in_array($paymentStatus, PO_PAYMENT_STATUSES, true)) {
            http_response_code(400); echo json_encode(['error' => 'Invalid payment status']); exit;
        }
        $sets[]   = 'payment_status = ?';
        $params[] = $paymentStatus;
    }

    if (array_key_exists('shipping_address', $body)) {
        $address = trim((string)$body['shipping_address']);
        if ($address === '') {
            http_response_code(400); echo json_encode(['error' => 'Shipping address cannot be empty']); exit;
        }
        $sets[]   = 'shipping_address = ?';
        $params[] = $address;
    }

    if (array_key_exists('notes', $body)) {
        $sets[]   = 'notes = ?';
        $params[] = trim((string)$body['notes']);
    }

    if (!$sets) {
        http_response_code(400); echo json_encode(['error' => 'Nothing to update']); exit;
    }

    $params[] = $id;
    $conn->prepare('UPDATE product_orders SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);

    $updated   = $conn->prepare("SELECT * FROM product_orders WHERE id = ?");
    $updated->execute([$id]);
    $order = $updated->fetch(PDO::FETCH_ASSOC);

    $userId = (int)$current['user_id'];
    $number = $current['order_number'];
    $link   = '/orders';

    // Payment confirmed — tell the buyer and move a still-pending order into fulfilment.
    if (array_key_exists('payment_status', $body)
        && $body['payment_status'] === 'paid'
        && $current['payment_status'] !== 'paid') {
        if (!array_key_exists('status', $body) && $order['status'] === 'pending') {
            $conn->prepare("UPDATE product_orders SET status = 'processing' WHERE id = ?")->execute([$id]);
            $order['status'] = 'processing';
        }
        notify_user(
            $conn,
            $userId,
            'order_approved',
            "Payment confirmed for order #$number",
            'Your product payment has been confirmed. We are preparing your order.',
            $link
        );
    }

    // Fulfilment milestones — only notify on a real transition.
    $newStatus = $order['status'];
    if (array_key_exists('status', $body) && $newStatus !== $current['status']) {
        $messages = [
            'shipped'   => ['order_shipped',   'Your order has shipped',   "Order #$number is on its way."],
            'delivered' => ['order_delivered', 'Your order was delivered', "Order #$number has been delivered. Thank you for your purchase."],
            'cancelled' => ['order_cancelled', 'Your order was cancelled', "Order #$number has been cancelled."],
        ];
        if (isset($messages[$newStatus])) {
            [$type, $title, $text] = $messages[$newStatus];
            notify_user($conn, $userId, $type, $title, $text, $link);
        }
    }

    echo json_encode(['ok' => true, 'order' => $order]);
    exit;
}

/* ── GET — list orders ──────────────────────────────────────────────── */
$search         = trim($_GET['search'] ?? '');
$status         = trim($_GET['status'] ?? '');
$paymentStatus  = trim($_GET['payment_status'] ?? '');
$page           = max(1, (int)($_GET['page'] ?? 1));
$limit          = 20;
$offset         = ($page - 1) * $limit;

$where  = ['1=1'];
$params = [];

if ($search !== '') {
    $like    = "%$search%";
    $where[] = "(po.order_number LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?
                 OR EXISTS (
                     SELECT 1 FROM order_items oi
                     JOIN products p ON p.id = oi.product_id
                     WHERE oi.order_id = po.id AND p.name LIKE ?
                 ))";
    array_push($params, $like, $like, $like, $like);
}

if ($status !== '') {
    $where[]  = 'po.status = ?';
    $params[] = $status;
}

if ($paymentStatus !== '') {
    $where[]  = 'po.payment_status = ?';
    $params[] = $paymentStatus;
}

$whereSQL = implode(' AND ', $where);

$countStmt = $conn->prepare(
    "SELECT COUNT(DISTINCT po.id)
     FROM product_orders po
     LEFT JOIN users u ON u.id = po.user_id
     WHERE $whereSQL"
);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$listStmt = $conn->prepare(
    "SELECT po.id, po.user_id, po.order_number, po.total_amount, po.status, po.payment_status,
            po.payment_method, po.shipping_address, po.notes, po.created_at, po.updated_at,
            u.full_name, u.email, u.phone
     FROM product_orders po
     LEFT JOIN users u ON u.id = po.user_id
     WHERE $whereSQL
     ORDER BY po.created_at DESC, po.id DESC
     LIMIT $limit OFFSET $offset"
);
$listStmt->execute($params);
$orders = attachItems($conn, $listStmt->fetchAll(PDO::FETCH_ASSOC));

$sumStmt = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'pending')    AS pending,
        SUM(status = 'processing') AS processing,
        SUM(status = 'shipped')    AS shipped,
        SUM(status = 'delivered')  AS delivered,
        SUM(status = 'cancelled')  AS cancelled,
        SUM(payment_status = 'paid') AS paid,
        COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END), 0) AS revenue
     FROM product_orders"
);
$summary = $sumStmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'orders'  => $orders,
    'total'   => $total,
    'page'    => $page,
    'pages'   => max(1, (int)ceil($total / $limit)),
    'summary' => $summary,
]);
