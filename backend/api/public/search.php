<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../config/database.php';
$conn = (new Database())->getConnection();

$q = trim($_GET['q'] ?? '');
if (!$q) { echo json_encode(['courses' => [], 'services' => [], 'query' => '']); exit; }

$term = "%$q%";

$stmt = $conn->prepare(
    "SELECT c.id, c.title, c.description, c.price, c.image_url, c.course_level,
            sc.name AS category_name,
            (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS student_count
     FROM courses c
     LEFT JOIN service_categories sc ON sc.id = c.category_id
     WHERE c.is_active=1 AND (c.title LIKE ? OR c.description LIKE ?)
     ORDER BY c.title LIMIT 20"
);
$stmt->execute([$term, $term]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($courses as &$c) { $c['id'] = (int)$c['id']; $c['price'] = (float)$c['price']; $c['student_count'] = (int)$c['student_count']; }

$services = [];
try {
    $stmt = $conn->prepare(
        "SELECT s.id, s.name, s.description, s.base_price, sc.name AS category_name
         FROM services s
         LEFT JOIN service_categories sc ON sc.id = s.category_id
         WHERE s.is_active=1 AND (s.name LIKE ? OR s.description LIKE ?)
         ORDER BY s.name LIMIT 20"
    );
    $stmt->execute([$term, $term]);
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($services as &$s) { $s['id'] = (int)$s['id']; $s['base_price'] = (float)($s['base_price'] ?? 0); }
} catch (PDOException $e) {}

echo json_encode(['courses' => $courses, 'services' => $services, 'query' => $q]);
