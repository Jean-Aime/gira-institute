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

if (!function_exists('cors')) {
    function cors(
        string $methods = 'GET, POST, OPTIONS',
        string $headers = 'Content-Type, X-Requested-With, Accept'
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
    }
}
