<?php
/**
 * Central CORS policy for the JSON API.
 *
 * Set GIRA_ALLOWED_ORIGINS to a comma-separated list of the origins that may
 * call the API (e.g. "https://gira.example.com"). When the variable is unset
 * the loopback origins used by the Vite dev server are allowed, so local
 * development works with no configuration.
 *
 * Requests with no Origin header — the SPA calling the API on the same host, or
 * through the Vite proxy — are same-origin and need no CORS headers at all, so
 * nothing is sent for them.
 *
 * Usage, immediately after the Content-Type header:
 *
 *     require_once __DIR__ . '/../../config/cors.php';
 *     cors('GET, POST, OPTIONS');
 *
 * cors() answers OPTIONS itself with 204 and exits, so handlers never see a
 * preflight request.
 */

if (!function_exists('gira_allowed_origins')) {
    /**
     * @return string[] Lower-cased, trailing-slash-free origins.
     */
    function gira_allowed_origins(): array
    {
        static $origins = null;
        if ($origins !== null) {
            return $origins;
        }

        $configured = getenv('GIRA_ALLOWED_ORIGINS');
        $list = ($configured === false || trim($configured) === '')
            ? ['http://localhost:5177', 'http://127.0.0.1:5177']
            : explode(',', $configured);

        $origins = [];
        foreach ($list as $origin) {
            $origin = strtolower(rtrim(trim($origin), '/'));
            if ($origin !== '') {
                $origins[] = $origin;
            }
        }

        return $origins;
    }
}

if (!function_exists('gira_origin_is_trusted')) {
    /**
     * @return bool true when the Origin header (if any) is allowed to mutate data here.
     */
    function gira_origin_is_trusted(): bool
    {
        $origin = trim($_SERVER['HTTP_ORIGIN'] ?? '');
        if ($origin === '') {
            return true;
        }

        $normalized = strtolower(rtrim($origin, '/'));
        if (in_array($normalized, gira_allowed_origins(), true)) {
            return true;
        }

        // Compare "host:port" of the Origin against this request's own host.
        $origin_host = parse_url($normalized, PHP_URL_HOST);
        $origin_port = parse_url($normalized, PHP_URL_PORT);
        $scheme      = strtolower((string)(parse_url($normalized, PHP_URL_SCHEME) ?? ''));
        if (!is_string($origin_host) || $origin_host === '') {
            return false;
        }
        $origin_port = (int)($origin_port ?? ($scheme === 'https' ? 443 : 80));

        // Scheme as the application saw it: honour a TLS-terminating proxy first.
        $forwarded = strtolower(trim((string)explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0]));
        $app_scheme = ($forwarded === 'https' || $forwarded === 'http')
            ? $forwarded
            : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');

        // HTTP_HOST is what the client addressed; it carries a port only when it
        // is not the scheme default.
        $host_header = strtolower(trim($_SERVER['HTTP_HOST'] ?? ''));
        if ($host_header === '' || !preg_match('/^(\[[^\]]+\]|[^:]+)(?::([0-9]+))?$/', $host_header, $m)) {
            return false;
        }
        $req_host = $m[1];
        $req_port = isset($m[2]) && $m[2] !== '' ? (int)$m[2] : null;
        if ($req_port === null) {
            $forwarded_port = trim((string)explode(',', $_SERVER['HTTP_X_FORWARDED_PORT'] ?? '')[0]);
            $req_port = ($forwarded_port !== '' && ctype_digit($forwarded_port))
                ? (int)$forwarded_port
                : ($app_scheme === 'https' ? 443 : 80);
        }

        return $origin_host === $req_host && $origin_port === $req_port;
    }
}

if (!function_exists('reject_untrusted_origin')) {
    /**
     * End the request with 403 when the Origin is not trusted.
     *
     * cors() already answers JSON for state-changing API calls, but legacy HTML
     * pages (checkout.php, service-payment.php) do not go through cors(), so
     * they include includes/origin-guard.php and call this directly. They pass
     * 'text/html' so a blocked browser POST gets a readable page, not raw JSON.
     */
    function reject_untrusted_origin(string $contentType = 'application/json'): void
    {
        if (gira_origin_is_trusted()) {
            return;
        }

        http_response_code(403);

        if (stripos($contentType, 'text/html') !== false) {
            header('Content-Type: text/html; charset=utf-8');
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
               . '<title>Request blocked</title></head>'
               . '<body style="font-family:system-ui,sans-serif;max-width:40rem;margin:4rem auto;padding:0 1.5rem;line-height:1.6">'
               . '<h1>Request blocked</h1>'
               . '<p>This request came from another site. Go back, reload the page and try again.</p>'
               . '</body></html>';
            exit;
        }

        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Cross-origin request blocked.']);
        exit;
    }
}

if (!function_exists('cors')) {
    function cors(
        string $methods = 'GET, POST, OPTIONS',
        string $headers = 'Content-Type, X-Requested-With, Accept, X-CSRF-Token'
    ): void {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

        // A preflight is itself an OPTIONS request, so always advertise it.
        if (stripos($methods, 'OPTIONS') === false) {
            $methods = trim($methods) . ', OPTIONS';
        }

        // The response depends on Origin, so it must not be cached across origins.
        header('Vary: Origin');
        header('Access-Control-Allow-Methods: ' . $methods);
        header('Access-Control-Allow-Headers: ' . $headers);
        header('Access-Control-Max-Age: 600');

        if ($origin !== '') {
            $normalized = strtolower(rtrim($origin, '/'));
            if (in_array($normalized, gira_allowed_origins(), true)) {
                header('Access-Control-Allow-Origin: ' . $origin);
                header('Access-Control-Allow-Credentials: true');
            }
        }

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
            http_response_code(204);
            exit;
        }

        // Same-origin guard for every state-changing API request: a foreign
        // Origin on POST/PUT/PATCH/DELETE is refused before the handler runs.
        // Same-origin requests (no Origin, or Origin = this host) and the
        // allowlisted dev origins pass. This is the site-wide CSRF defence on
        // top of SameSite=Lax cookies.
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        if (!gira_origin_is_trusted()) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Cross-origin request blocked.']);
            exit;
        }

        // Second layer: the request must carry this session's token. A foreign
        // page cannot read it, so even a forged same-origin-looking POST fails.
        require_once __DIR__ . '/../includes/session.php';
        gira_csrf_require();
    }
}
