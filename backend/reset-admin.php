<?php
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

$email = 'admin@gira.com';
$password = 'admin123';
$hashed = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ? AND role = 'admin'");
$stmt->execute([$hashed, $email]);

if ($stmt->rowCount() > 0) {
    echo "✅ Password Reset!<br><br>";
    echo "Email: <b>$email</b><br>";
    echo "Password: <b>$password</b><br><br>";
    echo "<a href='admin/login.php'>Login Now</a><br><br>";
    echo "<span style='color:red'>DELETE THIS FILE NOW!</span>";
} else {
    $stmt = $conn->prepare("INSERT INTO users (email, password, full_name, role, is_active) VALUES (?, ?, 'Admin', 'admin', 1)");
    $stmt->execute([$email, $hashed]);
    echo "✅ Admin Created!<br><br>";
    echo "Email: <b>$email</b><br>";
    echo "Password: <b>$password</b><br><br>";
    echo "<a href='admin/login.php'>Login Now</a><br><br>";
    echo "<span style='color:red'>DELETE THIS FILE NOW!</span>";
}
?>
