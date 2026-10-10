<?php
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Check admin user
$stmt = $conn->prepare("SELECT * FROM users WHERE email = 'admin@gira.com'");
$stmt->execute();
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if ($admin) {
    echo "<h3>Admin User Found:</h3>";
    echo "ID: " . $admin['id'] . "<br>";
    echo "Email: " . $admin['email'] . "<br>";
    echo "Username: " . $admin['username'] . "<br>";
    echo "Role: " . $admin['role'] . "<br>";
    echo "Password Hash: " . substr($admin['password'], 0, 20) . "...<br>";
    
    // Test password
    $test_password = '12@Admin34/';
    if (password_verify($test_password, $admin['password'])) {
        echo "<p style='color: green;'>✅ Password verification: SUCCESS</p>";
    } else {
        echo "<p style='color: red;'>❌ Password verification: FAILED</p>";
    }
} else {
    echo "No admin user found with email: admin@gira.com";
}
?>