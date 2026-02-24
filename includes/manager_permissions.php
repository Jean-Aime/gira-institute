<?php
/**
 * Manager Permissions Helper
 * Check if current user has specific permissions
 */

function hasPermission($permission) {
    // Admins have all permissions
    if ($_SESSION['role'] === 'admin') {
        return true;
    }
    
    // Check if user is a manager
    if ($_SESSION['role'] !== 'manager') {
        return false;
    }
    
    // Get manager permissions from database
    require_once __DIR__ . '/../config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    
    $query = "SELECT permissions FROM managers WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$result) {
        return false;
    }
    
    $permissions = json_decode($result['permissions'], true);
    return in_array($permission, $permissions);
}

function requirePermission($permission) {
    // Admin always has access
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        return true;
    }
    
    // Check if manager has permission
    if (!hasPermission($permission)) {
        header('Location: ../login.php?error=no_permission');
        exit();
    }
    
    return true;
}

function getManagerPermissions() {
    if ($_SESSION['role'] === 'admin') {
        return ['all'];
    }
    
    if ($_SESSION['role'] !== 'manager') {
        return [];
    }
    
    require_once __DIR__ . '/../config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    
    $query = "SELECT permissions FROM managers WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$result) {
        return [];
    }
    
    return json_decode($result['permissions'], true);
}
?>
