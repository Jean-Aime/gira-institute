<?php
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Admin credentials
$email = 'admin@gira.com';
$password = '12@Admin34/';
$full_name = 'GIRA Administrator';
$username = 'admin';

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Force update admin user
$stmt = $conn->prepare("UPDATE users SET password = ?, full_name = ?, username = ?, role = 'admin', is_active = 1, email_verified = 1 WHERE email = ?");

if ($stmt->execute([$hashed_password, $full_name, $username, $email])) {
    echo "Admin user updated successfully!<br>";
    echo "Email: admin@gira.com<br>";
    echo "Password: 12@Admin34/<br>";
    echo "Role: admin<br>";
    echo "<a href='admin/login.php'>Login to Admin Panel</a>";
} else {
    echo "Failed to update admin user.";
}
?>