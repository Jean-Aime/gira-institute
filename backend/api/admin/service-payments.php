<?php
require_once '../../includes/session.php';
apiRequireRole(['admin']);
require_once '../../config/database.php';
header('Content-Type: application/json');

$conn = (new Database())->getConnection();

try {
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
} catch (PDOException $e) {}

$stats = $conn->query("SELECT
    COUNT(*) as total_payments,
    COALESCE(SUM(amount),0) as total_revenue,
    COUNT(CASE WHEN DATE(payment_date)=CURDATE() THEN 1 END) as today_payments,
    COALESCE(SUM(CASE WHEN DATE(payment_date)=CURDATE() THEN amount ELSE 0 END),0) as today_revenue
    FROM service_payments WHERE status='completed'")->fetch(PDO::FETCH_ASSOC);

$payments = $conn->query("SELECT sp.*, sr.title as service_title, u.full_name as user_name, u.email as user_email
    FROM service_payments sp
    LEFT JOIN service_requests sr ON sp.service_request_id=sr.id
    LEFT JOIN users u ON sp.user_id=u.id
    ORDER BY sp.payment_date DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['stats' => $stats, 'payments' => $payments]);
