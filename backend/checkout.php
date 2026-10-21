<?php
session_start();

// Legacy HTML checkout: write requests must come from this site, not a foreign
// page form-posting our users' session cookies at them.
require_once __DIR__ . '/includes/origin-guard.php';
reject_untrusted_origin();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/email.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Schema is managed by backend/migrations/ — verify columns exist instead of altering at runtime.
$missingCols = [];
foreach (['service_id', 'order_id', 'enrollment_type'] as $col) {
    $chk = $conn->prepare("SHOW COLUMNS FROM enrollments LIKE ?");
    $chk->execute([$col]);
    if (!$chk->fetch()) $missingCols[] = 'enrollments.' . $col;
}
if ($missingCols) {
    error_log('Checkout: missing schema columns (' . implode(', ', $missingCols) . '). Apply backend/migrations/001_checkout_enrollment_columns.sql before taking orders.');
}

// Get course, service order, or product info
$course_id = $_GET['course_id'] ?? null;
$order_id = $_GET['order_id'] ?? null;
$course = null;
$service_order = null;

if ($course_id) {
    $stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND is_active = 1");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Check if already enrolled
    $stmt = $conn->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$_SESSION['user_id'], $course_id]);
    if ($stmt->fetch()) {
        header('Location: course-learning-pro.php?id=' . $course_id);
        exit();
    }
} elseif ($order_id) {
    $stmt = $conn->prepare("SELECT o.*, s.name as service_name, s.description as service_description,
                           sr.title as request_title, sr.description as request_description, 
                           sr.requirements, sr.urgency, sr.deadline
                           FROM orders o 
                           LEFT JOIN services s ON o.service_id = s.id
                           LEFT JOIN service_requests sr ON sr.service_id = o.service_id AND sr.user_id = o.user_id
                           WHERE o.id = ? AND o.user_id = ?
                           ORDER BY sr.created_at DESC LIMIT 1");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $service_order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$service_order) {
        header('Location: services.php');
        exit();
    }
    
    // Send WhatsApp notification immediately when order page is loaded
    // Only send once per order (check if already notified)
    if (!isset($_SESSION['order_notified_' . $order_id])) {
        // Get user details
        $stmt = $conn->prepare("SELECT full_name, email, phone FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Prepare detailed service request info
        $serviceDetails = [];
        $serviceDetails[] = "Service: " . $service_order['service_name'];
        if ($service_order['request_title']) {
            $serviceDetails[] = "Request: " . $service_order['request_title'];
        }
        if ($service_order['requirements']) {
            $serviceDetails[] = "Requirements: " . substr($service_order['requirements'], 0, 200);
        }
        if ($service_order['urgency']) {
            $serviceDetails[] = "Urgency: " . ucfirst($service_order['urgency']);
        }
        if ($service_order['deadline']) {
            $serviceDetails[] = "Deadline: " . date('M j, Y', strtotime($service_order['deadline']));
        }
        
        // Send notification
        $whatsappUrl = sendOrderNotification([
            'order_number' => $service_order['invoice_number'] ?? 'ORD-' . $order_id,
            'customer_name' => $user['full_name'],
            'customer_email' => $user['email'],
            'customer_phone' => $user['phone'] ?? 'Not provided',
            'amount' => $service_order['amount'],
            'type' => 'Service Request',
            'payment_method' => 'Pending',
            'items' => $serviceDetails
        ]);
        
        // Mark as notified
        $_SESSION['order_notified_' . $order_id] = true;
        $_SESSION['whatsapp_notify'] = $whatsappUrl;
        $_SESSION['service_details'] = $serviceDetails; // Store for payment confirmation
        
        // Auto-open WhatsApp
        echo "<script>window.open('$whatsappUrl', '_blank');</script>";
    }
}

// Handle order submission
if ($_POST && isset($_POST['place_order'])) {
    $user_id = $_SESSION['user_id'];
    $order_number = 'ORD-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    // Amounts are recomputed server-side below — never trust client-submitted totals.
    $total_amount = 0;
    $payment_method = in_array($_POST['payment_method'] ?? '', ['mobile_money', 'bank_transfer', 'card', 'cash', 'online'], true)
        ? $_POST['payment_method'] : 'mobile_money';
    
    try {
        $conn->beginTransaction();
        
        if ($course_id && $course) {
            // Course enrollment
            $stmt = $conn->prepare("INSERT INTO orders (user_id, course_id, amount, payment_method, payment_status, order_number) VALUES (?, ?, ?, ?, 'paid', ?)");
            $stmt->execute([$user_id, $course_id, $course['price'], $payment_method, $order_number]);
            
            // Create course enrollment
            $stmt = $conn->prepare("INSERT INTO enrollments (user_id, course_id, enrollment_date, status, enrollment_type) VALUES (?, ?, NOW(), 'active', 'course')");
            $stmt->execute([$user_id, $course_id]);
            
            // Get user details
            $stmt = $conn->prepare("SELECT full_name, email FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Send notifications
            $whatsappUrl = sendOrderNotification([
                'order_number' => $order_number,
                'customer_name' => $user['full_name'],
                'customer_email' => $user['email'],
                'amount' => $course['price'],
                'type' => 'Course Enrollment',
                'payment_method' => $payment_method,
                'items' => [$course['title']]
            ]);
            
            $_SESSION['whatsapp_notify'] = $whatsappUrl;
            
            $success = "Course enrollment successful! Order Number: " . $order_number;
            $redirect_url = "course-learning-pro.php?id=" . $course_id;
        } elseif ($order_id && $service_order) {
            // Service order payment
            $stmt = $conn->prepare("UPDATE orders SET payment_status = 'paid', payment_method = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
            $stmt->execute([$payment_method, $order_id, $user_id]);
            
            // Create service enrollment (similar to course enrollment)
            $stmt = $conn->prepare("INSERT INTO enrollments (user_id, service_id, enrollment_date, status, enrollment_type, order_id) VALUES (?, ?, NOW(), 'active', 'service', ?)");
            $stmt->execute([$user_id, $service_order['service_id'], $order_id]);
            
            // Get user details
            $stmt = $conn->prepare("SELECT full_name, email FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Send notifications
            $whatsappUrl = sendOrderNotification([
                'order_number' => $service_order['invoice_number'],
                'customer_name' => $user['full_name'],
                'customer_email' => $user['email'],
                'amount' => $service_order['amount'],
                'type' => 'Service Payment',
                'payment_method' => $payment_method,
                'items' => [$service_order['service_name']]
            ]);
            
            $_SESSION['whatsapp_notify'] = $whatsappUrl;
            
            $success = "Service payment successful! Order Number: " . $service_order['invoice_number'];
            $redirect_url = "student/my-services-pro.php";
        } else {
            // Product order — cart contents and totals are validated against the database
            $shipping_address = $_POST['shipping_address'] ?? '';
            $notes = $_POST['notes'] ?? '';

            $cart = json_decode($_POST['cart_data'] ?? '[]', true);
            if (!is_array($cart) || count($cart) === 0) {
                throw new Exception('Your cart is empty.');
            }

            // Resolve products and compute the authoritative total from DB prices
            $resolved = [];
            $server_total = 0;
            foreach ($cart as $item) {
                $item_id = (int)($item['id'] ?? 0);
                $qty     = max(1, (int)($item['quantity'] ?? 1));
                if (!$item_id) continue;

                $stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND is_active = 1");
                $stmt->execute([$item_id]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$product) {
                    throw new Exception('One of the products in your cart is no longer available.');
                }
                $resolved[] = ['product' => $product, 'qty' => $qty];
                $server_total += (float)$product['price'] * $qty;
            }
            if (count($resolved) === 0) {
                throw new Exception('Your cart contains no valid products.');
            }
            $total_amount = $server_total;

            $stmt = $conn->prepare("INSERT INTO product_orders (user_id, order_number, total_amount, payment_method, shipping_address, notes) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $order_number, $total_amount, $payment_method, $shipping_address, $notes]);
            $order_id = $conn->lastInsertId();

            // Add order items from the validated cart; never oversell stock
            $orderItems = [];
            foreach ($resolved as $entry) {
                $product = $entry['product'];
                $qty     = $entry['qty'];

                if ($product['stock_quantity'] !== null) {
                    $stock = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ? AND stock_quantity >= ?");
                    $stock->execute([$qty, $product['id'], $qty]);
                    if ($stock->rowCount() === 0) {
                        throw new Exception("Not enough stock for {$product['name']}");
                    }
                }

                $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$order_id, $product['id'], $qty, $product['price'], $product['price'] * $qty]);

                $orderItems[] = "{$product['name']} (x{$qty}) - RWF " . number_format($product['price'] * $qty);
            }
            
            // Get user details
            $stmt = $conn->prepare("SELECT full_name, email FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Send notifications
            $whatsappUrl = sendOrderNotification([
                'order_number' => $order_number,
                'customer_name' => $user['full_name'],
                'customer_email' => $user['email'],
                'amount' => $total_amount,
                'type' => 'Product Order',
                'payment_method' => $payment_method,
                'items' => $orderItems
            ]);
            
            $_SESSION['whatsapp_notify'] = $whatsappUrl;
            
            $success = "Order placed successfully! Order Number: " . $order_number;
            $redirect_url = "products.php";
        }
        
        $conn->commit();
        
        // Clear cart for product orders
        if (!$course_id && !$order_id) {
            echo "<script>localStorage.removeItem('gira_cart');</script>";
        }
        
        // Auto-open WhatsApp notification
        if (isset($_SESSION['whatsapp_notify'])) {
            echo "<script>window.open('{$_SESSION['whatsapp_notify']}', '_blank');</script>";
        }
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Failed to process order. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - GIRA Store</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <section class="courses-main">
        <div class="container">
            <h1 style="text-align: center; margin-bottom: 2rem; color: var(--primary-blue);">
                <?php 
                if ($course) echo 'Course Enrollment';
                elseif ($service_order) echo 'Service Payment';
                else echo 'Checkout';
                ?>
            </h1>
            
            <?php if (isset($_SESSION['whatsapp_notify']) && !isset($success)): ?>
            <div style="background: #d1fae5; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem; border-left: 4px solid #059669;">
                <p style="margin: 0; color: #065f46; font-weight: 600;">
                    <i class="fab fa-whatsapp"></i> <strong>Order Notification Sent!</strong>
                </p>
                <p style="margin: 0.5rem 0 0 0; color: #065f46;">
                    WhatsApp notification has been sent to admin (+250788663754). Your order is recorded in the system.
                </p>
                <p style="margin: 0.5rem 0 0 0; color: #065f46; font-size: 0.9rem;">
                    Didn't open WhatsApp? <a href="<?php echo $_SESSION['whatsapp_notify']; ?>" target="_blank" style="color: #059669; text-decoration: underline; font-weight: 600;">Click here to open</a>
                </p>
            </div>
            <?php endif; ?>
            
            <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <h3 style="margin: 0 0 1rem 0;">✅ <?php echo $success; ?></h3>
                <p style="margin: 0;">📧 Email notification sent to admin</p>
                <p style="margin: 0;">💬 WhatsApp notification opened automatically</p>
            </div>
            <div style="text-align: center; margin: 2rem 0;">
                <?php if (isset($_SESSION['whatsapp_notify'])): ?>
                <div style="background: #d1fae5; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <p style="margin: 0; color: #065f46;">
                        <i class="fab fa-whatsapp"></i> <strong>Didn't open WhatsApp?</strong> 
                        <a href="<?php echo $_SESSION['whatsapp_notify']; ?>" target="_blank" style="color: #059669; text-decoration: underline;">Click here</a>
                    </p>
                </div>
                <?php unset($_SESSION['whatsapp_notify']); endif; ?>
                
                <?php if ($course): ?>
                <a href="<?php echo $redirect_url; ?>" class="btn btn-primary">Start Learning</a>
                <a href="courses.php" class="btn btn-outline">Browse More Courses</a>
                <?php elseif ($service_order): ?>
                <a href="<?php echo $redirect_url; ?>" class="btn btn-primary">View My Services</a>
                <a href="services.php" class="btn btn-outline">Browse More Services</a>
                <?php else: ?>
                <a href="products.php" class="btn btn-primary">Continue Shopping</a>
                <a href="student/orders.php" class="btn btn-outline">View Orders</a>
                <?php endif; ?>
            </div>
            <?php elseif (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (!isset($success)): ?>
            <?php if ($course): ?>
            <!-- Professional Course Enrollment -->
            <div style="max-width: 1000px; margin: 0 auto;">
                <div style="display: grid; grid-template-columns: 1fr 400px; gap: 3rem; align-items: start;" class="enrollment-grid">
                    
                    <!-- Course Details -->
                    <div class="card" style="padding: 2.5rem;">
                        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 2px solid var(--border-light);">
                            <div style="width: 60px; height: 60px; background: var(--gradient-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem;">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            <div>
                                <h2 style="margin: 0; color: var(--primary-blue); font-size: 1.8rem;"><?php echo htmlspecialchars($course['title']); ?></h2>
                                <p style="margin: 0; color: var(--text-secondary); font-size: 1rem;">Professional Training Course</p>
                            </div>
                        </div>
                        
                        <?php if ($course['image_url']): ?>
                        <div style="margin-bottom: 2rem;">
                            <img src="<?php echo htmlspecialchars($course['image_url']); ?>" alt="<?php echo htmlspecialchars($course['title']); ?>" style="width: 100%; height: 250px; object-fit: cover; border-radius: 16px; box-shadow: 0 8px 25px rgba(0,0,0,0.1);">
                        </div>
                        <?php endif; ?>
                        
                        <div style="margin-bottom: 2rem;">
                            <h3 style="color: var(--text-primary); margin-bottom: 1rem; font-size: 1.3rem;">Course Overview</h3>
                            <p style="color: var(--text-secondary); line-height: 1.7; font-size: 1rem;"><?php echo htmlspecialchars($course['description']); ?></p>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                            <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: 12px; text-align: center;">
                                <div style="color: var(--primary-blue); font-size: 1.5rem; margin-bottom: 0.5rem;"><i class="fas fa-clock"></i></div>
                                <div style="font-weight: 600; color: var(--text-primary);">Duration</div>
                                <div style="color: var(--text-secondary); font-size: 0.9rem;"><?php echo htmlspecialchars($course['duration'] ?? 'Self-paced'); ?></div>
                            </div>
                            <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: 12px; text-align: center;">
                                <div style="color: var(--secondary-green); font-size: 1.5rem; margin-bottom: 0.5rem;"><i class="fas fa-signal"></i></div>
                                <div style="font-weight: 600; color: var(--text-primary);">Level</div>
                                <div style="color: var(--text-secondary); font-size: 0.9rem;"><?php echo ucfirst(htmlspecialchars($course['course_level'] ?? 'All Levels')); ?></div>
                            </div>
                            <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: 12px; text-align: center;">
                                <div style="color: var(--accent-gold); font-size: 1.5rem; margin-bottom: 0.5rem;"><i class="fas fa-certificate"></i></div>
                                <div style="font-weight: 600; color: var(--text-primary);">Certificate</div>
                                <div style="color: var(--text-secondary); font-size: 0.9rem;">Upon Completion</div>
                            </div>
                        </div>
                        
                        <div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 2rem; border-radius: 16px; border-left: 4px solid var(--primary-blue);">
                            <h4 style="color: var(--primary-blue); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                                <i class="fas fa-shield-alt"></i> Enrollment Benefits
                            </h4>
                            <ul style="margin: 0; padding-left: 1.5rem; color: var(--text-secondary); line-height: 1.8;">
                                <li>Lifetime access to course materials</li>
                                <li>Professional certificate of completion</li>
                                <li>Expert instructor support</li>
                                <li>Mobile and desktop access</li>
                                <li>30-day money-back guarantee</li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Payment Sidebar -->
                    <div class="card" style="padding: 2.5rem; position: sticky; top: 2rem;">
                        <div style="text-align: center; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 2px solid var(--border-light);">
                            <div style="font-size: 0.9rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Course Price</div>
                            <div style="font-size: 2.5rem; font-weight: 800; color: var(--primary-blue); margin-bottom: 0.5rem;">
                                RWF <?php echo number_format($course['price']); ?>
                            </div>
                            <div style="color: var(--secondary-green); font-weight: 600; font-size: 0.9rem;">
                                <i class="fas fa-tag"></i> One-time payment
                            </div>
                        </div>
                        
                        <form method="POST" style="margin-bottom: 2rem;">
                            <input type="hidden" name="total_amount" value="<?php echo $course['price']; ?>">
                            
                            <div class="form-group">
                                <label style="font-weight: 600; color: var(--text-primary); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                                    <i class="fas fa-credit-card"></i> Payment Method
                                </label>
                                <div style="space-y: 0.75rem;">
                                    <label style="display: flex; align-items: center; padding: 1rem; border: 2px solid var(--border-color); border-radius: 12px; cursor: pointer; transition: all 0.3s ease;" class="payment-option">
                                        <input type="radio" name="payment_method" value="mobile_money" required style="margin-right: 1rem;">
                                        <div style="flex: 1;">
                                            <div style="font-weight: 600; color: var(--text-primary);">Mobile Money</div>
                                            <div style="font-size: 0.85rem; color: var(--text-secondary);">MTN Mobile Money, Airtel Money</div>
                                        </div>
                                        <i class="fas fa-mobile-alt" style="color: var(--primary-blue);"></i>
                                    </label>
                                    
                                    <label style="display: flex; align-items: center; padding: 1rem; border: 2px solid var(--border-color); border-radius: 12px; cursor: pointer; transition: all 0.3s ease; margin-top: 0.75rem;" class="payment-option">
                                        <input type="radio" name="payment_method" value="bank_transfer" required style="margin-right: 1rem;">
                                        <div style="flex: 1;">
                                            <div style="font-weight: 600; color: var(--text-primary);">Bank Transfer</div>
                                            <div style="font-size: 0.85rem; color: var(--text-secondary);">Direct bank transfer</div>
                                        </div>
                                        <i class="fas fa-university" style="color: var(--secondary-green);"></i>
                                    </label>
                                    
                                    <label style="display: flex; align-items: center; padding: 1rem; border: 2px solid var(--border-color); border-radius: 12px; cursor: pointer; transition: all 0.3s ease; margin-top: 0.75rem;" class="payment-option">
                                        <input type="radio" name="payment_method" value="credit_card" required style="margin-right: 1rem;">
                                        <div style="flex: 1;">
                                            <div style="font-weight: 600; color: var(--text-primary);">Credit/Debit Card</div>
                                            <div style="font-size: 0.85rem; color: var(--text-secondary);">Visa, Mastercard accepted</div>
                                        </div>
                                        <i class="fas fa-credit-card" style="color: var(--accent-gold);"></i>
                                    </label>
                                </div>
                            </div>
                            
                            <button type="button" onclick="showPaymentModal('<?php echo $course['price']; ?>', 'course')" class="btn" style="width: 100%; padding: 1.25rem; font-size: 1.1rem; font-weight: 600; background: var(--gradient-primary); border: none; border-radius: 12px; color: white; box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3); transition: all 0.3s ease;">
                                <i class="fas fa-graduation-cap" style="margin-right: 0.75rem;"></i>
                                Enroll Now - RWF <?php echo number_format($course['price']); ?>
                            </button>
                        </form>
                        
                        <div style="background: #f0f9ff; padding: 1.5rem; border-radius: 12px; border: 1px solid #bae6fd;">
                            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem; color: #0369a1; font-weight: 600;">
                                <i class="fas fa-shield-alt"></i> Secure Payment
                            </div>
                            <ul style="margin: 0; padding-left: 1.5rem; color: #0369a1; font-size: 0.9rem; line-height: 1.6;">
                                <li>SSL encrypted transactions</li>
                                <li>30-day money-back guarantee</li>
                                <li>Instant access after payment</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <?php elseif ($service_order): ?>
            <!-- Service Order Payment -->
            <div style="max-width: 1000px; margin: 0 auto;">
                <div style="display: grid; grid-template-columns: 1fr 400px; gap: 3rem; align-items: start;" class="enrollment-grid">
                    
                    <!-- Service Details -->
                    <div class="card" style="padding: 2.5rem;">
                        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 2px solid var(--border-light);">
                            <div style="width: 60px; height: 60px; background: var(--gradient-secondary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem;">
                                <i class="fas fa-cogs"></i>
                            </div>
                            <div>
                                <h2 style="margin: 0; color: var(--primary-blue); font-size: 1.8rem;"><?php echo htmlspecialchars($service_order['service_name']); ?></h2>
                                <p style="margin: 0; color: var(--text-secondary); font-size: 1rem;">Professional Service Order</p>
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 2rem;">
                            <h3 style="color: var(--text-primary); margin-bottom: 1rem; font-size: 1.3rem;">Service Overview</h3>
                            <p style="color: var(--text-secondary); line-height: 1.7; font-size: 1rem;"><?php echo htmlspecialchars($service_order['service_description']); ?></p>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                            <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: 12px; text-align: center;">
                                <div style="color: var(--primary-blue); font-size: 1.5rem; margin-bottom: 0.5rem;"><i class="fas fa-receipt"></i></div>
                                <div style="font-weight: 600; color: var(--text-primary);">Invoice</div>
                                <div style="color: var(--text-secondary); font-size: 0.9rem;"><?php echo htmlspecialchars($service_order['invoice_number']); ?></div>
                            </div>
                            <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: 12px; text-align: center;">
                                <div style="color: var(--secondary-green); font-size: 1.5rem; margin-bottom: 0.5rem;"><i class="fas fa-calendar-alt"></i></div>
                                <div style="font-weight: 600; color: var(--text-primary);">Order Date</div>
                                <div style="color: var(--text-secondary); font-size: 0.9rem;"><?php echo date('M j, Y', strtotime($service_order['created_at'])); ?></div>
                            </div>
                            <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: 12px; text-align: center;">
                                <div style="color: var(--accent-gold); font-size: 1.5rem; margin-bottom: 0.5rem;"><i class="fas fa-clock"></i></div>
                                <div style="font-weight: 600; color: var(--text-primary);">Status</div>
                                <div style="color: var(--text-secondary); font-size: 0.9rem;"><?php echo ucfirst($service_order['status']); ?></div>
                            </div>
                        </div>
                        
                        <div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 2rem; border-radius: 16px; border-left: 4px solid var(--secondary-green);">
                            <h4 style="color: var(--secondary-green); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                                <i class="fas fa-check-circle"></i> Service Includes
                            </h4>
                            <ul style="margin: 0; padding-left: 1.5rem; color: var(--text-secondary); line-height: 1.8;">
                                <li>Professional service delivery</li>
                                <li>Expert consultation and support</li>
                                <li>Quality assurance guarantee</li>
                                <li>Timely completion</li>
                                <li>Post-service support</li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Payment Sidebar -->
                    <div class="card" style="padding: 2.5rem; position: sticky; top: 2rem;">
                        <div style="text-align: center; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 2px solid var(--border-light);">
                            <div style="font-size: 0.9rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Service Fee</div>
                            <div style="font-size: 2.5rem; font-weight: 800; color: var(--primary-blue); margin-bottom: 0.5rem;">
                                RWF <?php echo number_format($service_order['amount']); ?>
                            </div>
                            <div style="color: var(--secondary-green); font-weight: 600; font-size: 0.9rem;">
                                <i class="fas fa-tag"></i> Professional service fee
                            </div>
                        </div>
                        
                        <form method="POST" style="margin-bottom: 2rem;">
                            <input type="hidden" name="total_amount" value="<?php echo $service_order['amount']; ?>">
                            
                            <div class="form-group">
                                <label style="font-weight: 600; color: var(--text-primary); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                                    <i class="fas fa-credit-card"></i> Payment Method
                                </label>
                                <div style="space-y: 0.75rem;">
                                    <label style="display: flex; align-items: center; padding: 1rem; border: 2px solid var(--border-color); border-radius: 12px; cursor: pointer; transition: all 0.3s ease;" class="payment-option">
                                        <input type="radio" name="payment_method" value="mobile_money" required style="margin-right: 1rem;">
                                        <div style="flex: 1;">
                                            <div style="font-weight: 600; color: var(--text-primary);">Mobile Money</div>
                                            <div style="font-size: 0.85rem; color: var(--text-secondary);">MTN Mobile Money, Airtel Money</div>
                                        </div>
                                        <i class="fas fa-mobile-alt" style="color: var(--primary-blue);"></i>
                                    </label>
                                    
                                    <label style="display: flex; align-items: center; padding: 1rem; border: 2px solid var(--border-color); border-radius: 12px; cursor: pointer; transition: all 0.3s ease; margin-top: 0.75rem;" class="payment-option">
                                        <input type="radio" name="payment_method" value="bank_transfer" required style="margin-right: 1rem;">
                                        <div style="flex: 1;">
                                            <div style="font-weight: 600; color: var(--text-primary);">Bank Transfer</div>
                                            <div style="font-size: 0.85rem; color: var(--text-secondary);">Direct bank transfer</div>
                                        </div>
                                        <i class="fas fa-university" style="color: var(--secondary-green);"></i>
                                    </label>
                                    
                                    <label style="display: flex; align-items: center; padding: 1rem; border: 2px solid var(--border-color); border-radius: 12px; cursor: pointer; transition: all 0.3s ease; margin-top: 0.75rem;" class="payment-option">
                                        <input type="radio" name="payment_method" value="credit_card" required style="margin-right: 1rem;">
                                        <div style="flex: 1;">
                                            <div style="font-weight: 600; color: var(--text-primary);">Credit/Debit Card</div>
                                            <div style="font-size: 0.85rem; color: var(--text-secondary);">Visa, Mastercard accepted</div>
                                        </div>
                                        <i class="fas fa-credit-card" style="color: var(--accent-gold);"></i>
                                    </label>
                                </div>
                            </div>
                            
                            <button type="button" onclick="showPaymentModal('<?php echo $service_order['amount']; ?>', 'service')" class="btn" style="width: 100%; padding: 1.25rem; font-size: 1.1rem; font-weight: 600; background: var(--gradient-secondary); border: none; border-radius: 12px; color: white; box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3); transition: all 0.3s ease;">
                                <i class="fas fa-credit-card" style="margin-right: 0.75rem;"></i>
                                Pay Now - RWF <?php echo number_format($service_order['amount']); ?>
                            </button>
                        </form>
                        
                        <div style="background: #f0f9ff; padding: 1.5rem; border-radius: 12px; border: 1px solid #bae6fd;">
                            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem; color: #0369a1; font-weight: 600;">
                                <i class="fas fa-shield-alt"></i> Secure Payment
                            </div>
                            <ul style="margin: 0; padding-left: 1.5rem; color: #0369a1; font-size: 0.9rem; line-height: 1.6;">
                                <li>SSL encrypted transactions</li>
                                <li>Service delivery guarantee</li>
                                <li>Professional quality assurance</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <!-- Product Checkout -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                
                <!-- Order Summary -->
                <div class="card">
                    <h3>Order Summary</h3>
                    <div id="checkoutItems"></div>
                    <div style="border-top: 2px solid var(--border-color); padding-top: 1rem; margin-top: 1rem;">
                        <div style="display: flex; justify-content: space-between; font-size: 1.2rem; font-weight: 700; color: var(--primary-blue);">
                            <span>Total:</span>
                            <span id="checkoutTotal">RWF 0</span>
                        </div>
                    </div>
                </div>
                
                <!-- Checkout Form -->
                <div class="card">
                    <h3>Shipping & Payment</h3>
                    <form method="POST" id="checkoutForm">
                        <input type="hidden" name="total_amount" id="totalAmountInput">
                        <input type="hidden" name="cart_data" id="cartDataInput">
                        
                        <div class="form-group">
                            <label>Shipping Address</label>
                            <textarea name="shipping_address" class="form-control" rows="3" required placeholder="Enter your full address"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Payment Method</label>
                            <select name="payment_method" class="form-control" required>
                                <option value="">Select Payment Method</option>
                                <option value="mobile_money">Mobile Money (MTN/Airtel)</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="cash_on_delivery">Cash on Delivery</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Order Notes (Optional)</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Any special instructions"></textarea>
                        </div>
                        
                        <button type="submit" name="place_order" class="btn btn-primary" onclick="return showProductPaymentInfo()" style="width: 100%;">
                            <i class="fas fa-credit-card"></i> Place Order
                        </button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <style>
        .payment-option:hover {
            border-color: var(--primary-blue) !important;
            background: var(--bg-secondary);
        }
        .payment-option input[type="radio"]:checked + div {
            color: var(--primary-blue);
        }
        .payment-option:has(input[type="radio"]:checked) {
            border-color: var(--primary-blue) !important;
            background: var(--bg-secondary);
        }
        @media (max-width: 768px) {
            .enrollment-grid {
                grid-template-columns: 1fr !important;
                gap: 2rem !important;
            }
        }
        /* Hide floating cart on checkout page */
        .floating-cart {
            display: none !important;
        }
    </style>
    
    <script>
        <?php if (!$course && !$service_order): ?>
        // Load cart data for product checkout
        const cart = JSON.parse(localStorage.getItem('gira_cart') || '[]');
        
        if (cart.length === 0) {
            document.querySelector('.container').innerHTML = `
                <div style="text-align: center; padding: 4rem;">
                    <i class="fas fa-shopping-cart" style="font-size: 4rem; color: var(--text-light); margin-bottom: 1rem;"></i>
                    <h3>Your cart is empty</h3>
                    <p>Add some products to your cart before checkout.</p>
                    <a href="products.php" class="btn btn-primary">Shop Now</a>
                </div>
            `;
        } else {
            // Load products data
            const products = <?php 
                $stmt = $conn->prepare("SELECT * FROM products WHERE is_active = 1");
                $stmt->execute();
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            ?>;
            
            let total = 0;
            let itemsHtml = '';
            
            cart.forEach(item => {
                const product = products.find(p => p.id == item.id);
                if (product) {
                    const itemTotal = product.price * item.quantity;
                    total += itemTotal;
                    
                    itemsHtml += `
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid var(--border-light);">
                            <div>
                                <h5 style="margin: 0 0 0.25rem 0;">${product.name}</h5>
                                <p style="margin: 0; color: var(--text-secondary);">RWF ${Number(product.price).toLocaleString()} x ${item.quantity}</p>
                            </div>
                            <div style="font-weight: 700;">RWF ${itemTotal.toLocaleString()}</div>
                        </div>
                    `;
                }
            });
            
            document.getElementById('checkoutItems').innerHTML = itemsHtml;
            document.getElementById('checkoutTotal').textContent = `RWF ${total.toLocaleString()}`;
            document.getElementById('totalAmountInput').value = total;
            document.getElementById('cartDataInput').value = JSON.stringify(cart);
        }
        
        // Clear cart after successful order
        <?php if (isset($success) && !$course): ?>
        localStorage.removeItem('gira_cart');
        <?php endif; ?>
        <?php endif; ?>
        
        <?php if (isset($success) && ($course || $service_order)): ?>
        // Redirect after successful payment
        setTimeout(() => {
            window.location.href = '<?php echo $redirect_url; ?>';
        }, 3000);
        <?php endif; ?>
        
        function showPaymentModal(amount, type) {
            let selectedMethod;
            
            if (type === 'product') {
                selectedMethod = document.querySelector('select[name="payment_method"]');
                if (!selectedMethod || !selectedMethod.value) {
                    alert('Please select a payment method first.');
                    return;
                }
                selectedMethod = { value: selectedMethod.value };
            } else {
                selectedMethod = document.querySelector('input[name="payment_method"]:checked');
                if (!selectedMethod) {
                    alert('Please select a payment method first.');
                    return;
                }
            }
            
            let modalContent = '';
            if (selectedMethod.value === 'mobile_money') {
                modalContent = `
                    <div style="padding: 2rem; padding-top: 3rem;">
                        <div style="text-align: center; margin-bottom: 2rem;">
                            <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; color: white; font-size: 2rem;">
                                <i class="fas fa-mobile-alt"></i>
                            </div>
                            <h3 style="color: var(--primary-blue); margin: 0; font-size: 1.5rem;">Mobile Money Payment</h3>
                            <p style="color: var(--text-secondary); margin: 0.5rem 0 0 0;">MTN Mobile Money</p>
                        </div>
                        
                        <div style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); padding: 2rem; border-radius: 16px; margin-bottom: 1.5rem; border: 1px solid #bae6fd;">
                            <h4 style="color: #0369a1; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                                <i class="fas fa-phone"></i> USSD Code
                            </h4>
                            <div style="background: white; padding: 1.5rem; border-radius: 12px; border: 2px dashed #0369a1; text-align: center; margin-bottom: 1rem;">
                                <p style="font-size: 1.3rem; font-weight: 700; color: #0369a1; margin: 0; font-family: monospace;">*182*1*1*0788663754*${amount}#</p>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; font-size: 0.9rem; color: #0369a1;">
                                <div><strong>Amount:</strong> RWF ${Number(amount).toLocaleString()}</div>
                                <div><strong>Network:</strong> MTN</div>
                            </div>
                        </div>
                        
                        <div style="background: #fef3cd; padding: 1.5rem; border-radius: 12px; margin-bottom: 2rem; border-left: 4px solid #f59e0b;">
                            <div style="display: flex; align-items: start; gap: 0.75rem;">
                                <i class="fas fa-info-circle" style="color: #f59e0b; margin-top: 0.25rem;"></i>
                                <div>
                                    <p style="margin: 0; color: #92400e; font-size: 0.9rem; line-height: 1.5;">
                                        <strong>Important:</strong> Payment integration is under development. Please pay using the USSD code above and send confirmation on WhatsApp, then wait for approval.
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div style="display: grid; gap: 1rem;">
                            <a href="https://wa.me/250788663754?text=Payment%20Confirmation%0A%0AAmount:%20RWF%20${Number(amount).toLocaleString()}%0APayment%20Method:%20Mobile%20Money%0ATransaction%20ID:%20[Enter%20your%20transaction%20ID]%0A%0APlease%20confirm%20my%20payment." target="_blank" style="width: 100%; padding: 1rem; background: #25D366; color: white; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 0.75rem; border-radius: 12px; font-weight: 600; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(37, 211, 102, 0.3);">
                                <i class="fab fa-whatsapp" style="font-size: 1.2rem;"></i> Send Payment Confirmation
                            </a>
                            <button onclick="confirmPayment('${selectedMethod.value}', '${type}')" class="btn btn-primary" style="width: 100%; padding: 1rem; font-weight: 600;">I have sent WhatsApp confirmation</button>
                            <button onclick="closePaymentModal()" class="btn btn-outline" style="width: 100%; padding: 1rem;">Cancel Payment</button>
                        </div>
                    </div>
                `;
            } else if (selectedMethod.value === 'bank_transfer') {
                modalContent = `
                    <div style="padding: 2rem; padding-top: 3rem;">
                        <div style="text-align: center; margin-bottom: 2rem;">
                            <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; color: white; font-size: 2rem;">
                                <i class="fas fa-university"></i>
                            </div>
                            <h3 style="color: var(--primary-blue); margin: 0; font-size: 1.5rem;">Bank Transfer Payment</h3>
                            <p style="color: var(--text-secondary); margin: 0.5rem 0 0 0;">Bank of Kigali</p>
                        </div>
                        
                        <div style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); padding: 2rem; border-radius: 16px; margin-bottom: 1.5rem; border: 1px solid #bae6fd;">
                            <h4 style="color: #0369a1; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                                <i class="fas fa-building"></i> Bank Details
                            </h4>
                            <div style="background: white; padding: 1.5rem; border-radius: 12px; margin-bottom: 1rem;">
                                <div style="display: grid; gap: 0.75rem; color: #0369a1;">
                                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid #e0f2fe;">
                                        <span style="font-weight: 600;">Bank:</span>
                                        <span>BANK OF KIGALI</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid #e0f2fe;">
                                        <span style="font-weight: 600;">Account (RWF):</span>
                                        <span style="font-family: monospace; font-weight: 700;">1001 8147 7487</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid #e0f2fe;">
                                        <span style="font-weight: 600;">Account (USD):</span>
                                        <span style="font-family: monospace; font-weight: 700;">1001 8165 1077</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; padding-bottom: 0.5rem; border-bottom: 1px solid #e0f2fe;">
                                        <span style="font-weight: 600;">Account Name:</span>
                                        <span>TUYISENGE THEONESTE</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; font-size: 1.1rem;">
                                        <span style="font-weight: 600;">Amount:</span>
                                        <span style="font-weight: 700; color: #dc2626;">RWF ${Number(amount).toLocaleString()}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div style="background: #fef3cd; padding: 1.5rem; border-radius: 12px; margin-bottom: 2rem; border-left: 4px solid #f59e0b;">
                            <div style="display: flex; align-items: start; gap: 0.75rem;">
                                <i class="fas fa-info-circle" style="color: #f59e0b; margin-top: 0.25rem;"></i>
                                <div>
                                    <p style="margin: 0; color: #92400e; font-size: 0.9rem; line-height: 1.5;">
                                        <strong>Important:</strong> Payment integration is under development. Please transfer using the above details and send confirmation on WhatsApp, then wait for approval.
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div style="display: grid; gap: 1rem;">
                            <a href="https://wa.me/250788663754?text=Payment%20Confirmation%0A%0AAmount:%20RWF%20${Number(amount).toLocaleString()}%0APayment%20Method:%20Bank%20Transfer%0AReference%20Number:%20[Enter%20your%20reference%20number]%0A%0APlease%20confirm%20my%20payment." target="_blank" style="width: 100%; padding: 1rem; background: #25D366; color: white; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 0.75rem; border-radius: 12px; font-weight: 600; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(37, 211, 102, 0.3);">
                                <i class="fab fa-whatsapp" style="font-size: 1.2rem;"></i> Send Payment Confirmation
                            </a>
                            <button onclick="confirmPayment('${selectedMethod.value}', '${type}')" class="btn btn-primary" style="width: 100%; padding: 1rem; font-weight: 600;">I have sent WhatsApp confirmation</button>
                            <button onclick="closePaymentModal()" class="btn btn-outline" style="width: 100%; padding: 1rem;">Cancel Payment</button>
                        </div>
                    </div>
                `;
            } else {
                modalContent = `
                    <div style="text-align: center; padding: 2rem;">
                        <h3 style="color: var(--primary-blue); margin-bottom: 1rem;">Credit/Debit Card Payment</h3>
                        <div style="background: #fef3cd; padding: 1.5rem; border-radius: 8px; margin-bottom: 1.5rem;">
                            <p style="margin: 0; color: #856404;">
                                <strong>NB:</strong> Card payment integration is still under development. Please use Mobile Money or Bank Transfer for now.
                            </p>
                        </div>
                        <button onclick="closePaymentModal()" class="btn btn-outline" style="width: 100%;">Choose Another Method</button>
                    </div>
                `;
            }
            
            document.getElementById('paymentModalContent').innerHTML = modalContent;
            document.getElementById('paymentModal').style.display = 'block';
        }
        
        function closePaymentModal() {
            document.getElementById('paymentModal').style.display = 'none';
        }
        
        function confirmPayment(method, type) {
            if (type === 'product') {
                // For products, submit the actual form
                document.getElementById('checkoutForm').submit();
            } else {
                // For courses/services, submit via hidden form
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="payment_method" value="${method}">
                    <input type="hidden" name="total_amount" value="${document.querySelector('input[name="total_amount"]').value}">
                    <input type="hidden" name="place_order" value="1">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function showProductPaymentInfo() {
            const paymentMethod = document.querySelector('select[name="payment_method"]').value;
            if (!paymentMethod) {
                alert('Please select a payment method');
                return false;
            }
            
            const amount = document.getElementById('totalAmountInput').value;
            showPaymentModal(amount, 'product');
            return false;
        }
    </script>
    
    <!-- Payment Modal -->
    <div id="paymentModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 10000; overflow-y: auto; padding: 1rem;">
        <div style="position: relative; top: 50%; transform: translateY(-50%); background: white; border-radius: 20px; width: 100%; max-width: 500px; margin: 0 auto; box-shadow: 0 25px 50px rgba(0,0,0,0.25); animation: modalSlideIn 0.3s ease-out;">
            <button onclick="closePaymentModal()" style="position: absolute; top: 1rem; right: 1rem; background: #f1f5f9; border: none; width: 40px; height: 40px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; color: #64748b; z-index: 1;">&times;</button>
            <div id="paymentModalContent"></div>
        </div>
    </div>
    
    <style>
        @keyframes modalSlideIn {
            from { opacity: 0; transform: translateY(-50%) scale(0.9); }
            to { opacity: 1; transform: translateY(-50%) scale(1); }
        }
        
        @media (max-width: 768px) {
            #paymentModal {
                padding: 0.5rem;
            }
            #paymentModal > div {
                top: 0;
                transform: none;
                margin-top: 2rem;
                margin-bottom: 2rem;
            }
        }
    </style>
</body>
</html>