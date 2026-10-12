<?php
session_start();
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Get recent orders
$stmt = $conn->query("SELECT o.*, u.full_name, u.email,
                      CASE
                          WHEN o.course_id IS NOT NULL THEN c.title
                          WHEN o.service_id IS NOT NULL THEN s.name
                          ELSE 'Unknown'
                      END as item_name,
                      CASE
                          WHEN o.course_id IS NOT NULL THEN 'Course'
                          WHEN o.service_id IS NOT NULL THEN 'Service'
                          ELSE 'Unknown'
                      END as order_type
                      FROM orders o
                      LEFT JOIN users u ON o.user_id = u.id
                      LEFT JOIN courses c ON o.course_id = c.id
                      LEFT JOIN services s ON o.service_id = s.id
                      ORDER BY o.order_date DESC
                      LIMIT 10");
$recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats = $conn->query("SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid_orders,
    SUM(CASE WHEN course_id IS NOT NULL THEN 1 ELSE 0 END) as course_orders,
    SUM(CASE WHEN service_id IS NOT NULL THEN 1 ELSE 0 END) as service_orders,
    SUM(amount) as total_revenue
    FROM orders")->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order System Test - GIRA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; padding: 2rem; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 2rem; border-radius: 12px; margin-bottom: 2rem; }
        .header h1 { font-size: 2rem; margin-bottom: 0.5rem; }
        .header p { opacity: 0.9; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .stat-card h3 { font-size: 0.9rem; color: #666; margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 1px; }
        .stat-card .number { font-size: 2rem; font-weight: bold; color: #667eea; }
        .card { background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 2rem; }
        .card h2 { color: #333; margin-bottom: 1.5rem; }
        .info-box { background: #e3f2fd; border-left: 4px solid #2196f3; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; }
        .success-box { background: #d1fae5; border-left: 4px solid #059669; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; }
        .warning-box { background: #fef3cd; border-left: 4px solid #f59e0b; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; }
        .btn { display: inline-block; padding: 0.75rem 1.5rem; background: #667eea; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.3s; }
        .btn:hover { background: #5568d3; transform: translateY(-2px); }
        .btn-success { background: #059669; }
        .btn-success:hover { background: #047857; }
        .btn-whatsapp { background: #25D366; }
        .btn-whatsapp:hover { background: #20ba5a; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid #e5e7eb; }
        th { background: #f8f9fa; font-weight: 600; color: #374151; }
        .badge { padding: 0.25rem 0.75rem; border-radius: 12px; font-size: 0.85rem; font-weight: 600; }
        .badge-course { background: #dbeafe; color: #1e40af; }
        .badge-service { background: #fef3cd; color: #92400e; }
        .badge-paid { background: #d1fae5; color: #059669; }
        .badge-pending { background: #fee2e2; color: #dc2626; }
        .test-section { background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 1rem; }
        .test-section h4 { color: #374151; margin-bottom: 1rem; }
        .test-steps { list-style: none; padding-left: 0; }
        .test-steps li { padding: 0.5rem 0; padding-left: 2rem; position: relative; }
        .test-steps li:before { content: "✓"; position: absolute; left: 0; color: #059669; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🛒 Order & WhatsApp Notification System</h1>
            <p>Testing Dashboard - Verify your order system is working correctly</p>
        </div>

        <div class="success-box">
            <strong>✅ System Status: OPERATIONAL</strong><br>
            WhatsApp notifications are configured to send to: <strong>+250788663754</strong>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Orders</h3>
                <div class="number"><?php echo number_format($stats['total_orders']); ?></div>
            </div>
            <div class="stat-card">
                <h3>Paid Orders</h3>
                <div class="number"><?php echo number_format($stats['paid_orders']); ?></div>
            </div>
            <div class="stat-card">
                <h3>Course Orders</h3>
                <div class="number"><?php echo number_format($stats['course_orders']); ?></div>
            </div>
            <div class="stat-card">
                <h3>Service Orders</h3>
                <div class="number"><?php echo number_format($stats['service_orders']); ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Revenue</h3>
                <div class="number">RWF <?php echo number_format($stats['total_revenue']); ?></div>
            </div>
        </div>

        <div class="card">
            <h2>📱 WhatsApp Integration Test</h2>
            <div class="info-box">
                <strong>Test the WhatsApp notification:</strong><br>
                Click the button below to see what customers and admin will see when an order is placed.
            </div>
            <a href="https://wa.me/250788663754?text=🛒%20*TEST%20ORDER%20NOTIFICATION*%0A%0A📋%20Order:%20TEST-2024-0001%0A👤%20Customer:%20Test%20User%0A📧%20Email:%20test@example.com%0A💰%20Amount:%20RWF%2050,000%0A💳%20Payment:%20MOBILE%20MONEY%0A📦%20Type:%20Course%20Enrollment%0A%0A📦%20Items:%0A-%20Test%20Course%0A%0A⚠️%20*WAITING%20FOR%20PAYMENT%20SCREENSHOT*%0ACustomer%20should%20send%20proof%20of%20payment" 
               target="_blank" class="btn btn-whatsapp">
                <i class="fab fa-whatsapp"></i> Test WhatsApp Notification
            </a>
        </div>

        <div class="card">
            <h2>🧪 How to Test the System</h2>
            
            <div class="test-section">
                <h4>Test 1: Course Enrollment</h4>
                <ul class="test-steps">
                    <li>Go to <a href="courses.php">Courses Page</a></li>
                    <li>Click on any course</li>
                    <li>Click "Enroll Now" button</li>
                    <li>Select a payment method</li>
                    <li>Click "Enroll Now - RWF XXXX"</li>
                    <li>WhatsApp should open automatically</li>
                    <li>Check <a href="admin/orders.php">Admin Orders</a> for the new order</li>
                </ul>
                <a href="courses.php" class="btn">Start Course Test</a>
            </div>

            <div class="test-section">
                <h4>Test 2: Service Request</h4>
                <ul class="test-steps">
                    <li>Go to <a href="services.php">Services Page</a></li>
                    <li>Click on any service</li>
                    <li>Click "Request Service" button</li>
                    <li>Fill out the service request form</li>
                    <li>Submit the request</li>
                    <li>Select a payment method</li>
                    <li>Click "Pay Now"</li>
                    <li>WhatsApp should open automatically</li>
                    <li>Check <a href="admin/orders.php">Admin Orders</a> and <a href="admin/service-requests.php">Service Requests</a></li>
                </ul>
                <a href="services.php" class="btn">Start Service Test</a>
            </div>
        </div>

        <div class="card">
            <h2>📋 Recent Orders</h2>
            <?php if (empty($recent_orders)): ?>
                <div class="warning-box">
                    <strong>No orders yet!</strong><br>
                    Create a test order using the steps above to see orders appear here.
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Item</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_orders as $order): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($order['full_name'] ?? 'Unknown'); ?></strong><br>
                                <small style="color: #666;"><?php echo htmlspecialchars($order['email']); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($order['item_name']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo strtolower($order['order_type']); ?>">
                                    <?php echo $order['order_type']; ?>
                                </span>
                            </td>
                            <td><strong>RWF <?php echo number_format($order['amount']); ?></strong></td>
                            <td>
                                <span class="badge badge-<?php echo $order['payment_status']; ?>">
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($order['order_date'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>🔗 Quick Links</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <a href="admin/orders.php" class="btn">View All Orders</a>
                <a href="admin/service-requests.php" class="btn">Service Requests</a>
                <a href="courses.php" class="btn btn-success">Browse Courses</a>
                <a href="services.php" class="btn btn-success">Browse Services</a>
            </div>
        </div>

        <div class="info-box">
            <strong>📖 Full Documentation:</strong> See <code>ORDER_WHATSAPP_SYSTEM_GUIDE.md</code> for complete details
        </div>
    </div>
</body>
</html>
