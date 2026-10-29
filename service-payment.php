<?php
require_once __DIR__ . '/includes/session.php';

// Legacy HTML payment screen: a write must not be triggered by a foreign page
// form-posting our users' session cookies at us.
require_once __DIR__ . '/includes/origin-guard.php';
reject_untrusted_origin('text/html');

// ...and it must carry this session's token.
gira_csrf_require(true);

require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Ensure payment_status column exists
try {
    $conn->exec("ALTER TABLE service_requests 
                 ADD COLUMN IF NOT EXISTS payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
                 ADD COLUMN IF NOT EXISTS payment_date TIMESTAMP NULL,
                 ADD COLUMN IF NOT EXISTS base_price DECIMAL(10,2) DEFAULT 0");
} catch (PDOException $e) {
    // Columns might already exist
}

// Get service request details
$request_id = $_GET['id'] ?? 0;
$query = "SELECT sr.*, s.name as service_name, 
                 COALESCE(s.base_price, sr.base_price, 0) as base_price, 
                 s.description as service_description,
                 COALESCE(sr.payment_status, 'pending') as payment_status
          FROM service_requests sr
          LEFT JOIN services s ON sr.service_id = s.id
          WHERE sr.id = ? AND sr.user_id = ? AND COALESCE(sr.payment_status, 'pending') = 'pending'";
$stmt = $conn->prepare($query);
$stmt->execute([$request_id, $_SESSION['user_id']]);
$service_request = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service_request) {
    header('Location: services.php');
    exit();
}

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Mobile Money and Bank Transfer are the only methods offered: the buyer
    // transfers and staff verify the payment. Do not re-add a card / online
    // option until a gateway can actually take the payment. The stored values
    // match api/student/service-pay.php so both flows read the same in admin.
    $allowed_methods = ['momo' => 'mobile_money', 'bank' => 'bank_transfer'];
    $submitted_method = $_POST['payment_method'] ?? '';

    if (!isset($allowed_methods[$submitted_method])) {
        http_response_code(400);
        $error = 'Choose a payment method: Mobile Money or Bank Transfer.';
    } else {
        try {
            // Ensure payment columns exist before updating
            $conn->exec("ALTER TABLE service_requests
                         ADD COLUMN IF NOT EXISTS payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
                         ADD COLUMN IF NOT EXISTS payment_date TIMESTAMP NULL");

            // Update payment status
            $query = "UPDATE service_requests SET payment_status = 'paid', payment_date = NOW() WHERE id = ? AND user_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->execute([$request_id, $_SESSION['user_id']]);

            // Verify the update worked
            $verify_query = "SELECT payment_status FROM service_requests WHERE id = ? AND user_id = ?";
            $verify_stmt = $conn->prepare($verify_query);
            $verify_stmt->execute([$request_id, $_SESSION['user_id']]);
            $updated_status = $verify_stmt->fetchColumn();

            if ($updated_status !== 'paid') {
                throw new Exception('Payment status update failed');
            }

            // Create payment record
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

            $query = "INSERT INTO service_payments (service_request_id, user_id, amount, payment_method, payment_reference)
                      VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->execute([
                $request_id,
                $_SESSION['user_id'],
                $service_request['base_price'],
                $allowed_methods[$submitted_method],
                'PAY_' . time() . '_' . $request_id
            ]);

            header('Location: student/my-services-pro.php?payment=success');
            exit();
        } catch (Exception $e) {
            $error = "Payment processing failed: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Payment - GIRA</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <section class="courses-main">
        <div class="container">
            <h1 style="text-align: center; margin-bottom: 2rem; color: var(--primary-blue);">Service Payment</h1>
            
            <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div style="max-width: 1000px; margin: 0 auto;">
                <div style="display: grid; grid-template-columns: 1fr 400px; gap: 3rem; align-items: start;" class="payment-grid">
                    
                    <!-- Service Details -->
                    <div class="card" style="padding: 2.5rem;">
                        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 2px solid var(--border-light);">
                            <div style="width: 60px; height: 60px; background: var(--gradient-secondary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem;">
                                <i class="fas fa-cogs"></i>
                            </div>
                            <div>
                                <h2 style="margin: 0; color: var(--primary-blue); font-size: 1.8rem;"><?php echo htmlspecialchars($service_request['service_name'] ?? $service_request['title']); ?></h2>
                                <p style="margin: 0; color: var(--text-secondary); font-size: 1rem;">Professional Service Request</p>
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 2rem;">
                            <h3 style="color: var(--text-primary); margin-bottom: 1rem; font-size: 1.3rem;">Service Overview</h3>
                            <p style="color: var(--text-secondary); line-height: 1.7; font-size: 1rem;"><?php echo htmlspecialchars($service_request['service_description'] ?? $service_request['description']); ?></p>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                            <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: 12px; text-align: center;">
                                <div style="color: var(--primary-blue); font-size: 1.5rem; margin-bottom: 0.5rem;"><i class="fas fa-calendar-alt"></i></div>
                                <div style="font-weight: 600; color: var(--text-primary);">Request Date</div>
                                <div style="color: var(--text-secondary); font-size: 0.9rem;"><?php echo date('M j, Y', strtotime($service_request['created_at'])); ?></div>
                            </div>
                            <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: 12px; text-align: center;">
                                <div style="color: var(--secondary-green); font-size: 1.5rem; margin-bottom: 0.5rem;"><i class="fas fa-clock"></i></div>
                                <div style="font-weight: 600; color: var(--text-primary);">Status</div>
                                <div style="color: var(--text-secondary); font-size: 0.9rem;"><?php echo ucfirst($service_request['status']); ?></div>
                            </div>
                            <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: 12px; text-align: center;">
                                <div style="color: var(--accent-gold); font-size: 1.5rem; margin-bottom: 0.5rem;"><i class="fas fa-user-tie"></i></div>
                                <div style="font-weight: 600; color: var(--text-primary);">Service Type</div>
                                <div style="color: var(--text-secondary); font-size: 0.9rem;">Professional Consulting</div>
                            </div>
                        </div>
                        
                        <div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 2rem; border-radius: 16px; border-left: 4px solid var(--secondary-green);">
                            <h4 style="color: var(--secondary-green); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                                <i class="fas fa-check-circle"></i> Service Includes
                            </h4>
                            <ul style="margin: 0; padding-left: 1.5rem; color: var(--text-secondary); line-height: 1.8;">
                                <li>Expert consultation and analysis</li>
                                <li>Detailed service delivery</li>
                                <li>Professional documentation</li>
                                <li>Follow-up support included</li>
                                <li>Quality assurance guarantee</li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Payment Sidebar -->
                    <div class="card" style="padding: 2.5rem; position: sticky; top: 2rem;">
                        <div style="text-align: center; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 2px solid var(--border-light);">
                            <div style="font-size: 0.9rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.5rem;">Service Fee</div>
                            <div style="font-size: 2.5rem; font-weight: 800; color: var(--primary-blue); margin-bottom: 0.5rem;">
                                RWF <?php echo number_format($service_request['base_price']); ?>
                            </div>
                            <div style="color: var(--secondary-green); font-weight: 600; font-size: 0.9rem;">
                                <i class="fas fa-tag"></i> Professional service fee
                            </div>
                        </div>
                        
                        <form method="POST" style="margin-bottom: 2rem;"><?php echo gira_csrf_field(); ?>
                            <div class="form-group">
                                <label style="font-weight: 600; color: var(--text-primary); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                                    <i class="fas fa-money-bill-wave"></i> Payment Method
                                </label>
                                <div style="space-y: 0.75rem;">
                                    <label style="display: flex; align-items: center; padding: 1rem; border: 2px solid var(--border-color); border-radius: 12px; cursor: pointer; transition: all 0.3s ease;" class="payment-option">
                                        <input type="radio" name="payment_method" value="momo" required style="margin-right: 1rem;">
                                        <div style="flex: 1;">
                                            <div style="font-weight: 600; color: var(--text-primary);">Mobile Money</div>
                                            <div style="font-size: 0.85rem; color: var(--text-secondary);">MTN Mobile Money, Airtel Money</div>
                                        </div>
                                        <i class="fas fa-mobile-alt" style="color: var(--primary-blue);"></i>
                                    </label>
                                    
                                    <label style="display: flex; align-items: center; padding: 1rem; border: 2px solid var(--border-color); border-radius: 12px; cursor: pointer; transition: all 0.3s ease; margin-top: 0.75rem;" class="payment-option">
                                        <input type="radio" name="payment_method" value="bank" required style="margin-right: 1rem;">
                                        <div style="flex: 1;">
                                            <div style="font-weight: 600; color: var(--text-primary);">Bank Transfer</div>
                                            <div style="font-size: 0.85rem; color: var(--text-secondary);">Direct bank transfer</div>
                                        </div>
                                        <i class="fas fa-university" style="color: var(--secondary-green);"></i>
                                    </label>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn" style="width: 100%; padding: 1.25rem; font-size: 1.1rem; font-weight: 600; background: var(--gradient-secondary); border: none; border-radius: 12px; color: white; box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3); transition: all 0.3s ease;">
                                <i class="fas fa-check-circle" style="margin-right: 0.75rem;"></i>
                                Confirm Payment - RWF <?php echo number_format($service_request['base_price']); ?>
                            </button>
                        </form>
                        
                        <div style="background: #f0f9ff; padding: 1.5rem; border-radius: 12px; border: 1px solid #bae6fd; margin-bottom: 1.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem; color: #0369a1; font-weight: 600;">
                                <i class="fas fa-info-circle"></i> Payment Instructions
                            </div>
                            <div style="color: #0369a1; font-size: 0.9rem; line-height: 1.6;">
                                <strong>Mobile Money:</strong> Send RWF <?php echo number_format($service_request['base_price']); ?> to +250 788 663 754<br>
                                <strong>Bank Transfer:</strong> Account #123456789 (Bank of Kigali)<br>
                                <strong>Confirm:</strong> Send the transfer confirmation on WhatsApp to +250 788 663 754 so we can verify your payment.
                            </div>
                        </div>
                        
                        <div style="background: #f0f9ff; padding: 1.5rem; border-radius: 12px; border: 1px solid #bae6fd;">
                            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem; color: #0369a1; font-weight: 600;">
                                <i class="fas fa-shield-alt"></i> Before You Pay
                            </div>
                            <ul style="margin: 0; padding-left: 1.5rem; color: #0369a1; font-size: 0.9rem; line-height: 1.6;">
                                <li>Only transfer to the number and account shown above</li>
                                <li>Keep your transfer confirmation as proof</li>
                                <li>Service delivery guarantee</li>
                                <li>Professional quality assurance</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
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
            .payment-grid {
                grid-template-columns: 1fr !important;
                gap: 2rem !important;
            }
        }
    </style>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>