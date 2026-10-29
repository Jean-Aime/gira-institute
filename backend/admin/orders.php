<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
checkAdmin();
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

$message = '';
$error = '';

// Handle order actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $order_id = $_POST['order_id'];
        $new_status = $_POST['new_status'];
        
        $query = "UPDATE orders SET payment_status = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        if ($stmt->execute([$new_status, $order_id])) {
            $message = 'Order status updated successfully!';
        } else {
            $error = 'Failed to update order status.';
        }
    }
}

// Get all orders for admin with service and course separation
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$type = $_GET['type'] ?? '';

$query = "SELECT o.*, u.full_name, u.email,
                 CASE
                     WHEN o.course_id IS NOT NULL THEN c.title
                     WHEN o.service_id IS NOT NULL THEN s.name
                     ELSE 'Unknown Item'
                 END as item_title,
                 CASE
                     WHEN o.course_id IS NOT NULL THEN 'course'
                     WHEN o.service_id IS NOT NULL THEN 'service'
                     ELSE 'unknown'
                 END as item_type
          FROM orders o
          JOIN users u ON o.user_id = u.id
          LEFT JOIN courses c ON o.course_id = c.id
          LEFT JOIN services s ON o.service_id = s.id
          WHERE 1=1";

$params = [];
if ($search) {
    $query .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR c.title LIKE ? OR s.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status) {
    $query .= " AND o.payment_status = ?";
    $params[] = $status;
}
if ($type) {
    if ($type === 'course') {
        $query .= " AND o.course_id IS NOT NULL";
    } elseif ($type === 'service') {
        $query .= " AND o.service_request_id IS NOT NULL";
    }
}

$query .= " ORDER BY o.order_date DESC";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_revenue = array_sum(array_column($orders, 'amount'));
$paid_orders = count(array_filter($orders, function($order) { return $order['payment_status'] === 'paid'; }));
$course_orders = count(array_filter($orders, function($order) { return $order['item_type'] === 'course'; }));
$service_orders = count(array_filter($orders, function($order) { return $order['item_type'] === 'service'; }));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Management - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid #e2e8f0; margin-bottom: 2rem;">
                <h1 style="color: #1e40af; margin: 0;">Orders Management</h1>
                <div class="dropdown" style="position: relative;">
                    <button onclick="toggleDropdown()" style="background: none; border: none; cursor: pointer; display: flex; align-items: center; gap: 0.5rem;">
                        <div style="width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #1e40af 0%, #059669 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 1.2rem;">
                            <?php echo strtoupper(substr($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'A', 0, 1)); ?>
                        </div>
                    </button>
                    <div id="dropdown" style="display: none; position: absolute; right: 0; top: 100%; background: white; border: 1px solid #e2e8f0; border-radius: 4px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); min-width: 150px; z-index: 1000;">
                        <a href="profile.php" style="display: block; padding: 0.75rem 1rem; text-decoration: none; color: #374151; border-bottom: 1px solid #f3f4f6;">👤 Profile</a>
                        <a href="settings.php" style="display: block; padding: 0.75rem 1rem; text-decoration: none; color: #374151; border-bottom: 1px solid #f3f4f6;">⚙️ Settings</a>
                        <a href="../logout.php" style="display: block; padding: 0.75rem 1rem; text-decoration: none; color: #dc2626;">🚪 Logout</a>
                    </div>
                </div>
            </div>

            <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Order Statistics -->
            <div class="dashboard-stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-icon">📋</div>
                    <div class="stat-content">
                        <h3>Total Orders</h3>
                        <div class="stat-number"><?php echo count($orders); ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-success">
                    <div class="stat-icon">✅</div>
                    <div class="stat-content">
                        <h3>Paid Orders</h3>
                        <div class="stat-number"><?php echo $paid_orders; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-info">
                    <div class="stat-icon">📚</div>
                    <div class="stat-content">
                        <h3>Course Orders</h3>
                        <div class="stat-number"><?php echo $course_orders; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-warning">
                    <div class="stat-icon">🛠️</div>
                    <div class="stat-content">
                        <h3>Service Orders</h3>
                        <div class="stat-number"><?php echo $service_orders; ?></div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label for="search">Search Orders</label>
                        <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Search by customer, email, course, or service..." class="form-control">
                    </div>
                    
                    <div class="filter-group">
                        <label for="type">Order Type</label>
                        <select id="type" name="type" class="form-control">
                            <option value="">All Types</option>
                            <option value="course" <?php echo $type === 'course' ? 'selected' : ''; ?>>Course Orders</option>
                            <option value="service" <?php echo $type === 'service' ? 'selected' : ''; ?>>Service Orders</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="status">Payment Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="">All Status</option>
                            <option value="paid" <?php echo $status === 'paid' ? 'selected' : ''; ?>>Paid</option>
                            <option value="unpaid" <?php echo $status === 'unpaid' ? 'selected' : ''; ?>>Unpaid</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="orders.php" class="btn btn-outline">Clear</a>
                </form>
            </div>

            <!-- Orders Table -->
            <?php if (empty($orders)): ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <h3 style="color: #666; margin-bottom: 1rem;">No orders found</h3>
                <p style="color: #999;">Orders will appear here when customers make purchases</p>
            </div>
            <?php else: ?>
            
            <div class="card" style="padding: 0; overflow: hidden;">
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Item</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Payment Method</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>
                                    <div>
                                        <div style="font-weight: 600;">
                                            <?php echo htmlspecialchars($order['full_name'] ?? 'Unknown'); ?>
                                        </div>
                                        <div style="font-size: 0.8rem; color: #666;">
                                            <?php echo htmlspecialchars($order['email']); ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 600;">
                                        <?php echo htmlspecialchars($order['item_title'] ?? 'N/A'); ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="type-badge type-<?php echo $order['item_type']; ?>">
                                        <?php echo $order['item_type'] === 'course' ? '📚 Course' : '🛠️ Service'; ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="color: #059669; font-weight: bold; font-size: 1.1rem;">
                                        RWF <?php echo number_format($order['amount'], 0); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (isset($order['payment_method']) && $order['payment_method']): ?>
                                        <span style="background: #f3f4f6; color: #374151; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem;">
                                            <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #666;">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $order['payment_status']; ?>">
                                        <?php echo ucfirst($order['payment_status']); ?>
                                    </span>
                                </td>
                                <td style="font-size: 0.9rem; color: #666;">
                                    <?php echo date('M j, Y', strtotime($order['order_date'])); ?>
                                </td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <select name="new_status" onchange="this.form.submit()" style="font-size: 0.8rem; padding: 0.25rem;">
                                            <option value="">Change Status</option>
                                            <option value="paid" <?php echo $order['payment_status'] === 'paid' ? 'disabled' : ''; ?>>Mark Paid</option>
                                            <option value="unpaid" <?php echo $order['payment_status'] === 'unpaid' ? 'disabled' : ''; ?>>Mark Unpaid</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
    function toggleDropdown() {
        const dropdown = document.getElementById('dropdown');
        dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
    }
    
    window.onclick = function(event) {
        if (!event.target.closest('.dropdown')) {
            const dropdown = document.getElementById('dropdown');
            if (dropdown && dropdown.style.display === 'block') {
                dropdown.style.display = 'none';
            }
        }
    }
    
    // Auto-hide alerts
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);
    </script>
</body>
</html>