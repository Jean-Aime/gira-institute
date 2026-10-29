<?php
/**
 * Per-session CSRF tokens (synchronizer token pattern).
 *
 * The origin guard in config/cors.php stops a *page on another site* from
 * posting here. This layer covers the rest: a token that only this browser
 * session knows, so a request forged by markup the browser will happily submit
 * (an image, an auto-submitting form, a legacy client that sends no Origin)
 * still cannot mutate anything.
 *
 * The token is generated once per session, sent to clients as:
 *
 *   - the X-CSRF-Token header (the SPA, the legacy JS shim);
 *   - a `_csrf` form field (server-rendered legacy forms);
 *   - a meta tag for page scripts (see gira_csrf_meta()).
 *
 * It is regenerated on login/registration (privilege change) and the session
 * is discarded on logout, so a token never outlives the session it belongs to.
 *
 * Usage:
 *
 *   API endpoints      nothing to add — cors() and includes/session.php enforce
 *                      it automatically for every POST/PUT/PATCH/DELETE.
 *   Legacy HTML pages  echo gira_csrf_field() inside the form, then call
 *                      gira_csrf_require(true) in the POST branch.
 */

if (!function_exists('gira_csrf_session_start')) {
    /**
     * Start the session with the project's cookie settings, whoever asks first.
     *
     * cors() runs before includes/session.php in most API files, so the CSRF
     * check may need a session before session.php is included. This defers to
     * gira_session_start() once session.php has been loaded so the cookie
     * attributes are identical in both paths.
     */
    function gira_csrf_session_start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        if (function_exists('gira_session_start')) {
            gira_session_start();
            return;
        }
        require_once __DIR__ . '/session.php';
    }
}

if (!function_exists('gira_csrf_token')) {
    /**
     * The current session's token, created on first use.
     */
    function gira_csrf_token(): string
    {
        gira_csrf_session_start();

        $token = $_SESSION['csrf_token'] ?? '';
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            $_SESSION['csrf_token'] = $token;
        }

        return $token;
    }
}

if (!function_exists('gira_csrf_rotate')) {
    /**
     * Replace the token — call after a privilege change (login, registration).
     */
    function gira_csrf_rotate(): string
    {
        gira_csrf_session_start();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('gira_csrf_submitted_token')) {
    /**
     * The token the client sent, from the header or the `_csrf` form field.
     *
     * The body is not parsed here on purpose: php://input has to stay readable
     * for the JSON handlers that follow.
     */
    function gira_csrf_submitted_token(): ?string
    {
        $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (is_string($header) && $header !== '') {
            return $header;
        }

        // `_csrf` is the field the new helper renders; `csrf_token` is the name
        // several legacy screens already use, so both are accepted.
        foreach (['_csrf', 'csrf_token'] as $field) {
            $value = $_POST[$field] ?? '';
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}

if (!function_exists('gira_csrf_is_valid')) {
    function gira_csrf_is_valid(?string $token): bool
    {
        $expected = $_SESSION['csrf_token'] ?? '';
        return is_string($expected)
            && $expected !== ''
            && is_string($token)
            && $token !== ''
            && hash_equals($expected, $token);
    }
}

if (!function_exists('gira_csrf_method_is_mutating')) {
    function gira_csrf_method_is_mutating(?string $method = null): bool
    {
        $method = strtoupper($method ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        return in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true);
    }
}

if (!function_exists('gira_csrf_require')) {
    /**
     * End the request with 403 unless this is a mutating request carrying the
     * session token. Safe to call more than once per request.
     *
     * @param bool   $html    Render a readable page instead of JSON (legacy forms).
     * @param string $message Optional wording for the rejection.
     */
    function gira_csrf_require(bool $html = false, string $message = ''): void
    {
        static $passed = false;

        if ($passed || !gira_csrf_method_is_mutating()) {
            return;
        }

        // A write from another site is refused before the token is even read.
        // The JSON API already does this in cors(); legacy pages reach it here.
        require_once __DIR__ . '/../config/cors.php';
        reject_untrusted_origin($html ? 'text/html' : 'application/json');

        gira_csrf_session_start();

        if (gira_csrf_is_valid(gira_csrf_submitted_token())) {
            $passed = true;
            return;
        }

        http_response_code(403);
        $message = $message !== ''
            ? $message
            : 'Your session expired or this form is out of date. Reload the page and try again.';

        if ($html) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
               . '<title>Request blocked</title></head>'
               . '<body style="font-family:system-ui,sans-serif;max-width:40rem;margin:4rem auto;padding:0 1.5rem;line-height:1.6">'
               . '<h1>Request blocked</h1>'
               . '<p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>'
               . '</body></html>';
            exit;
        }

        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error'   => $message,
            'code'    => 'csrf_token_invalid',
        ]);
        exit;
    }
}

if (!function_exists('gira_csrf_field')) {
    /**
     * Hidden input for a server-rendered form.
     */
    function gira_csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="'
            . htmlspecialchars(gira_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}

// Legacy names some of the PHP screens already call. They were referenced but
// never defined, which fataled those pages on load; these aliases keep their
// call sites working against the same session token.
if (!function_exists('generateCSRFToken')) {
    function generateCSRFToken(): string
    {
        return gira_csrf_token();
    }
}

if (!function_exists('validateCSRFToken')) {
    function validateCSRFToken(?string $token): bool
    {
        return gira_csrf_is_valid($token);
    }
}

if (!function_exists('gira_csrf_meta')) {
    /**
     * Meta tag read by assets/js/csrf.js on pages whose scripts call the API.
     */
    function gira_csrf_meta(): string
    {
        return '<meta name="csrf-token" content="'
            . htmlspecialchars(gira_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}
