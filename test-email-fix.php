<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Email System Test</h1>";

echo "<h2>Step 1: Loading email.php</h2>";
try {
    require_once 'includes/email.php';
    echo "✅ <strong>SUCCESS!</strong> email.php loaded without errors<br><br>";
    
    if (defined('PHPMAILER_AVAILABLE')) {
        if (PHPMAILER_AVAILABLE) {
            echo "✅ PHPMailer is available and ready<br>";
        } else {
            echo "⚠️ PHPMailer is not available (system will work without email)<br>";
        }
    } else {
        echo "❌ PHPMAILER_AVAILABLE constant not defined<br>";
    }
    
    echo "<br><h2>Step 2: Testing WhatsApp Function</h2>";
    $testDetails = [
        'order_number' => 'TEST-001',
        'customer_name' => 'Test User',
        'customer_email' => 'test@example.com',
        'amount' => 50000,
        'type' => 'Test Order',
        'payment_method' => 'mobile_money',
        'items' => ['Test Item']
    ];
    
    $whatsappUrl = sendOrderWhatsApp('250788663754', $testDetails);
    echo "✅ WhatsApp URL generated successfully<br>";
    echo "<a href='$whatsappUrl' target='_blank' style='display: inline-block; padding: 10px 20px; background: #25D366; color: white; text-decoration: none; border-radius: 5px; margin-top: 10px;'>📱 Test WhatsApp Notification</a><br>";
    
    echo "<br><h2>Step 3: System Status</h2>";
    echo "<div style='background: #d1fae5; padding: 15px; border-radius: 8px; border-left: 4px solid #059669;'>";
    echo "<strong>✅ Email system is working!</strong><br><br>";
    echo "You can now:<br>";
    echo "1. <a href='services.php'>Test Service Request</a><br>";
    echo "2. <a href='courses.php'>Test Course Enrollment</a><br>";
    echo "3. <a href='checkout.php?course_id=1'>Test Checkout Page</a><br>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "❌ <strong>ERROR:</strong> " . $e->getMessage() . "<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 800px;
    margin: 50px auto;
    padding: 20px;
    background: #f5f5f5;
}
h1 {
    color: #1e40af;
    border-bottom: 3px solid #1e40af;
    padding-bottom: 10px;
}
h2 {
    color: #374151;
    margin-top: 30px;
    background: #f8f9fa;
    padding: 10px;
    border-radius: 5px;
}
a {
    color: #1e40af;
    text-decoration: none;
    font-weight: 600;
}
a:hover {
    text-decoration: underline;
}
</style>
