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

$order_id = $_GET['id'] ?? 0;

// Get order details
$order = null;
try {
    $query = "SELECT o.*, u.full_name, u.email, u.phone, c.title as item_title, 'Course' as item_type
              FROM orders o 
              JOIN users u ON o.user_id = u.id
              LEFT JOIN courses c ON o.course_id = c.id
              WHERE o.id = ? AND o.user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $order = null;
}

if (!$order) {
    header('Location: orders.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo $order['order_number']; ?> - GIRA E-Learning</title>
    <style>
    body {
        font-family: Arial, sans-serif;
        margin: 0;
        padding: 20px;
        background: white;
        color: #333;
    }
    .invoice-container {
        max-width: 800px;
        margin: 0 auto;
        background: white;
        border: 1px solid #ddd;
        border-radius: 8px;
        overflow: hidden;
    }
    .invoice-header {
        background: #1e40af;
        color: white;
        padding: 2rem;
        text-align: center;
    }
    .invoice-content {
        padding: 2rem;
    }
    .invoice-details {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
        margin-bottom: 2rem;
    }
    .invoice-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 2rem;
    }
    .invoice-table th,
    .invoice-table td {
        padding: 1rem;
        text-align: left;
        border-bottom: 1px solid #eee;
    }
    .invoice-table th {
        background: #f8f9fa;
        font-weight: bold;
    }
    .invoice-total {
        text-align: right;
        font-size: 1.2rem;
        font-weight: bold;
        color: #1e40af;
        margin-bottom: 2rem;
    }
    .invoice-footer {
        background: #f8f9fa;
        padding: 1.5rem;
        text-align: center;
        color: #666;
        font-size: 0.9rem;
    }
    .no-print {
        text-align: center;
        margin-bottom: 2rem;
    }
    @media print {
        .no-print { display: none; }
        body { margin: 0; }
    }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" class="btn" style="background: #1e40af; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 8px; cursor: pointer; margin-right: 1rem;">Print Invoice</button>
        <a href="orders.php" style="background: #6b7280; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 8px;">← Back to Orders</a>
    </div>

    <div class="invoice-container">
        <div class="invoice-header">
            <h1 style="margin: 0; font-size: 2rem;">INVOICE</h1>
            <p style="margin: 0.5rem 0 0 0; opacity: 0.9;">GIRA E-Learning Platform</p>
        </div>

        <div class="invoice-content">
            <div class="invoice-details">
                <div>
                    <h3 style="color: #1e40af; margin-bottom: 1rem;">Bill To:</h3>
                    <p style="margin: 0.25rem 0;"><strong><?php echo htmlspecialchars($order['full_name']); ?></strong></p>
                    <p style="margin: 0.25rem 0;"><?php echo htmlspecialchars($order['email']); ?></p>
                    <?php if ($order['phone']): ?>
                    <p style="margin: 0.25rem 0;"><?php echo htmlspecialchars($order['phone']); ?></p>
                    <?php endif; ?>
                </div>
                
                <div>
                    <h3 style="color: #1e40af; margin-bottom: 1rem;">Invoice Details:</h3>
                    <p style="margin: 0.25rem 0;"><strong>Invoice #:</strong> <?php echo htmlspecialchars($order['id']); ?></p>
                    <p style="margin: 0.25rem 0;"><strong>Order Date:</strong> <?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                    <?php if (isset($order['payment_date']) && $order['payment_date']): ?>
                    <p style="margin: 0.25rem 0;"><strong>Payment Date:</strong> <?php echo date('F j, Y', strtotime($order['payment_date'])); ?></p>
                    <?php endif; ?>
                    <p style="margin: 0.25rem 0;"><strong>Status:</strong> <span style="text-transform: capitalize;"><?php echo htmlspecialchars($order['status']); ?></span></p>
                </div>
            </div>

            <table class="invoice-table">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?php echo htmlspecialchars($order['item_title']); ?></td>
                        <td><?php echo htmlspecialchars($order['item_type']); ?></td>
                        <td>1</td>
                        <td>$<?php echo number_format($order['amount'], 2); ?></td>
                    </tr>
                </tbody>
            </table>

            <div class="invoice-total">
                <p style="margin: 0.5rem 0;">Subtotal: $<?php echo number_format($order['amount'], 2); ?></p>
                <p style="margin: 0.5rem 0;">Tax: $0.00</p>
                <p style="margin: 0.5rem 0; font-size: 1.5rem; color: #059669;">Total: $<?php echo number_format($order['amount'], 2); ?></p>
            </div>

            <?php if ($order['payment_method']): ?>
            <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
                <h4 style="margin: 0 0 1rem 0; color: #1e40af;">Payment Information</h4>
                <p style="margin: 0.25rem 0;"><strong>Payment Method:</strong> <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></p>
                <?php if ($order['transaction_id']): ?>
                <p style="margin: 0.25rem 0;"><strong>Transaction ID:</strong> <?php echo htmlspecialchars($order['transaction_id']); ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if ($order['notes']): ?>
            <div style="background: #e3f2fd; padding: 1.5rem; border-radius: 8px;">
                <h4 style="margin: 0 0 1rem 0; color: #1e40af;">Notes</h4>
                <p style="margin: 0;"><?php echo htmlspecialchars($order['notes']); ?></p>
            </div>
            <?php endif; ?>
        </div>

        <div class="invoice-footer">
            <p style="margin: 0;">Thank you for choosing GIRA E-Learning Platform!</p>
            <p style="margin: 0.5rem 0 0 0;">For support, contact us at support@gira.com</p>
        </div>
    </div>
</body>
</html>