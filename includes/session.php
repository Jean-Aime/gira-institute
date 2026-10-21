<?php
// Single source of truth for the session cookie (mirrors backend/includes/session.php).
$__gira_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$__gira_fwd   = strtolower(trim((string)explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0]));
if ($__gira_fwd === 'https' || $__gira_fwd === 'http') {
    $__gira_https = ($__gira_fwd === 'https');
}
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'path'     => '/',
    'secure'   => $__gira_https,
]);
unset($__gira_https, $__gira_fwd);
session_start();

// Check if user is logged in
function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit;
    }
}

// Check if user is logged in for admin
function checkAdminLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

// Check if user has specific role
function checkRole($required_role) {
    checkLogin();
    if ($_SESSION['role'] !== $required_role) {
        header('Location: ../login.php');
        exit;
    }
}

// Check if user is admin
function checkAdmin() {
    checkAdminLogin();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: login.php');
        exit;
    }
}

// Check if user is admin or manager
function checkAdminOrManager() {
    checkAdminLogin();
    if (!in_array($_SESSION['role'], ['admin', 'manager'])) {
        header('Location: login.php');
        exit;
    }
}

// Check if user has permission for specific module
function checkPermission($module) {
    checkAdminLogin();
    if ($_SESSION['role'] === 'admin') {
        return true; // Admin has all permissions
    }
    if ($_SESSION['role'] === 'manager') {
        return true; // For now, all managers have all permissions
    }
    header('Location: login.php');
    exit;
}

// Check if user is manager
function checkManager() {
    checkRole('manager');
}

// Check if user is student
function checkStudent() {
    checkRole('student');
}

// Get current user info
function getCurrentUser() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'email' => $_SESSION['email'] ?? null,
        'full_name' => $_SESSION['full_name'] ?? null,
        'role' => $_SESSION['role'] ?? null
    ];
}
?>