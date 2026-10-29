<?php
session_start();
require_once '../includes/auth.php';
require_once '../config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Get user's orders with enhanced details
$orders = [];
try {
    $query = "SELECT o.*, 
                CASE 
                    WHEN o.course_id IS NOT NULL THEN c.title
                    WHEN o.service_id IS NOT NULL THEN CONCAT('Service: ', s.name)
                    ELSE 'Unknown Item'
                END as item_name,
                CASE 
                    WHEN o.course_id IS NOT NULL THEN 'course'
                    WHEN o.service_id IS NOT NULL THEN 'service'
                    ELSE 'unknown'
                END as item_type,
                CASE 
                    WHEN o.course_id IS NOT NULL THEN c.image_url
                    ELSE NULL
                END as item_image,
                CASE 
                    WHEN o.course_id IS NOT NULL THEN c.description
                    WHEN o.service_id IS NOT NULL THEN s.description
                    ELSE NULL
                END as item_description
              FROM orders o
              LEFT JOIN courses c ON o.course_id = c.id
              LEFT JOIN services s ON o.service_id = s.id
              LEFT JOIN service_requests sr ON sr.service_id = o.service_id AND sr.user_id = o.user_id
              WHERE o.user_id = ?
              ORDER BY o.order_date DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orders = [];
}

// Calculate order statistics
$stats = [
    'total_orders' => count($orders),
    'paid_orders' => 0,
    'pending_orders' => 0,
    'total_amount' => 0,
    'total_paid' => 0,
    'course_orders' => 0,
    'service_orders' => 0
];

foreach ($orders as $order) {
    $stats['total_amount'] += $order['amount'];
    
    if ($order['payment_status'] === 'paid') {
        $stats['paid_orders']++;
        $stats['total_paid'] += $order['amount'];
    } else {
        $stats['pending_orders']++;
    }
    
    if ($order['item_type'] === 'course') {
        $stats['course_orders']++;
    } elseif ($order['item_type'] === 'service') {
        $stats['service_orders']++;
    }
}

