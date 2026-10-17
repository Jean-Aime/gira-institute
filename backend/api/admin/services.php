<?php
require_once '../../includes/session.php';
require_once '../../includes/manager_permissions.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
if (!in_array($_SESSION['role']??'', ['admin','manager'])) { http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }
// Managers must hold the module permission the legacy admin screens enforced.
if (($_SESSION['role'] ?? '') === 'manager' && !hasPermission('manage_services')) {
    http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit;
}

$db   = new Database();
$conn = $db->getConnection();

// Allowed values mirror the legacy admin/service-add.php selects.
const SERVICE_PRICING_UNITS  = ['project', 'hour', 'session', 'document', 'course', 'month', 'day'];
const SERVICE_DELIVERY_MODES = ['online', 'in-person', 'hybrid'];

function jsonFail(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(['error' => $message]);
    exit;
}

function serviceCategories(PDO $conn): array {
    $rows = $conn->query("SELECT id, name FROM service_categories WHERE is_active = 1 ORDER BY name")
                 ->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$row) { $row['id'] = (int)$row['id']; }
    return $rows;
}

function castService(array $row): array {
    foreach (['id', 'category_id', 'is_active', 'created_by', 'request_count'] as $intCol) {
        if (array_key_exists($intCol, $row)) { $row[$intCol] = (int)$row[$intCol]; }
    }
    foreach (['base_price', 'price_range_min', 'price_range_max'] as $priceCol) {
        if (array_key_exists($priceCol, $row)) {
            $row[$priceCol] = $row[$priceCol] === null ? null : (float)$row[$priceCol];
        }
    }
    $decoded = json_decode($row['features'] ?? '', true);
    $row['features'] = is_array($decoded) ? array_values(array_filter($decoded, 'is_scalar')) : [];
    return $row;
}

// Parse an optional numeric field: '' / null => null, invalid => false.
function optionalNumber($value) {
    if ($value === null) { return null; }
    $value = is_string($value) ? trim($value) : $value;
    if ($value === '') { return null; }
    if (!is_numeric($value)) { return false; }
    return (float)$value;
}

// Toggle active
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { jsonFail(400, 'Invalid service id'); }
    $conn->prepare("UPDATE services SET is_active = NOT is_active WHERE id=?")->execute([$id]);
    $state = $conn->prepare("SELECT is_active FROM services WHERE id=?");
    $state->execute([$id]);
    $isActive = $state->fetchColumn();
    if ($isActive === false) { jsonFail(404, 'Service not found'); }
    echo json_encode(['ok'=>true, 'is_active'=>(int)$isActive]);
    exit;
}

