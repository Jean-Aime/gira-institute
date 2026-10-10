<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../config/database.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$category  = isset($_GET['category'])  ? (int)$_GET['category']    : 0;
$search    = isset($_GET['search'])    ? trim($_GET['search'])      : '';
$level     = isset($_GET['level'])     ? trim($_GET['level'])       : '';
$delivery  = isset($_GET['delivery'])  ? trim($_GET['delivery'])    : '';
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$page      = isset($_GET['page'])      ? max(1, (int)$_GET['page']) : 1;
$limit     = 12;
$offset    = ($page - 1) * $limit;

// Build courses query
$where  = ['c.is_active = 1'];
$params = [];

if ($category > 0) {
    $where[]  = 'c.category_id = ?';
    $params[] = $category;
}
if ($search !== '') {
    $where[]  = '(c.title LIKE ? OR c.description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($level !== '') {
    $where[]  = 'c.course_level = ?';
    $params[] = $level;
}
if ($delivery !== '') {
    $where[]  = 'c.delivery_mode = ?';
    $params[] = $delivery;
}
if ($min_price > 0) {
    $where[]  = 'c.price >= ?';
    $params[] = $min_price;
}
if ($max_price > 0) {
    $where[]  = 'c.price <= ?';
    $params[] = $max_price;
}

$whereSQL = implode(' AND ', $where);

// Total count
$countStmt = $conn->prepare("SELECT COUNT(*) FROM courses c WHERE $whereSQL");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

// Courses
$coursesStmt = $conn->prepare(
    "SELECT c.id, c.title, c.description, c.price, c.image_url,
            c.duration, c.course_level, c.delivery_mode,
            sc.name AS category_name,
            (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS student_count
     FROM courses c
     LEFT JOIN service_categories sc ON c.category_id = sc.id
     WHERE $whereSQL
     ORDER BY c.created_at DESC
     LIMIT $limit OFFSET $offset"
);
$coursesStmt->execute($params);
$courses = $coursesStmt->fetchAll(PDO::FETCH_ASSOC);

// Cast types
foreach ($courses as &$course) {
    $course['id']            = (int)$course['id'];
    $course['price']         = (float)$course['price'];
    $course['student_count'] = (int)$course['student_count'];
}
unset($course);

// Categories
$catStmt = $conn->prepare("SELECT id, name FROM service_categories WHERE is_active = 1 ORDER BY name");
$catStmt->execute();
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($categories as &$cat) {
    $cat['id'] = (int)$cat['id'];
}
unset($cat);

// Levels & delivery modes (distinct from active courses)
$levels = $conn->query("SELECT DISTINCT course_level FROM courses WHERE is_active=1 AND course_level IS NOT NULL AND course_level != '' ORDER BY course_level")->fetchAll(PDO::FETCH_COLUMN);
$deliveries = $conn->query("SELECT DISTINCT delivery_mode FROM courses WHERE is_active=1 AND delivery_mode IS NOT NULL AND delivery_mode != '' ORDER BY delivery_mode")->fetchAll(PDO::FETCH_COLUMN);

echo json_encode([
    'courses'    => $courses,
    'categories' => $categories,
    'levels'     => $levels,
    'deliveries' => $deliveries,
    'total'      => $total,
    'page'       => $page,
    'pages'      => (int)ceil($total / $limit),
]);
?>
