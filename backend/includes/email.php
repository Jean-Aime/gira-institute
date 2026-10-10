<?php
// Check if vendor autoload exists
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

// Check if PHPMailer classes are available
if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
    define('PHPMAILER_AVAILABLE', true);
} else {
    define('PHPMAILER_AVAILABLE', false);
}

function sendOrderNotification($orderDetails) {
    $adminEmail = 'info@gira-institute.com';
    $adminPhone = '250788663754'; // Updated to correct number
    
    // Send Email
    sendOrderEmail($adminEmail, $orderDetails);
    
    // Send WhatsApp (returns WhatsApp URL)
    return sendOrderWhatsApp($adminPhone, $orderDetails);
}

function sendOrderEmail($to, $details) {
    if (!PHPMAILER_AVAILABLE) {
        error_log("PHPMailer not available. Email not sent to: $to");
        return false;
    }
    
    $config = include __DIR__ . '/../config/email.php';
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host = $config['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['smtp_username'];
        $mail->Password = $config['smtp_password'];
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $config['smtp_port'];
        $mail->SMTPDebug = 0;
        
        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($to);
        
        $mail->isHTML(true);
        $mail->Subject = "New Order: {$details['order_number']}";
        $mail->Body = getOrderEmailTemplate($details);
        
        $mail->send();
        return true;
    } catch (\Exception $e) {
        error_log("Email Error: " . $e->getMessage());
        return false;
    }
}

function sendOrderWhatsApp($phone, $details) {
    $paymentMethod = strtoupper(str_replace('_', ' ', $details['payment_method']));
    
    $message = "🛒 *NEW ORDER RECEIVED*\n\n";
    $message .= "📋 Order: {$details['order_number']}\n";
    $message .= "👤 Customer: {$details['customer_name']}\n";
    $message .= "📧 Email: {$details['customer_email']}\n";
    
    // Add phone if available
    if (isset($details['customer_phone']) && $details['customer_phone'] && $details['customer_phone'] !== 'Not provided') {
        $message .= "📱 Phone: {$details['customer_phone']}\n";
    }
    
    $message .= "💰 Amount: RWF " . number_format($details['amount']) . "\n";
    $message .= "💳 Payment: {$paymentMethod}\n";
    $message .= "📦 Type: {$details['type']}\n";
    
    if (!empty($details['items'])) {
        $message .= "\n📦 Details:\n";
        foreach ($details['items'] as $item) {
            $message .= "• {$item}\n";
        }
    }
    
    $message .= "\n⚠️ *WAITING FOR PAYMENT SCREENSHOT*\n";
    $message .= "Customer should send proof of payment\n";
    $message .= "\n⏰ " . date('M d, Y H:i');
    
    return "https://wa.me/{$phone}?text=" . urlencode($message);
}

