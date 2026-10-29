<?php
/**
 * Legacy site-search endpoint (root rollback copy).
 *
 * The React search page uses api/public/search.php; the SPA's /api/search.php
 * resolves to backend/api/search.php under the documented deploy. This copy is
 * kept for a root-document-root deployment and had the same drifted services
 * query as the backend copy did — `services.title`/`price`, while the live
 * table has `name`/`base_price`. Fixed so it returns results instead of a 500.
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
