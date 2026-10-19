<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/cors.php';
cors('POST');

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
session_unset();
session_destroy();

echo json_encode(['success' => true]);
?>
