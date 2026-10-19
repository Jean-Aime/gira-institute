<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/cors.php';
cors('GET, POST, OPTIONS');

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['user' => null]);
    exit;
}

echo json_encode([
    'user' => [
        'id'        => (int)$_SESSION['user_id'],
        'full_name' => $_SESSION['full_name'] ?? '',
        'email'     => $_SESSION['email']     ?? '',
        'role'      => $_SESSION['role']      ?? 'student',
    ],
]);
?>
