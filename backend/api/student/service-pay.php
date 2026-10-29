<?php
require_once __DIR__ . '/../../includes/session.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
require_once __DIR__ . '/../../config/cors.php';
cors('GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

if (!isset($_SESSION['user_id'])) {
    http_response_code(401); echo json_encode(['error' => 'Not authenticated']); exit;
}

$db   = new Database();
$conn = $db->getConnection();
$uid  = (int)$_SESSION['user_id'];

$request_id = (int)($_GET['id'] ?? json_decode(file_get_contents('php://input'), true)['id'] ?? 0);
if (!$request_id) { http_response_code(400); echo json_encode(['error' => 'Request ID is required']); exit; }

// GET — request details for the payment page
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $conn->prepare(
        "SELECT sr.id, sr.title, sr.status,
                COALESCE(sr.payment_status, 'pending') AS payment_status,
                COALESCE(s.base_price, sr.base_price, 0) AS base_price,
                s.name AS service_name, sc.name AS category_name, sr.created_at
         FROM service_requests sr
         LEFT JOIN services s ON sr.service_id = s.id
         LEFT JOIN service_categories sc ON s.category_id = sc.id
         WHERE sr.id = ? AND sr.user_id = ?"
    );
    $stmt->execute([$request_id, $uid]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) { http_response_code(404); echo json_encode(['error' => 'Service request not found']); exit; }
    echo json_encode(['request' => $row]);
    exit;
}

// POST — record payment (ownership + pending-payment enforced server-side)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body            = json_decode(file_get_contents('php://input'), true);
    $payment_method  = trim($body['payment_method'] ?? '');
    // Mobile Money and Bank Transfer are the only supported options; both are
    // verified by staff after the buyer sends proof. Do not accept a card /
    // online method here until a gateway can actually take the payment.
    $allowed_methods = ['mobile_money', 'bank_transfer'];
    if (!in_array($payment_method, $allowed_methods, true)) {
        http_response_code(400); echo json_encode(['error' => 'Invalid payment method']); exit;
    }

    try {
        $stmt = $conn->prepare(
            "SELECT sr.id, COALESCE(s.base_price, sr.base_price, 0) AS base_price,
                    COALESCE(sr.payment_status, 'pending') AS payment_status
             FROM service_requests sr
             LEFT JOIN services s ON sr.service_id = s.id
             WHERE sr.id = ? AND sr.user_id = ?"
        );
        $stmt->execute([$request_id, $uid]);
        $req = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$req)      { http_response_code(404); echo json_encode(['error' => 'Service request not found']); exit; }
        if ($req['payment_status'] === 'paid') { http_response_code(409); echo json_encode(['error' => 'This request is already paid']); exit; }

        // Amount comes from the database — never from the client
        $amount = (float)$req['base_price'];
        $reference = 'PAY_' . time() . '_' . $request_id;

        $conn->beginTransaction();

        $conn->prepare("UPDATE service_requests SET payment_status = 'paid', payment_date = NOW() WHERE id = ? AND user_id = ?")
             ->execute([$request_id, $uid]);

        // Table exists in deployments running the admin service-payments module; idempotent guard kept from legacy flow
        $conn->exec("CREATE TABLE IF NOT EXISTS service_payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            service_request_id INT NOT NULL,
            user_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            payment_method VARCHAR(50),
            payment_reference VARCHAR(100),
            payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            status ENUM('pending','completed','failed') DEFAULT 'completed'
        )");

        $conn->prepare("INSERT INTO service_payments (service_request_id, user_id, amount, payment_method, payment_reference)
                        VALUES (?, ?, ?, ?, ?)")
             ->execute([$request_id, $uid, $amount, $payment_method, $reference]);

        $conn->commit();
        echo json_encode(['success' => true, 'reference' => $reference, 'amount' => $amount]);
    } catch (PDOException $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        error_log('Service payment error: ' . $e->getMessage());
        http_response_code(500); echo json_encode(['error' => 'Payment processing failed']);
    }
    exit;
}

http_response_code(405); echo json_encode(['error' => 'Method not allowed']);