// POST — create (no id) or update (id)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) { jsonFail(400, 'Invalid JSON body'); }

    $id                   = (int)($body['id'] ?? 0);
    $name                 = trim((string)($body['name'] ?? ''));
    $description          = trim((string)($body['description'] ?? ''));
    $category_id          = (int)($body['category_id'] ?? 0);
    $subservice_name      = trim((string)($body['subservice_name'] ?? ''));
    $detailed_description = trim((string)($body['detailed_description'] ?? ''));
    $requirements         = trim((string)($body['requirements'] ?? ''));
    $pricing_notes        = trim((string)($body['pricing_notes'] ?? ''));
    $duration             = trim((string)($body['duration'] ?? ''));
    $pricing_unit         = (string)($body['pricing_unit'] ?? '');
    $delivery_method      = (string)($body['delivery_method'] ?? '');

    $base_price = optionalNumber($body['base_price'] ?? null);
    $range_min  = optionalNumber($body['price_range_min'] ?? null);
    $range_max  = optionalNumber($body['price_range_max'] ?? null);

    if ($name === '') { jsonFail(400, 'Service name is required'); }
    if (mb_strlen($name) > 255) { jsonFail(400, 'Service name is too long'); }
    if ($description === '') { jsonFail(400, 'Short description is required'); }
    if ($base_price === null || $base_price === false || $base_price < 0) {
        jsonFail(400, 'Base price must be a number of 0 or more');
    }
    if ($range_min === false || $range_max === false) { jsonFail(400, 'Price range must be numeric'); }
    if ($range_min !== null && $range_max !== null && $range_min > $range_max) {
        jsonFail(400, 'Price range minimum cannot exceed the maximum');
    }
    if ($pricing_unit !== '' && !in_array($pricing_unit, SERVICE_PRICING_UNITS, true)) {
        jsonFail(400, 'Unknown pricing unit');
    }
    if ($delivery_method !== '' && !in_array($delivery_method, SERVICE_DELIVERY_MODES, true)) {
        jsonFail(400, 'Unknown delivery method');
    }

    // Both columns are ENUMs: '' is not a member, so an unset value must be NULL
    // (strict SQL mode rejects '' as a truncated value).
    if ($pricing_unit === '')    { $pricing_unit = null; }
    if ($delivery_method === '') { $delivery_method = null; }

    $category = $conn->prepare("SELECT id FROM service_categories WHERE id = ? AND is_active = 1");
    $category->execute([$category_id]);
    if (!$category->fetch()) { jsonFail(400, 'Select a valid service category'); }

    $features = $body['features'] ?? [];
    if (is_string($features)) { $features = preg_split('/\r\n|\r|\n/', $features); }
    if (!is_array($features)) { $features = []; }
    $features = array_values(array_filter(array_map(function ($feature) {
        return trim((string)$feature);
    }, $features), function ($feature) {
        return $feature !== '';
    }));
    $features_json = json_encode($features, JSON_UNESCAPED_UNICODE);

    // Empty optional text stays '' (legacy behaviour) so existing consumers keep working.
    $columns = [
        'category_id'          => $category_id,
        'name'                 => $name,
        'subservice_name'      => $subservice_name,
        'description'          => $description,
        'detailed_description' => $detailed_description,
        'base_price'           => $base_price,
        'price_range_min'      => $range_min,
        'price_range_max'      => $range_max,
        'pricing_unit'         => $pricing_unit,
        'pricing_notes'        => $pricing_notes,
        'duration'             => $duration,
        'delivery_method'      => $delivery_method,
        'requirements'         => $requirements,
        'features'             => $features_json,
    ];

    try {
        if ($id) {
            $exists = $conn->prepare("SELECT id FROM services WHERE id = ?");
            $exists->execute([$id]);
            if (!$exists->fetch()) { jsonFail(404, 'Service not found'); }

            $sets = implode(', ', array_map(function ($column) { return "$column = ?"; }, array_keys($columns)));
            $stmt = $conn->prepare("UPDATE services SET $sets WHERE id = ?");
            $stmt->execute([...array_values($columns), $id]);
            echo json_encode(['ok' => true, 'id' => $id, 'created' => false]);
        } else {
            $columns['created_by'] = $_SESSION['user_id'];
            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            $stmt = $conn->prepare(
                "INSERT INTO services (" . implode(', ', array_keys($columns)) . ", is_active)
                 VALUES ($placeholders, 1)"
            );
            $stmt->execute(array_values($columns));
            echo json_encode(['ok' => true, 'id' => (int)$conn->lastInsertId(), 'created' => true]);
        }
    } catch (PDOException $e) {
        error_log('Admin services save failed: ' . $e->getMessage());
        jsonFail(500, 'Could not save the service');
    }
    exit;
}

// GET — one service (full record, for the editor)
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $stmt = $conn->prepare(
        "SELECT s.*, sc.name AS category_name,
                (SELECT COUNT(*) FROM service_requests sr WHERE sr.service_id = s.id) AS request_count
         FROM services s
         LEFT JOIN service_categories sc ON s.category_id = sc.id
         WHERE s.id = ?"
    );
    $stmt->execute([$id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$service) { jsonFail(404, 'Service not found'); }
    echo json_encode(['service' => castService($service), 'categories' => serviceCategories($conn)]);
    exit;
}

// GET — list
$search = trim($_GET['search'] ?? '');
$where  = $search ? "WHERE (s.name LIKE ? OR s.description LIKE ? OR sc.name LIKE ?)" : '';
$params = $search ? ["%$search%","%$search%","%$search%"] : [];

$stmt = $conn->prepare(
    "SELECT s.id, s.category_id, s.name, s.subservice_name, s.description,
            s.base_price, s.price_range_min, s.price_range_max,
            s.pricing_unit, s.duration, s.delivery_method, s.features, s.is_active,
            s.created_at, sc.name AS category_name,
            (SELECT COUNT(*) FROM service_requests sr WHERE sr.service_id = s.id) AS request_count
     FROM services s
     LEFT JOIN service_categories sc ON s.category_id = sc.id
     $where
     ORDER BY s.created_at DESC"
);
$stmt->execute($params);
$services = array_map('castService', $stmt->fetchAll(PDO::FETCH_ASSOC));

echo json_encode([
    'services'   => $services,
    'categories' => serviceCategories($conn),
    'total'      => count($services),
]);
