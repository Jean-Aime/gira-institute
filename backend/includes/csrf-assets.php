<?php
/**
 * Token hand-off for server-rendered pages.
 *
 * Include once in <head> (or wherever the page's first script lives). It
 * prints the session token, then loads the bridge that attaches it to the
 * page's existing fetch/XHR calls and POST forms.
 *
 * No session, no output: a page that has already flushed its headers cannot
 * start one here without losing the cookie header.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    return;
}

if (!function_exists('gira_csrf_token')) {
    require_once __DIR__ . '/csrf.php';
}

// /app/backend/admin/page.php -> /app/backend/assets/js/csrf.js
$__gira_dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$__gira_dir = preg_replace('#/(admin|student)$#', '', $__gira_dir);
$__gira_src = $__gira_dir . '/assets/js/csrf.js';
$__gira_token = gira_csrf_token();
?>
<meta name="csrf-token" content="<?php echo htmlspecialchars($__gira_token, ENT_QUOTES, 'UTF-8'); ?>">
<script>window.GIRA_CSRF_TOKEN = <?php echo json_encode($__gira_token, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>
<script src="<?php echo htmlspecialchars($__gira_src, ENT_QUOTES, 'UTF-8'); ?>"></script>
<?php unset($__gira_dir, $__gira_src, $__gira_token); ?>
