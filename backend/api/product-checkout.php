<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$body             = json_decode(file_get_contents('php://input'), true);
$cart             = $body['cart'] ?? null;
$shipping_address = trim($body['shipping_address'] ?? '');
$notes            = trim($body['notes'] ?? '');
$payment_method   = in_array($body['payment_method'] ?? '', ['mobile_money', 'bank_transfer', 'card', 'cash'], true)
    ? $body['payment_method'] : 'mobile_money';

if (!is_array($cart) || count($cart) === 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Your cart is empty.']);
    exit;
}

if ($shipping_address === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Shipping address is required.']);
    exit;
}

$uid = getUserId();
$db  = (new Database())->getConnection();

try {
    $db->beginTransaction();

    // Resolve products and recompute the total from DB prices — never trust client totals
    $resolved     = [];
    $server_total = 0;
    foreach ($cart as $item) {
        $item_id = (int)($item['id'] ?? 0);
        $qty     = max(1, (int)($item['quantity'] ?? 1));
        if (!$item_id) continue;

        $stmt = $db->prepare("SELECT id, name, price, stock_quantity FROM products WHERE id = ? AND is_active = 1");
        $stmt->execute([$item_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$product) {
            throw new Exception('One of the products in your cart is no longer available.');
        }
        $resolved[] = ['product' => $product, 'qty' => $qty];
        $server_total += (float)$product['price'] * $qty;
    }

    if (count($resolved) === 0) {
        throw new Exception('Your cart contains no valid products.');
    }

    $order_number = 'ORD-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

    $stmt = $db->prepare("INSERT INTO product_orders (user_id, order_number, total_amount, payment_method, shipping_address, notes) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$uid, $order_number, $server_total, $payment_method, $shipping_address, $notes]);
    $order_id = $db->lastInsertId();

    // Add order items from the validated cart; never oversell stock
    foreach ($resolved as $entry) {
        $product = $entry['product'];
        $qty     = $entry['qty'];

        if ($product['stock_quantity'] !== null) {
            $stock = $db->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ? AND stock_quantity >= ?");
            $stock->execute([$qty, $product['id'], $qty]);
            if ($stock->rowCount() === 0) {
                throw new Exception("Not enough stock for {$product['name']}");
            }
        }

        $stmt = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$order_id, $product['id'], $qty, $product['price'], $product['price'] * $qty]);
    }

    $db->commit();

    echo json_encode([
        'success'      => true,
        'order_number' => $order_number,
        'total_amount' => $server_total,
    ]);
} catch (Exception $e) {
    $db->rollBack();
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
