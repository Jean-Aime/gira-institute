<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../config/database.php';
$conn = (new Database())->getConnection();

$search = trim($_GET['search'] ?? '');

// ?list=1 — flat list of active services (for request-form service pickers)
if (($_GET['list'] ?? '') === '1') {
    $stmt = $conn->prepare(
        "SELECT s.id, s.name, s.subservice_name, s.base_price, sc.name AS category_name
         FROM services s
         LEFT JOIN service_categories sc ON sc.id = s.category_id
         WHERE s.is_active = 1
         ORDER BY sc.display_order, sc.name, s.subservice_name"
    );
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) { $r['id'] = (int)$r['id']; $r['base_price'] = (float)$r['base_price']; }
    echo json_encode(['services' => $rows]);
    exit;
}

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
