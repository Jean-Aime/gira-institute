<?php
session_start();
require_once '../config/database.php';

require_once __DIR__ . '/../includes/csrf.php';
gira_csrf_require(true);

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Handle status updates
if ($_POST && isset($_POST['update_status'])) {
    $stmt = $conn->prepare("UPDATE product_orders SET status = ?, payment_status = ? WHERE id = ?");
    $stmt->execute([$_POST['status'], $_POST['payment_status'], $_POST['order_id']]);
    $success = "Order status updated successfully!";
}

// Get orders with user and product details
$query = "SELECT po.*, u.full_name, u.email,
          GROUP_CONCAT(CONCAT(p.name, ' (', oi.quantity, ')') SEPARATOR ', ') as products
          FROM product_orders po
          LEFT JOIN users u ON po.user_id = u.id
          LEFT JOIN order_items oi ON po.id = oi.order_id
          LEFT JOIN products p ON oi.product_id = p.id
          GROUP BY po.id
          ORDER BY po.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Orders - GIRA Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="admin-header">
            <h1 class="admin-title">Product Orders</h1>
        </div>

        <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Orders Statistics -->
        <div class="stats-grid">
            <?php
            $stats = [
                'total' => $conn->query("SELECT COUNT(*) FROM product_orders")->fetchColumn(),
                'pending' => $conn->query("SELECT COUNT(*) FROM product_orders WHERE status = 'pending'")->fetchColumn(),
                'paid' => $conn->query("SELECT COUNT(*) FROM product_orders WHERE payment_status = 'paid'")->fetchColumn(),
                'revenue' => $conn->query("SELECT SUM(total_amount) FROM product_orders WHERE payment_status = 'paid'")->fetchColumn()
            ];
            ?>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['pending']; ?></div>
                <div class="stat-label">Pending Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['paid']; ?></div>
                <div class="stat-label">Paid Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">RWF <?php echo number_format($stats['revenue'] ?? 0); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>

        <!-- Orders List -->
        <div class="card">
            <h2>Orders Management</h2>
            <div class="admin-table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Products</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                            <td>
                                <?php echo htmlspecialchars($order['full_name'] ?? 'N/A'); ?><br>
                                <small><?php echo htmlspecialchars($order['email'] ?? ''); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($order['products'] ?? 'N/A'); ?></td>
                            <td><strong>RWF <?php echo number_format($order['total_amount']); ?></strong></td>
                            <td>
                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $order['payment_status']; ?>">
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                            <td>
                                <button onclick="viewOrder(<?php echo htmlspecialchars(json_encode($order)); ?>)" class="btn btn-sm btn-outline">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button onclick="updateOrder(<?php echo $order['id']; ?>, '<?php echo $order['status']; ?>', '<?php echo $order['payment_status']; ?>')" class="btn btn-sm btn-primary">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Order Details Modal -->
    <div id="orderModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; border-radius: 16px; width: 90%; max-width: 600px; padding: 2rem; max-height: 80vh; overflow-y: auto;">
            <h3>Order Details</h3>
            <div id="orderDetails"></div>
            <button onclick="closeOrderModal()" class="btn btn-outline" style="margin-top: 1rem;">Close</button>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div id="updateModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; border-radius: 16px; width: 90%; max-width: 400px; padding: 2rem;">
            <h3>Update Order Status</h3>
            <form method="POST">
                <input type="hidden" name="order_id" id="updateOrderId">
                <div class="form-group">
                    <label>Order Status</label>
                    <select name="status" id="updateStatus" class="form-control">
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                        <option value="processing">Processing</option>
                        <option value="shipped">Shipped</option>
                        <option value="delivered">Delivered</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Payment Status</label>
                    <select name="payment_status" id="updatePaymentStatus" class="form-control">
                        <option value="pending">Pending</option>
                        <option value="paid">Paid</option>
                        <option value="failed">Failed</option>
                        <option value="refunded">Refunded</option>
                    </select>
                </div>
                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="submit" name="update_status" class="btn btn-primary">Update</button>
                    <button type="button" onclick="closeUpdateModal()" class="btn btn-outline">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function viewOrder(order) {
            document.getElementById('orderDetails').innerHTML = `
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                    <div><strong>Order Number:</strong> ${order.order_number}</div>
                    <div><strong>Customer:</strong> ${order.full_name || 'N/A'}</div>
                    <div><strong>Email:</strong> ${order.email || 'N/A'}</div>
                    <div><strong>Amount:</strong> RWF ${Number(order.total_amount).toLocaleString()}</div>
                    <div><strong>Status:</strong> ${order.status}</div>
                    <div><strong>Payment:</strong> ${order.payment_status}</div>
                    <div><strong>Method:</strong> ${order.payment_method || 'N/A'}</div>
                    <div><strong>Date:</strong> ${new Date(order.created_at).toLocaleDateString()}</div>
                </div>
                <div style="margin-bottom: 1rem;">
                    <strong>Products:</strong><br>
                    ${order.products || 'N/A'}
                </div>
                <div style="margin-bottom: 1rem;">
                    <strong>Shipping Address:</strong><br>
                    ${order.shipping_address || 'N/A'}
                </div>
                ${order.notes ? `<div><strong>Notes:</strong><br>${order.notes}</div>` : ''}
            `;
            document.getElementById('orderModal').style.display = 'block';
        }
        
        function closeOrderModal() {
            document.getElementById('orderModal').style.display = 'none';
        }
        
        function updateOrder(orderId, currentStatus, currentPaymentStatus) {
            document.getElementById('updateOrderId').value = orderId;
            document.getElementById('updateStatus').value = currentStatus;
            document.getElementById('updatePaymentStatus').value = currentPaymentStatus;
            document.getElementById('updateModal').style.display = 'block';
        }
        
        function closeUpdateModal() {
            document.getElementById('updateModal').style.display = 'none';
        }
        
        // Close modals when clicking outside
        document.getElementById('orderModal').addEventListener('click', function(e) {
            if (e.target === this) closeOrderModal();
        });
        
        document.getElementById('updateModal').addEventListener('click', function(e) {
            if (e.target === this) closeUpdateModal();
        });
    </script>
</body>
</html>