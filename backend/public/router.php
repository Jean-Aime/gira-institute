<?php

/**
 * Router for PHP's built-in development server.
 *
 *   php -S 127.0.0.1:8081 -t backend/public backend/public/router.php
 *
 * Existing files are served as-is (the Vite build is served by Vite/nginx in
 * front of this API); every API and media request enters the front controller.
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$candidate = __DIR__ . str_replace('..', '', $path);

if ($path !== '/' && is_file($candidate)) {
    return false;
}

require __DIR__ . '/index.php';
