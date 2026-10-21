<?php
session_start();

// Clear the session data, then the cookie, then the server-side session —
// session_destroy() on its own leaves the data in $_SESSION for this request
// and the cookie in the browser.
$_SESSION = [];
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

header('Location: index.php');
exit;
?>