// Get recent payment activity
$recent_payments = [];
try {
    $query = "SELECT o.*, 
                CASE 
                    WHEN o.course_id IS NOT NULL THEN c.title
                    WHEN o.service_id IS NOT NULL THEN CONCAT('Service: ', s.name)
                    ELSE 'Unknown Item'
                END as item_name
              FROM orders o
              LEFT JOIN courses c ON o.course_id = c.id
              LEFT JOIN services s ON o.service_id = s.id
              LEFT JOIN service_requests sr ON sr.service_id = o.service_id AND sr.user_id = o.user_id
              WHERE o.user_id = ? AND o.payment_status = 'paid'
              ORDER BY o.paid_at DESC LIMIT 5";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $recent_payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recent_payments = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - GIRA E-Learning</title>
    <link rel="stylesheet" href="../assets/css/student-portal-pro.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" onclick="toggleSidebar()">☰</button>
    
    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3>Student Portal</h3>
                <p><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard-pro.php">📊 Dashboard</a></li>
                <li><a href="my-courses-pro.php">📚 My Courses</a></li>
                <li><a href="my-services-pro.php">🛠️ My Services</a></li>
                <li><a href="certificates-pro.php">🏆 Certificates</a></li>
                <li><a href="orders-pro.php" class="active">📋 Orders</a></li>
                <li><a href="shared-resources.php">📁 Shared Resources</a></li>
                <li><a href="chat.php">💬 Chat with Admin</a></li>
                <li><a href="profile-pro.php">👤 Profile</a></li>
                <li><a href="../courses.php">🔍 Browse Courses</a></li>
                <li><a href="../logout.php">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1>Order History</h1>
                <div class="header-actions">
                    <a href="../courses.php" class="btn btn-outline">Browse Courses</a>
                    <a href="../services.php" class="btn">Browse Services</a>
                </div>
            </div>

            <!-- Order Statistics -->
            <div class="dashboard-stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-card-content">
                        <div class="stat-icon">📋</div>
                        <div class="stat-content">
                            <h3>Total Orders</h3>
                            <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-success">
                    <div class="stat-card-content">
                        <div class="stat-icon">✅</div>
                        <div class="stat-content">
                            <h3>Paid Orders</h3>
                            <div class="stat-number"><?php echo $stats['paid_orders']; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-warning">
                    <div class="stat-card-content">
                        <div class="stat-icon">⏳</div>
                        <div class="stat-content">
                            <h3>Pending Payment</h3>
                            <div class="stat-number"><?php echo $stats['pending_orders']; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-info">
                    <div class="stat-card-content">
                        <div class="stat-icon">💰</div>
                        <div class="stat-content">
                            <h3>Total Invested</h3>
                            <div class="stat-number">RWF <?php echo number_format($stats['total_paid']); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (empty($orders)): ?>
            <!-- Empty State -->
            <div class="empty-state">
                <div class="empty-icon">📋</div>
                <h3>No Orders Yet</h3>
                <p>Start your learning journey by enrolling in courses or requesting professional services</p>
                <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 2rem;">
                    <a href="../courses.php" class="btn">Browse Courses</a>
                    <a href="../services.php" class="btn btn-outline">Browse Services</a>
                </div>
            </div>
            <?php else: ?>
            
            <!-- Order Summary Cards -->
            <div class="order-summary-section">
                <div class="summary-cards">
                    <div class="summary-card">
                        <div class="summary-icon">📚</div>
                        <div class="summary-content">
                            <h4>Course Orders</h4>
                            <p><?php echo $stats['course_orders']; ?> orders</p>
                        </div>
                    </div>
                    
                    <div class="summary-card">
                        <div class="summary-icon">🛠️</div>
                        <div class="summary-content">
                            <h4>Service Orders</h4>
                            <p><?php echo $stats['service_orders']; ?> orders</p>
                        </div>
                    </div>
                    
                    <div class="summary-card">
                        <div class="summary-icon">💳</div>
                        <div class="summary-content">
                            <h4>Payment Success Rate</h4>
                            <p><?php echo $stats['total_orders'] > 0 ? round(($stats['paid_orders'] / $stats['total_orders']) * 100) : 0; ?>%</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter and Search -->
            <div class="orders-controls">
                <div class="filter-tabs-container">
                    <div class="filter-tabs">
                        <button class="filter-tab active" onclick="filterOrders('all')">All Orders</button>
                        <button class="filter-tab" onclick="filterOrders('paid')">Paid</button>
                        <button class="filter-tab" onclick="filterOrders('unpaid')">Pending</button>
                        <button class="filter-tab" onclick="filterOrders('course')">Courses</button>
                        <button class="filter-tab" onclick="filterOrders('service')">Services</button>
                    </div>
                </div>
                
                <div class="search-container">
                    <input type="text" id="orderSearch" placeholder="Search orders..." 
                           onkeyup="searchOrders()" class="search-input">
                </div>
            </div>

            <!-- Orders List -->
            <div class="orders-section">
                <div class="orders-list" id="ordersList">
                    <?php foreach ($orders as $order): ?>
                    <div class="order-card fade-in" 
                         data-status="<?php echo $order['payment_status']; ?>" 
                         data-type="<?php echo $order['item_type']; ?>"
                         data-name="<?php echo strtolower($order['item_name']); ?>">
                        
                        <div class="order-header">
                            <div class="order-info">
                                <div class="order-item">
                                    <div class="item-image">
                                        <?php if ($order['item_image']): ?>
                                        <img src="../<?php echo htmlspecialchars($order['item_image']); ?>" alt="Item">
                                        <?php else: ?>
                                        <div class="placeholder-image">
                                            <?php echo $order['item_type'] === 'course' ? '📚' : '🛠️'; ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="item-details">
                                        <h4><?php echo htmlspecialchars($order['item_name']); ?></h4>
                                        <p class="item-type-badge">
                                            <span class="type-icon"><?php echo $order['item_type'] === 'course' ? '📚' : '🛠️'; ?></span>
                                            <?php echo ucfirst($order['item_type']); ?>
                                        </p>
                                        <?php if ($order['item_description']): ?>
                                        <p class="item-description">
                                            <?php echo htmlspecialchars(substr($order['item_description'], 0, 100)) . '...'; ?>
                                        </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="order-status-section">
                                <div class="order-amount">
                                    <span class="amount-label">Amount</span>
                                    <span class="amount-value">RWF <?php echo number_format($order['amount']); ?></span>
                                </div>
                                <span class="status-badge status-<?php echo $order['payment_status']; ?>">
                                    <?php if ($order['payment_status'] === 'paid'): ?>
                                    <span class="status-icon">✅</span> Paid
                                    <?php else: ?>
                                    <span class="status-icon">⏳</span> Pending
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="order-details">
                            <div class="order-meta-grid">
                                <div class="meta-group">
                                    <div class="meta-item">
                                        <span class="meta-label">Order ID</span>
                                        <span class="meta-value">#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></span>
                                    </div>
                                    <div class="meta-item">
                                        <span class="meta-label">Order Date</span>
                                        <span class="meta-value"><?php echo date('M j, Y g:i A', strtotime($order['order_date'])); ?></span>
                                    </div>
                                </div>
                                
                                <div class="meta-group">
                                    <div class="meta-item">
                                        <span class="meta-label">Payment Method</span>
                                        <span class="meta-value"><?php echo ucfirst($order['payment_method']); ?></span>
                                    </div>
                                    <?php if ($order['payment_date']): ?>
                                    <div class="meta-item">
                                        <span class="meta-label">Payment Date</span>
                                        <span class="meta-value"><?php echo date('M j, Y g:i A', strtotime($order['payment_date'])); ?></span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Order Timeline -->
                            <div class="order-timeline">
                                <div class="timeline-item completed">
                                    <div class="timeline-icon">📝</div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">Order Placed</div>
                                        <div class="timeline-date"><?php echo date('M j, Y g:i A', strtotime($order['order_date'])); ?></div>
                                    </div>
                                </div>
                                
                                <?php if ($order['payment_status'] === 'paid'): ?>
                                <div class="timeline-item completed">
                                    <div class="timeline-icon">💳</div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">Payment Confirmed</div>
                                        <div class="timeline-date"><?php echo date('M j, Y g:i A', strtotime($order['payment_date'])); ?></div>
                                    </div>
                                </div>
                                
                                <div class="timeline-item completed">
                                    <div class="timeline-icon">✅</div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">Access Granted</div>
                                        <div class="timeline-date">Immediate</div>
                                    </div>
                                </div>
                                <?php else: ?>
                                <div class="timeline-item pending">
                                    <div class="timeline-icon">⏳</div>
                                    <div class="timeline-content">
                                        <div class="timeline-title">Awaiting Payment</div>
                                        <div class="timeline-date">Pending</div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Order Actions -->
                            <div class="order-actions">
                                <?php if ($order['payment_status'] === 'unpaid'): ?>
                                <a href="../checkout.php?order_id=<?php echo $order['id']; ?>" class="btn order-action-btn">
                                    <span>💳</span> Complete Payment
                                </a>
                                <button class="btn btn-outline order-action-btn" onclick="cancelOrder(<?php echo $order['id']; ?>)">
                                    <span>❌</span> Cancel Order
                                </button>
                                <?php else: ?>
                                <?php if ($order['item_type'] === 'course'): ?>
                                <a href="course-pro.php?id=<?php echo $order['course_id']; ?>" class="btn order-action-btn">
                                    <span>📚</span> Start Learning
                                </a>
                                <?php endif; ?>
                                <button class="btn btn-outline order-action-btn" onclick="downloadInvoice(<?php echo $order['id']; ?>)">
                                    <span>📄</span> Download Invoice
                                </button>
                                <?php endif; ?>
                                
                                <button class="btn btn-outline order-action-btn" onclick="viewOrderDetails(<?php echo $order['id']; ?>)">
                                    <span>👁️</span> View Details
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Recent Payments Section -->
            <?php if (!empty($recent_payments)): ?>
            <div class="recent-payments-section">
                <div class="card">
                    <div class="card-header">
                        <h3>💳 Recent Payments</h3>
                        <p>Your latest successful transactions</p>
                    </div>
                    
                    <div class="payments-list">
                        <?php foreach ($recent_payments as $payment): ?>
                        <div class="payment-item">
                            <div class="payment-icon">✅</div>
                            <div class="payment-content">
                                <div class="payment-title"><?php echo htmlspecialchars($payment['item_name']); ?></div>
                                <div class="payment-date"><?php echo date('M j, Y', strtotime($payment['payment_date'])); ?></div>
                            </div>
                            <div class="payment-amount">RWF <?php echo number_format($payment['amount']); ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>

    <script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('active');
    }

    function filterOrders(filter) {
        const cards = document.querySelectorAll('.order-card');
        const tabs = document.querySelectorAll('.filter-tab');
        
        tabs.forEach(tab => tab.classList.remove('active'));
        event.target.classList.add('active');
        
        cards.forEach(card => {
            const status = card.dataset.status;
            const type = card.dataset.type;
            
            let show = false;
            
            switch(filter) {
                case 'all':
                    show = true;
                    break;
                case 'paid':
                    show = status === 'paid';
                    break;
                case 'unpaid':
                    show = status === 'unpaid';
                    break;
                case 'course':
                    show = type === 'course';
                    break;
                case 'service':
                    show = type === 'service';
                    break;
            }
            
            if (show) {
                card.style.display = 'block';
                card.classList.add('fade-in');
            } else {
                card.style.display = 'none';
            }
        });
    }

    function searchOrders() {
        const searchTerm = document.getElementById('orderSearch').value.toLowerCase();
        const cards = document.querySelectorAll('.order-card');
        
        cards.forEach(card => {
            const name = card.dataset.name;
            if (name.includes(searchTerm)) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    function cancelOrder(orderId) {
        if (confirm('Are you sure you want to cancel this order?')) {
            // Add AJAX call to cancel order
            showNotification('Order cancellation request submitted');
        }
    }

    function downloadInvoice(orderId) {
        window.open(`invoice.php?order_id=${orderId}`, '_blank');
    }

    function viewOrderDetails(orderId) {
        // Could open a modal with detailed order information
        showNotification(`Viewing details for order #${orderId}`);
    }

    function showNotification(message) {
        const notification = document.createElement('div');
        notification.className = 'notification';
        notification.textContent = message;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--success-color);
            color: white;
            padding: 1rem 1.5rem;
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-lg);
            z-index: 1000;
            animation: slideIn 0.3s ease;
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(e) {
        const sidebar = document.getElementById('sidebar');
        const toggle = document.querySelector('.mobile-menu-toggle');
        
        if (window.innerWidth <= 768 && 
            !sidebar.contains(e.target) && 
            !toggle.contains(e.target) && 
            sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
        }
    });
    </script>

    <style>
    /* Additional styles for orders page */
    .order-summary-section {
        margin-bottom: 2rem;
    }

    .summary-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }

    .summary-card {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1.5rem;
        background: var(--bg-primary);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
    }

    .summary-icon {
        font-size: 2rem;
        width: 50px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--bg-secondary);
        border-radius: var(--radius-md);
    }

    .summary-content h4 {
        font-size: 1rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.25rem;
    }

    .summary-content p {
        color: var(--text-secondary);
        font-size: 0.875rem;
    }

    .orders-controls {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        gap: 2rem;
    }

    .search-container {
        flex: 0 0 300px;
    }

    .search-input {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 2px solid var(--border-color);
        border-radius: var(--radius-md);
        font-size: 0.875rem;
        transition: var(--transition);
    }

    .search-input:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.1);
    }

    .orders-list {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .order-card {
        background: var(--bg-primary);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-md);
        border: 1px solid var(--border-color);
        overflow: hidden;
        transition: var(--transition);
    }

    .order-card:hover {
        box-shadow: var(--shadow-lg);
        transform: translateY(-2px);
    }

    .order-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.5rem;
        background: var(--bg-secondary);
        border-bottom: 1px solid var(--border-light);
    }

    .order-item {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .item-image {
        width: 60px;
        height: 60px;
        border-radius: var(--radius-md);
        overflow: hidden;
        flex-shrink: 0;
    }

    .item-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .placeholder-image {
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: white;
    }

    .item-details h4 {
        font-size: 1.125rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 0.25rem;
    }

    .item-type-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.25rem 0.5rem;
        background: var(--bg-tertiary);
        border-radius: var(--radius-sm);
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--text-secondary);
        margin-bottom: 0.5rem;
    }

    .item-description {
        color: var(--text-secondary);
        font-size: 0.875rem;
        margin: 0;
    }

    .order-status-section {
        text-align: right;
    }

    .order-amount {
        margin-bottom: 0.5rem;
    }

    .amount-label {
        display: block;
        font-size: 0.75rem;
        color: var(--text-secondary);
        margin-bottom: 0.25rem;
    }

    .amount-value {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--text-primary);
    }

    .order-details {
        padding: 1.5rem;
    }

    .order-meta-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
        margin-bottom: 2rem;
    }

    .meta-group {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .meta-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .meta-label {
        font-size: 0.875rem;
        color: var(--text-secondary);
        font-weight: 500;
    }

    .meta-value {
        font-size: 0.875rem;
        color: var(--text-primary);
        font-weight: 600;
    }

    .order-timeline {
        display: flex;
        gap: 1rem;
        margin-bottom: 2rem;
        padding: 1rem;
        background: var(--bg-secondary);
        border-radius: var(--radius-md);
    }

    .timeline-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        flex: 1;
        position: relative;
    }

    .timeline-item:not(:last-child)::after {
        content: '';
        position: absolute;
        top: 20px;
        right: -50%;
        width: 100%;
        height: 2px;
        background: var(--border-color);
    }

    .timeline-item.completed::after {
        background: var(--success-color);
    }

    .timeline-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        margin-bottom: 0.5rem;
        background: var(--bg-primary);
        border: 2px solid var(--border-color);
        z-index: 2;
        position: relative;
    }

    .timeline-item.completed .timeline-icon {
        background: var(--success-color);
        border-color: var(--success-color);
        color: white;
    }

    .timeline-item.pending .timeline-icon {
        background: var(--warning-color);
        border-color: var(--warning-color);
        color: white;
    }

    .timeline-title {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.25rem;
    }

    .timeline-date {
        font-size: 0.75rem;
        color: var(--text-secondary);
    }

    .order-actions {
        display: flex;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .order-action-btn {
        flex: 1;
        min-width: 150px;
        justify-content: center;
        font-size: 0.875rem;
    }

    .recent-payments-section {
        margin-top: 3rem;
    }

    .payments-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .payment-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background: var(--bg-secondary);
        border-radius: var(--radius-md);
        border: 1px solid var(--border-light);
    }

    .payment-icon {
        font-size: 1.5rem;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--bg-primary);
        border-radius: 50%;
        box-shadow: var(--shadow-sm);
    }

    .payment-content {
        flex: 1;
    }

    .payment-title {
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.25rem;
    }

    .payment-date {
        font-size: 0.875rem;
        color: var(--text-secondary);
    }

    .payment-amount {
        font-size: 1rem;
        font-weight: 700;
        color: var(--success-color);
    }

    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }

    @media (max-width: 768px) {
        .orders-controls {
            flex-direction: column;
            align-items: stretch;
            gap: 1rem;
        }

        .search-container {
            flex: 1;
        }

        .order-header {
            flex-direction: column;
            gap: 1rem;
            text-align: center;
        }

        .order-meta-grid {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .order-timeline {
            flex-direction: column;
            gap: 1rem;
        }

        .timeline-item::after {
            display: none;
        }

        .order-actions {
            flex-direction: column;
        }

        .order-action-btn {
            min-width: auto;
        }

        .summary-cards {
            grid-template-columns: 1fr;
        }
    }
    </style>
</body>
</html>