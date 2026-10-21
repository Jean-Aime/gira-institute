<?php
/**
 * Single source of truth for the session cookie.
 *
 * - httponly: the cookie is never visible to JavaScript.
 * - samesite=Lax: not sent on cross-site POSTs (first line of CSRF defence).
 * - path=/: one session for the whole host, so the SPA and the legacy PHP
 *   pages share the same login state.
 * - secure: enabled automatically when the request arrived over HTTPS (or a
 *   TLS-terminating proxy said so), so the flag needs no per-environment edit.
 */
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
        // Managers get only what they were granted — same source of truth as the
        // JSON APIs (hasPermission() in includes/manager_permissions.php). Granting
        // every module here made the legacy screens bypass that table entirely.
        require_once __DIR__ . '/manager_permissions.php';
        if (hasPermission($module)) {
            return true;
        }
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

// Check if user is logged in (used by ajax endpoints)
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

// Get current user ID (used by ajax endpoints)
function getUserId(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * JSON-aware guards for the /api endpoints.
 *
 * The legacy guards above (checkAdmin, checkRole, ...) answer with a
 * `Location:` redirect to a login page — correct for the PHP pages, but a
 * fetch() follows that redirect into an HTML/404 body and the SPA can never
 * recover. These variants answer 401/403 as JSON, which the React app can
 * handle uniformly (it listens for 401 and returns the user to /login).
 */
function apiRequireLogin(): void {
    if (!isLoggedIn()) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Unauthenticated']);
        exit;
    }
}

/**
 * @param string[]   $roles      Allowed session roles, e.g. ['admin'].
 * @param string|null $permission Optional module permission required for managers.
 */
function apiRequireRole(array $roles, ?string $permission = null): void {
    apiRequireLogin();
    $role = $_SESSION['role'] ?? '';
    if (!in_array($role, $roles, true)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Forbidden']);
        exit;
    }
    if ($permission !== null && $role === 'manager') {
        require_once __DIR__ . '/manager_permissions.php';
        if (!hasPermission($permission)) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Forbidden']);
            exit;
        }
    }
}
?>