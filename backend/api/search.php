<?php
/**
 * Legacy site-search endpoint.
 *
 * The React search page uses api/public/search.php (which returns full rows,
 * category names and counts); this file only remains because older clients
 * and the legacy PHP search page still hit it. Its services query used the
 * drifted `services.title` column (the live schema has `name` and
 * `base_price`) — fixed below so it stops fatalling in the log.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$conn = $database->getConnection();

$query = trim($_GET['q'] ?? '');
$results = ['courses' => [], 'services' => []];

if (strlen($query) >= 2) {
    $searchTerm = '%' . $query . '%';

    // Search courses
    try {
        $stmt = $conn->prepare("SELECT id, title, price FROM courses WHERE is_active = 1 AND (title LIKE ? OR description LIKE ?) ORDER BY title LIMIT 5");
        $stmt->execute([$searchTerm, $searchTerm]);
        $results['courses'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Search (courses) failed: ' . $e->getMessage());
    }

    // Search services — `name`/`base_price` are the live columns.
    try {
        $stmt = $conn->prepare("SELECT id, name AS title, base_price AS price FROM services WHERE is_active = 1 AND (name LIKE ? OR description LIKE ?) ORDER BY name LIMIT 5");
        $stmt->execute([$searchTerm, $searchTerm]);
        $results['services'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Search (services) failed: ' . $e->getMessage());
    }
}

echo json_encode($results);
