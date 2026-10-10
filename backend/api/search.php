<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$conn = $database->getConnection();

$query = $_GET['q'] ?? '';
$results = ['courses' => [], 'services' => []];

if (strlen($query) >= 2) {
    $searchTerm = '%' . $query . '%';
    
    // Search courses
    $stmt = $conn->prepare("SELECT id, title, price FROM courses WHERE is_active = 1 AND (title LIKE ? OR description LIKE ?) ORDER BY title LIMIT 5");
    $stmt->execute([$searchTerm, $searchTerm]);
    $results['courses'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Search services
    $stmt = $conn->prepare("SELECT id, title, price FROM services WHERE is_active = 1 AND (title LIKE ? OR description LIKE ?) ORDER BY title LIMIT 5");
    $stmt->execute([$searchTerm, $searchTerm]);
    $results['services'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

echo json_encode($results);
?>