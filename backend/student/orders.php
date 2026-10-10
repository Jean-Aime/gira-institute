<?php
// Redirect to professional version
header('Location: orders-pro.php');
exit();

// OLD CODE BELOW - KEPT FOR REFERENCE
/*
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

// Get user's orders with details
$orders = [];
try {
    $query = "SELECT o.*, 
                CASE 
                    WHEN o.course_id IS NOT NULL THEN c.title
                    WHEN o.service_request_id IS NOT NULL THEN s.name
                    ELSE 'Unknown Item'
                END as item_name,
                CASE 
                    WHEN o.course_id IS NOT NULL THEN 'course'
                    WHEN o.service_request_id IS NOT NULL THEN 'service'
                    ELSE 'unknown'
                END as item_type,
                CASE 
                    WHEN o.course_id IS NOT NULL THEN c.image_url
                    ELSE NULL
                END as item_image
              FROM orders o
              LEFT JOIN courses c ON o.course_id = c.id
              LEFT JOIN service_requests sr ON o.service_request_id = sr.id
              LEFT JOIN services s ON sr.service_id = s.id
              WHERE o.user_id = ?
              ORDER BY o.order_date DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $orders = [];
}

// Get order statistics
$order_stats = ['total' => 0, 'paid' => 0, 'unpaid' => 0, 'total_amount' => 0];
if (!empty($orders)) {
    $order_stats['total'] = count($orders);
    foreach ($orders as $order) {
        if ($order['payment_status'] === 'paid') {
            $order_stats['paid']++;
        } else {
            $order_stats['unpaid']++;
        }
        $order_stats['total_amount'] += $order['amount'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - GIRA E-Learning</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" onclick="toggleSidebar()">
        ☰
    </button>
    
    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3>Student Portal</h3>
                <p><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="my-courses.php">My Courses</a></li>
                <li><a href="my-services.php">My Services</a></li>
                <li><a href="certificates.php">Certificates</a></li>
                <li><a href="orders.php" class="active">Orders</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="../courses.php">Browse Courses</a></li>
                <li><a href="../services.php">Browse Services</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1>My Orders</h1>
                <div class="header-actions">
                    <a href="../courses.php" class="btn btn-outline">Browse Courses</a>
                    <a href="../services.php" class="btn btn-primary">Browse Services</a>
                </div>
            </div>
            
            <!-- Order Statistics -->
            <div class="dashboard-stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-icon">📋</div>
                    <div class="stat-content">
                        <h3>Total Orders</h3>
                        <div class="stat-number"><?php echo $order_stats['total']; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-success">
                    <div class="stat-icon">✅</div>
                    <div class="stat-content">
                        <h3>Paid Orders</h3>
                        <div class="stat-number"><?php echo $order_stats['paid']; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-warning">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-content">
                        <h3>Pending Payment</h3>
                        <div class="stat-number"><?php echo $order_stats['unpaid']; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-info">
                    <div class="stat-icon">💰</div>
                    <div class="stat-content">
                        <h3>Total Spent</h3>
                        <div class="stat-number">RWF <?php echo number_format($order_stats['total_amount']); ?></div>
                    </div>
                </div>
            </div>

            <div class="dashboard-section">
                <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📋</div>
                    <h3>No orders yet</h3>
                    <p>Start learning by enrolling in courses or requesting services</p>
                    <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 1rem;">
                        <a href="../courses.php" class="btn btn-primary">Browse Courses</a>
                        <a href="../services.php" class="btn btn-outline">Browse Services</a>
                    </div>
                </div>
                <?php else: ?>
                
                <!-- Filter Tabs -->
                <div class="filter-tabs-container">
                    <div class="filter-tabs">
                        <button class="filter-tab active" onclick="filterOrders('all')">All Orders</button>
                        <button class="filter-tab" onclick="filterOrders('paid')">Paid</button>
                        <button class="filter-tab" onclick="filterOrders('unpaid')">Pending</button>
                        <button class="filter-tab" onclick="filterOrders('course')">Courses</button>
                        <button class="filter-tab" onclick="filterOrders('service')">Services</button>
                    </div>
                </div>

                <div class="orders-list">
                    <?php foreach ($orders as $order): ?>
                    <div class="order-card" data-status="<?php echo $order['payment_status']; ?>" data-type="<?php echo $order['item_type']; ?>">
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
                                        <p class="item-type"><?php echo ucfirst($order['item_type']); ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="order-status-section">
                                <span class="status-badge status-<?php echo $order['payment_status']; ?>">
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </span>
                                <div class="order-amount">RWF <?php echo number_format($order['amount']); ?></div>
                            </div>
                        </div>
                        
                        <div class="order-details">
                            <div class="order-meta">
                                <div class="meta-item">
                                    <strong>Order ID:</strong> #<?php echo $order['id']; ?>
                                </div>
                                <div class="meta-item">
                                    <strong>Order Date:</strong> <?php echo date('M j, Y g:i A', strtotime($order['order_date'])); ?>
                                </div>
                                <div class="meta-item">
                                    <strong>Payment Method:</strong> <?php echo ucfirst($order['payment_method']); ?>
                                </div>
                                <?php if ($order['payment_date']): ?>
                                <div class="meta-item">
                                    <strong>Payment Date:</strong> <?php echo date('M j, Y g:i A', strtotime($order['payment_date'])); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="order-actions">
                                <?php if ($order['payment_status'] === 'unpaid'): ?>
                                <a href="../checkout.php?order_id=<?php echo $order['id']; ?>" class="btn btn-primary btn-sm">
                                    Complete Payment
                                </a>
                                <?php endif; ?>
                                
                                <?php if ($order['payment_status'] === 'paid' && $order['item_type'] === 'course'): ?>
                                <a href="course-learning.php?id=<?php echo $order['course_id']; ?>" class="btn btn-outline btn-sm">
                                    Start Learning
                                </a>
                                <?php endif; ?>
                                
                                <button class="btn btn-outline btn-sm" onclick="viewOrderDetails(<?php echo $order['id']; ?>)">
                                    View Details
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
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
            
            card.style.display = show ? 'block' : 'none';
        });
    }
    
    function viewOrderDetails(orderId) {
        // Add modal or redirect to detailed view
        alert('Order details for #' + orderId + ' - Feature to be implemented');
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
</body>
</html>