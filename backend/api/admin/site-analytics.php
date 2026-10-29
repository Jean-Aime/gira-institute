<?php
/**
 * Website visitor analytics for the admin dashboard.
 *
 * Replaces backend/admin/site-analytics.php (a standalone Chart.js page). Reads
 * the deployed `site_analytics` table:
 *   id, session_id, ip_address, event_type, page_url, search_query, user_agent, created_at
 *
 * Window: the last 30 days, plus today's hourly split. Every aggregate is
 * computed in SQL so the browser only receives numbers.
 */

require_once '../../includes/session.php';
apiRequireRole(['admin']);
require_once '../../config/database.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

$conn = (new Database())->getConnection();

try {
    $stats = $conn->query(
        "SELECT
            COUNT(*)                                                   AS total_events,
            COUNT(DISTINCT session_id)                                 AS unique_visitors,
            COUNT(DISTINCT ip_address)                                 AS unique_ips,
            COUNT(CASE WHEN event_type = 'page_view' THEN 1 END)       AS page_views,
            COUNT(CASE WHEN event_type = 'click'     THEN 1 END)       AS clicks,
            COUNT(CASE WHEN event_type = 'search'    THEN 1 END)       AS searches
         FROM site_analytics
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
    )->fetch(PDO::FETCH_ASSOC);

    $today = $conn->query(
        "SELECT
            COUNT(DISTINCT session_id)                            AS visitors,
            COUNT(CASE WHEN event_type = 'page_view' THEN 1 END)  AS views
         FROM site_analytics
         WHERE DATE(created_at) = CURDATE()"
    )->fetch(PDO::FETCH_ASSOC);

    $daily = $conn->query(
        "SELECT DATE(created_at) AS date,
                COUNT(DISTINCT session_id)                            AS visitors,
                COUNT(CASE WHEN event_type = 'page_view' THEN 1 END)  AS page_views
         FROM site_analytics
         WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
         GROUP BY DATE(created_at)
         ORDER BY date ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $topPages = $conn->query(
        "SELECT page_url,
                COUNT(*)                    AS views,
                COUNT(DISTINCT session_id)  AS unique_visitors
         FROM site_analytics
         WHERE event_type = 'page_view'
           AND page_url IS NOT NULL
           AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
         GROUP BY page_url
         ORDER BY views DESC
         LIMIT 15"
    )->fetchAll(PDO::FETCH_ASSOC);

    $hourly = $conn->query(
        "SELECT HOUR(created_at) AS hour, COUNT(DISTINCT session_id) AS visitors
         FROM site_analytics
         WHERE DATE(created_at) = CURDATE()
         GROUP BY HOUR(created_at)
         ORDER BY hour ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $recent = $conn->query(
        "SELECT page_url, ip_address, created_at
         FROM site_analytics
         WHERE event_type = 'page_view'
         ORDER BY created_at DESC, id DESC
         LIMIT 25"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Site analytics failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not read analytics']);
    exit;
}

$visitors = (int) ($stats['unique_visitors'] ?? 0);
$views    = (int) ($stats['page_views'] ?? 0);

// Fill the 24-hour axis so the chart has a bar for every hour, including zeros.
$byHour = [];
foreach ($hourly as $row) {
    $byHour[(int) $row['hour']] = (int) $row['visitors'];
}
$hourlyFull = [];
for ($h = 0; $h < 24; $h++) {
    $hourlyFull[] = ['hour' => $h, 'visitors' => $byHour[$h] ?? 0];
}

echo json_encode([
    'stats' => [
        'total_events'    => (int) ($stats['total_events'] ?? 0),
        'unique_visitors' => $visitors,
        'unique_ips'      => (int) ($stats['unique_ips'] ?? 0),
        'page_views'      => $views,
        'clicks'          => (int) ($stats['clicks'] ?? 0),
        'searches'        => (int) ($stats['searches'] ?? 0),
        'avg_pages'       => $visitors > 0 ? round($views / $visitors, 2) : 0,
    ],
    'today'  => [
        'visitors' => (int) ($today['visitors'] ?? 0),
        'views'    => (int) ($today['views'] ?? 0),
    ],
    'daily'      => $daily,
    'top_pages'  => $topPages,
    'hourly'     => $hourlyFull,
    'recent'     => $recent,
]);
