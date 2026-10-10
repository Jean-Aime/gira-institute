<?php
require_once '../includes/session.php';
checkAdminOrManager();
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Create service_payments table if not exists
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
} catch (PDOException $e) {
    // Table creation failed
}

// Get payment statistics
$stats_query = "SELECT 
    COUNT(*) as total_payments,
    SUM(amount) as total_revenue,
    COUNT(CASE WHEN DATE(payment_date) = CURDATE() THEN 1 END) as today_payments,
    SUM(CASE WHEN DATE(payment_date) = CURDATE() THEN amount ELSE 0 END) as today_revenue
    FROM service_payments WHERE status = 'completed'";
$stmt = $conn->prepare($stats_query);
$stmt->execute();
$payment_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent payments
$query = "SELECT sp.*, sr.title as service_title, u.full_name as user_name, u.email as user_email
          FROM service_payments sp
          LEFT JOIN service_requests sr ON sp.service_request_id = sr.id
          LEFT JOIN users u ON sp.user_id = u.id
          ORDER BY sp.payment_date DESC LIMIT 50";
$stmt = $conn->prepare($query);
$stmt->execute();
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Payments - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard">
        <div class="sidebar">
            <div class="sidebar-header">
                <h3>GIRA Admin</h3>
                <p>Payment Management</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="service-requests.php"><i class="fas fa-tasks"></i> Service Requests</a></li>
                <li><a href="service-payments.php" class="active"><i class="fas fa-money-bill"></i> Payments</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="page-header">
                <h1>Service Payments</h1>
                <p>Track and manage all service payment transactions</p>
            </div>

            <!-- Payment Statistics -->
            <div class="dashboard-stats-grid">
                <div class="stat-card stat-success">
                    <div class="stat-icon">💰</div>
                    <div class="stat-content">
                        <h3>Total Revenue</h3>
                        <div class="stat-number">RWF <?php echo number_format($payment_stats['total_revenue'] ?? 0); ?></div>
                        <div class="stat-detail"><?php echo $payment_stats['total_payments'] ?? 0; ?> payments</div>
                    </div>
                </div>
                
                <div class="stat-card stat-info">
                    <div class="stat-icon">📅</div>
                    <div class="stat-content">
                        <h3>Today's Revenue</h3>
                        <div class="stat-number">RWF <?php echo number_format($payment_stats['today_revenue'] ?? 0); ?></div>
                        <div class="stat-detail"><?php echo $payment_stats['today_payments'] ?? 0; ?> payments</div>
                    </div>
                </div>
                
                <div class="stat-card stat-primary">
                    <div class="stat-icon">📊</div>
                    <div class="stat-content">
                        <h3>Average Payment</h3>
                        <div class="stat-number">RWF <?php echo $payment_stats['total_payments'] > 0 ? number_format($payment_stats['total_revenue'] / $payment_stats['total_payments']) : 0; ?></div>
                        <div class="stat-detail">per transaction</div>
                    </div>
                </div>
                
                <div class="stat-card stat-warning">
                    <div class="stat-icon">🔄</div>
                    <div class="stat-content">
                        <h3>Recent Activity</h3>
                        <div class="stat-number"><?php echo count($payments); ?></div>
                        <div class="stat-detail">recent payments</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Recent Service Payments</h3>
                    <p>All completed service payment transactions</p>
                </div>
                
                <?php if (empty($payments)): ?>
                <div class="empty-state">
                    <i class="fas fa-money-bill empty-icon"></i>
                    <h3>No Payments Recorded</h3>
                    <p>Service payments will appear here when customers complete transactions</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Payment ID</th>
                                <th>Customer</th>
                                <th>Service</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td>
                                    <strong>#<?php echo str_pad($payment['id'], 6, '0', STR_PAD_LEFT); ?></strong>
                                    <br><small style="color: #6c757d;"><?php echo htmlspecialchars($payment['payment_reference'] ?? 'N/A'); ?></small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($payment['user_name']); ?></strong>
                                    <br><small style="color: #6c757d;"><?php echo htmlspecialchars($payment['user_email']); ?></small>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($payment['service_title'] ?? 'Custom Service'); ?>
                                    <br><small style="color: #6c757d;">Request #<?php echo $payment['service_request_id']; ?></small>
                                </td>
                                <td>
                                    <strong style="color: #28a745;">RWF <?php echo number_format($payment['amount']); ?></strong>
                                </td>
                                <td>
                                    <span style="background: #e9ecef; color: #495057; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.75rem; text-transform: uppercase;">
                                        <?php echo htmlspecialchars($payment['payment_method'] ?? 'Online'); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($payment['payment_date'])); ?>
                                    <br><small style="color: #6c757d;"><?php echo date('g:i A', strtotime($payment['payment_date'])); ?></small>
                                </td>
                                <td>
                                    <span class="status-badge status-active">✅ Completed</span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>