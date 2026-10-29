<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/cors.php';
cors('POST');

require_once __DIR__ . '/../../includes/session.php';

session_unset();
session_destroy();

// Expire the cookie too, so the browser stops sending the dead session id.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'],
        'domain'   => $params['domain'],
        'secure'   => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => 'Lax',
    ]);
}

echo json_encode(['success' => true]);
?>
