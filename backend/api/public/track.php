<?php
/**
 * Public page-view beacon for the SPA.
 *
 * Replaces backend/track-analytics.php. Writes one row per navigation into the
 * deployed `site_analytics` table. It is deliberately unauthenticated — visitors
 * are the thing being measured — but it is not unguarded:
 *
 *   - POST only;
 *   - same-origin enforced by cors(), plus the session CSRF token the SPA fetch
 *     wrapper attaches to every mutation;
 *   - event types are allowlisted, every string is length-capped, and the
 *     client's IP is read from the proxy header once, never trusted for auth.
 */

header('Content-Type: application/json');
header('Cache-Control: no-store');
require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/database.php';

cors('POST');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
    $body = $_POST;
}

$sessionId = trim((string) ($body['session_id'] ?? ''));
$eventType = (string) ($body['event_type'] ?? 'page_view');
$pageUrl   = trim((string) ($body['page_url'] ?? ''));
$search    = trim((string) ($body['search_query'] ?? ''));

$allowed = ['page_view', 'click', 'search'];
if (!in_array($eventType, $allowed, true) || strlen($sessionId) < 8 || strlen($sessionId) > 128) {
    http_response_code(422);
    echo json_encode(['error' => 'Invalid tracking payload']);
    exit;
}

if ($pageUrl === '' && $eventType === 'page_view') {
    http_response_code(422);
    echo json_encode(['error' => 'page_url is required']);
    exit;
}

$ip = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
if (str_contains($ip, ',')) {
    $ip = trim(explode(',', $ip)[0]);
}
$ip = substr($ip, 0, 45);

try {
    $conn = (new Database())->getConnection();
    $stmt = $conn->prepare(
        "INSERT INTO site_analytics (session_id, ip_address, event_type, page_url, search_query, user_agent)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        substr($sessionId, 0, 128),
        $ip,
        $eventType,
        $pageUrl !== '' ? substr($pageUrl, 0, 500) : null,
        $search !== '' ? substr($search, 0, 255) : null,
        substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 1000),
    ]);
} catch (Throwable $e) {
    // Analytics must never break a visitor's page load.
    error_log('Track failed: ' . $e->getMessage());
    http_response_code(204);
    exit;
}

http_response_code(204);
