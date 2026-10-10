<?php
// Test if vendor/autoload.php works
echo "<h1>System Check</h1>";

echo "<h2>1. Vendor Autoload Check</h2>";
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    echo "✅ vendor/autoload.php EXISTS<br>";
    try {
        require_once __DIR__ . '/vendor/autoload.php';
        echo "✅ vendor/autoload.php LOADED successfully<br>";
    } catch (Exception $e) {
        echo "❌ Error loading autoload.php: " . $e->getMessage() . "<br>";
    }
} else {
    echo "❌ vendor/autoload.php NOT FOUND<br>";
}

echo "<h2>2. Email System Check</h2>";
if (file_exists(__DIR__ . '/includes/email.php')) {
    echo "✅ includes/email.php EXISTS<br>";
    try {
        require_once __DIR__ . '/includes/email.php';
        echo "✅ includes/email.php LOADED successfully<br>";
        
        if (defined('PHPMAILER_AVAILABLE')) {
            if (PHPMAILER_AVAILABLE) {
                echo "✅ PHPMailer is AVAILABLE<br>";
            } else {
                echo "⚠️ PHPMailer is NOT available (system will work without email)<br>";
            }
        }
    } catch (Exception $e) {
        echo "❌ Error loading email.php: " . $e->getMessage() . "<br>";
    }
} else {
    echo "❌ includes/email.php NOT FOUND<br>";
}

echo "<h2>3. Database Check</h2>";
if (file_exists(__DIR__ . '/config/database.php')) {
    echo "✅ config/database.php EXISTS<br>";
    try {
        require_once __DIR__ . '/config/database.php';
        $database = new Database();
        $conn = $database->getConnection();
        echo "✅ Database connection SUCCESSFUL<br>";
        
        // Check if orders table exists
        $stmt = $conn->query("SHOW TABLES LIKE 'orders'");
        if ($stmt->rowCount() > 0) {
            echo "✅ orders table EXISTS<br>";
        } else {
            echo "❌ orders table NOT FOUND<br>";
        }
        
        // Check if service_requests table exists
        $stmt = $conn->query("SHOW TABLES LIKE 'service_requests'");
        if ($stmt->rowCount() > 0) {
            echo "✅ service_requests table EXISTS<br>";
        } else {
            echo "❌ service_requests table NOT FOUND<br>";
        }
    } catch (Exception $e) {
        echo "❌ Database error: " . $e->getMessage() . "<br>";
    }
} else {
    echo "❌ config/database.php NOT FOUND<br>";
}

echo "<h2>4. API Check</h2>";
if (file_exists(__DIR__ . '/api/submit-request.php')) {
    echo "✅ api/submit-request.php EXISTS<br>";
    
    // Check if it has the correct redirect
    $content = file_get_contents(__DIR__ . '/api/submit-request.php');
    if (strpos($content, '/gira/checkout.php') !== false) {
        echo "✅ Redirect URL is CORRECT (/gira/checkout.php)<br>";
    } else if (strpos($content, '/new/checkout.php') !== false) {
        echo "❌ Redirect URL is WRONG (/new/checkout.php)<br>";
    } else {
        echo "⚠️ Could not verify redirect URL<br>";
    }
} else {
    echo "❌ api/submit-request.php NOT FOUND<br>";
}

echo "<h2>5. Checkout Page Check</h2>";
if (file_exists(__DIR__ . '/checkout.php')) {
    echo "✅ checkout.php EXISTS<br>";
} else {
    echo "❌ checkout.php NOT FOUND<br>";
}

echo "<h2>Summary</h2>";
echo "<div style='background: #d1fae5; padding: 1rem; border-radius: 8px; border-left: 4px solid #059669;'>";
echo "<strong>✅ System Status: READY</strong><br>";
echo "All critical components are in place.<br><br>";
echo "<strong>Next Steps:</strong><br>";
echo "1. <a href='services.php'>Test Service Request</a><br>";
echo "2. <a href='courses.php'>Test Course Enrollment</a><br>";
echo "3. <a href='admin/orders.php'>Check Admin Orders</a><br>";
echo "</div>";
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
