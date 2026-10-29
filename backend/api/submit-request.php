<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../config/database.php';

header('Content-Type: application/json');

// Creates a service request and an order — same-origin submissions only.
require_once __DIR__ . '/../includes/origin-guard.php';
reject_untrusted_origin();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to submit a request.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$service_id = $_POST['service_id'] ?? 0;
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$requirements = trim($_POST['requirements'] ?? '');
$urgency = $_POST['urgency'] ?? 'medium';
$budget_range = trim($_POST['budget_range'] ?? '');
$deadline = $_POST['deadline'] ?? null;

if (empty($title) || empty($description)) {
    echo json_encode(['success' => false, 'message' => 'Title and description are required.']);
    exit();
}

try {
    // Get service details for pricing
    $service_query = "SELECT * FROM services WHERE id = ?";
    $service_stmt = $conn->prepare($service_query);
    $service_stmt->execute([$service_id]);
    $service = $service_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$service) {
        echo json_encode(['success' => false, 'message' => 'Service not found.']);
        exit();
    }
    
    // Get user details
    $user_query = "SELECT * FROM users WHERE id = ?";
    $user_stmt = $conn->prepare($user_query);
    $user_stmt->execute([$_SESSION['user_id']]);
    $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Start transaction
    $conn->beginTransaction();
    
    // Create service request
    $request_query = "INSERT INTO service_requests (user_id, service_id, request_type, title, description, requirements, urgency, budget_range, deadline, status, created_at) 
                      VALUES (?, ?, 'service', ?, ?, ?, ?, ?, ?, 'pending', NOW())";
    $request_stmt = $conn->prepare($request_query);
    $request_stmt->execute([
        $_SESSION['user_id'],
        $service_id,
        $title,
        $description,
        $requirements,
        $urgency,
        $budget_range,
        $deadline ?: null
    ]);
    
    $request_id = $conn->lastInsertId();
    
    // Create order for payment
    $invoice_number = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
    $amount = $service['base_price'] > 0 ? $service['base_price'] : 0;
    
    $order_query = "INSERT INTO orders (user_id, customer_name, customer_email, service_id, order_type, amount, currency, payment_status, status, invoice_number, order_status, created_at) 
                    VALUES (?, ?, ?, ?, 'service', ?, 'RWF', 'pending', 'pending', ?, 'pending', NOW())";
    $order_stmt = $conn->prepare($order_query);
    $order_stmt->execute([
        $_SESSION['user_id'],
        $user['full_name'],
        $user['email'],
        $service_id,
        $amount,
        $invoice_number
    ]);
    
    $order_id = $conn->lastInsertId();
    
    // Commit transaction
    $conn->commit();
    
    // Hand the caller straight to the React payment page for this request instead of
    // bouncing out of the SPA into the legacy checkout.php page.
    echo json_encode([
        'success' => true,
        'message' => 'Request submitted successfully!',
        'service_request_id' => (int)$request_id,
        'order_id' => (int)$order_id,
        'redirect' => '/service-pay/' . (int)$request_id
    ]);
} catch (PDOException $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Error submitting request. Please try again.']);
}
?>