<?php
require_once __DIR__ . '/includes/email.php';

if ($_POST) {
    $test_email = $_POST['email'] ?? '';
    $otp = generateOTP();
    
    if ($test_email) {
        echo "<h3>Testing email to: " . htmlspecialchars($test_email) . "</h3>";
        echo "<p>Generated OTP: <strong>$otp</strong></p>";
        
        if (sendOTPEmail($test_email, $otp, 'Test User')) {
            echo "<p style='color: green;'>✅ Email sent successfully! Check your inbox.</p>";
        } else {
            echo "<p style='color: red;'>❌ Email failed to send. Check SMTP configuration.</p>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Email Test - GIRA</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 500px; margin: 50px auto; padding: 20px; }
        input, button { padding: 10px; margin: 5px 0; width: 100%; }
        button { background: #007cba; color: white; border: none; cursor: pointer; }
    </style>
</head>
<body>
    <h2>Test Email Functionality</h2>
    <form method="POST">
        <input type="email" name="email" placeholder="Enter your email to test" required>
        <button type="submit">Send Test OTP</button>
    </form>
    
    <hr>
    <h3>SMTP Configuration Status:</h3>
    <?php
    $config = include __DIR__ . '/config/email.php';
    echo "<p>SMTP Host: " . $config['smtp_host'] . "</p>";
    echo "<p>SMTP Username: " . $config['smtp_username'] . "</p>";
    echo "<p>SMTP Password: " . (strlen($config['smtp_password']) > 5 ? "Configured" : "Not Set") . "</p>";
    ?>
</body>
</html>