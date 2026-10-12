<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../config/database.php';
$conn = (new Database())->getConnection();

$search = trim($_GET['search'] ?? '');

$where  = ['sc.is_active = 1'];
$params = [];
if ($search) {
    $where[]  = '(sc.name LIKE ? OR sc.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$whereSQL = implode(' AND ', $where);

$stmt = $conn->prepare(
    "SELECT sc.id, sc.name, sc.description,
            COUNT(s.id) AS service_count
     FROM service_categories sc
     LEFT JOIN services s ON s.category_id = sc.id AND s.is_active = 1
     WHERE $whereSQL
     GROUP BY sc.id
     ORDER BY sc.display_order, sc.name"
);
$stmt->execute($params);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($categories as &$c) { $c['id'] = (int)$c['id']; $c['service_count'] = (int)$c['service_count']; }

echo json_encode(['categories' => $categories]);
