<?php
/**
 * Issues the current session's CSRF token.
 *
 * The SPA calls this once (and again after login/logout) and sends the value
 * back as X-CSRF-Token on every mutating request. A cross-origin page cannot
 * read this JSON — the CORS policy only exposes the response to allowlisted
 * origins — so the token stays with this session.
 *
 * Never cached: the token changes when the session's privileges change.
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../../config/cors.php';
cors('GET, OPTIONS');

require_once __DIR__ . '/../../includes/session.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

echo json_encode([
    'success' => true,
    'token'   => gira_csrf_token(),
]);
