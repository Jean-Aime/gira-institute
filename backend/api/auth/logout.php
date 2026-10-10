<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST');

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
session_unset();
session_destroy();

echo json_encode(['success' => true]);
?>