function getOrderEmailTemplate($details) {
    $items = '';
    if (!empty($details['items'])) {
        foreach ($details['items'] as $item) {
            $items .= "<li style='padding: 8px 0; border-bottom: 1px solid #e5e7eb;'>$item</li>";
        }
    }
    
    $paymentMethod = strtoupper(str_replace('_', ' ', $details['payment_method']));
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; background: white; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
            .content { padding: 30px; }
            .order-box { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; }
            .warning-box { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
            .footer { background: #f8f9fa; padding: 20px; text-align: center; font-size: 12px; color: #6b7280; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🛒 New Order Received</h1>
            </div>
            <div class='content'>
                <h2>Order Details</h2>
                <div class='order-box'>
                    <p><strong>Order Number:</strong> {$details['order_number']}</p>
                    <p><strong>Customer:</strong> {$details['customer_name']}</p>
                    <p><strong>Email:</strong> {$details['customer_email']}</p>
                    <p><strong>Amount:</strong> RWF " . number_format($details['amount']) . "</p>
                    <p><strong>Payment Method:</strong> {$paymentMethod}</p>
                    <p><strong>Type:</strong> {$details['type']}</p>
                    <p><strong>Date:</strong> " . date('M d, Y H:i') . "</p>
                </div>
                " . ($items ? "<h3>Order Items:</h3><ul style='list-style: none; padding: 0;'>$items</ul>" : "") . "
                <div class='warning-box'>
                    <strong>⚠️ WAITING FOR PAYMENT SCREENSHOT</strong><br>
                    Customer should send payment proof via WhatsApp: +250788663754
                </div>
                <p style='margin-top: 20px;'><a href='http://localhost/gira-institute/admin/orders.php' style='background: #667eea; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; display: inline-block;'>View in Dashboard</a></p>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " GIRA Institute. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
}

// For testing without SMTP, use this simple function
function sendOTPEmailSimple($email, $otp, $name = '') {
    // For development - just log the OTP instead of sending email
    error_log("OTP for $email: $otp");
    
    // Return true to simulate successful email sending
    return true;
}

function sendOTPEmail($email, $otp, $name = '') {
    if (!PHPMAILER_AVAILABLE) {
        error_log("PHPMailer not available. OTP for $email: $otp");
        return true; // Return true to allow login to proceed
    }
    
    $config = include __DIR__ . '/../config/email.php';
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = $config['smtp_host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['smtp_username'];
        $mail->Password   = $config['smtp_password'];
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $config['smtp_port'];
        $mail->SMTPDebug  = 0; // Disable debugging
        
        // Recipients
        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($email, $name);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = "GIRA Learning - Verification Code: $otp";
        $mail->Body    = getEmailTemplate($otp, $name);
        
        $mail->send();
        return true;
    } catch (\Exception $e) {
        error_log("Email Error: " . $e->getMessage());
        return false;
    }
}

function getEmailTemplate($otp, $name) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333; background: #f5f5f5; }
            .email-container { max-width: 600px; margin: 20px auto; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 40px 30px; text-align: center; }
            .header h1 { font-size: 28px; font-weight: 700; margin-bottom: 8px; }
            .header p { font-size: 16px; opacity: 0.9; }
            .content { padding: 40px 30px; }
            .greeting { font-size: 20px; color: #374151; margin-bottom: 20px; font-weight: 600; }
            .message { font-size: 16px; color: #6b7280; margin-bottom: 30px; line-height: 1.7; }
            .otp-container { text-align: center; margin: 30px 0; }
            .otp-label { font-size: 14px; color: #6b7280; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 1px; }
            .otp-code { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 40px; font-size: 32px; font-weight: bold; border-radius: 12px; letter-spacing: 8px; display: inline-block; box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3); }
            .expiry { background: #fef3cd; color: #856404; padding: 15px; border-radius: 8px; margin: 25px 0; text-align: center; font-size: 14px; border: 1px solid #ffeaa7; }
            .security-note { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 25px 0; border-left: 4px solid #667eea; }
            .security-note h4 { color: #374151; margin-bottom: 8px; font-size: 16px; }
            .security-note p { color: #6b7280; font-size: 14px; }
            .footer { background: #f8f9fa; padding: 30px; text-align: center; border-top: 1px solid #e5e7eb; }
            .footer p { color: #6b7280; font-size: 12px; margin-bottom: 5px; }
            .company-info { margin-top: 15px; }
            .company-info p { color: #9ca3af; font-size: 11px; }
        </style>
    </head>
    <body>
        <div class='email-container'>
            <div class='header'>
                <h1>🎓 GIRA Learning</h1>
                <p>Global Institute of Research & Advisory</p>
            </div>
            <div class='content'>
                <div class='greeting'>Hello " . htmlspecialchars($name ?: 'Valued User') . ",</div>
                
                <div class='message'>
                    Thank you for choosing GIRA Learning Platform. To complete your verification, please use the code below:
                </div>
                
                <div class='otp-container'>
                    <div class='otp-label'>Verification Code</div>
                    <div class='otp-code'>$otp</div>
                </div>
                
                <div class='expiry'>
                    ⏰ <strong>Important:</strong> This code will expire in 10 minutes for security purposes.
                </div>
                
                <div class='security-note'>
                    <h4>🔒 Security Notice</h4>
                    <p>If you didn't request this verification code, please ignore this email. Never share this code with anyone. GIRA staff will never ask for your verification code.</p>
                </div>
                
                <div class='message'>
                    Best regards,<br>
                    <strong>The GIRA Learning Team</strong>
                </div>
            </div>
            <div class='footer'>
                <p><strong>Global Institute of Research & Advisory (GIRA)</strong></p>
                <p>Empowering Excellence Through Knowledge</p>
                <div class='company-info'>
                    <p>Kicukiro District, Kigali, Rwanda | +250 788663754 | info@gira.org</p>
                    <p>&copy; " . date('Y') . " GIRA Learning. All rights reserved.</p>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";
}

function generateOTP() {
    return sprintf("%06d", mt_rand(100000, 999999));
}
?>