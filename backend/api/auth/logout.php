<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/cors.php';
cors('POST');

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
session_unset();
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'],
        'domain'   => $params['domain'],
        'secure'   => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'] ?? 'Lax',
    ]);
}
session_destroy();

echo json_encode(['success' => true]);
?>
