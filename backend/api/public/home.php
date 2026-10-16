<?php
try {
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../../config/database.php';
$database = new Database();
$conn = $database->getConnection();

// Featured courses (latest 8 active)
$stmt = $conn->prepare(
    "SELECT c.id, c.title, c.description, c.price, c.image_url, c.duration, c.course_level,
            sc.name AS category_name,
            (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS student_count
     FROM courses c
     LEFT JOIN service_categories sc ON sc.id = c.category_id
     WHERE c.is_active = 1
     ORDER BY c.created_at DESC LIMIT 8"
);
$stmt->execute();
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($courses as &$c) { $c['id'] = (int)$c['id']; $c['price'] = (float)$c['price']; $c['student_count'] = (int)$c['student_count']; }

// Categories with course count
$stmt = $conn->prepare(
    "SELECT sc.id, sc.name, sc.description,
            COUNT(c.id) AS course_count
     FROM service_categories sc
     LEFT JOIN courses c ON c.category_id = sc.id AND c.is_active = 1
     WHERE sc.is_active = 1
     GROUP BY sc.id
     ORDER BY sc.display_order, sc.name
     LIMIT 8"
);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($categories as &$cat) { $cat['id'] = (int)$cat['id']; $cat['course_count'] = (int)$cat['course_count']; }

// Service categories
$stmt = $conn->prepare(
    "SELECT sc.id, sc.name, sc.description,
            COUNT(s.id) AS service_count
     FROM service_categories sc
     LEFT JOIN services s ON s.category_id = sc.id AND s.is_active = 1
     WHERE sc.is_active = 1
     GROUP BY sc.id
     ORDER BY sc.display_order, sc.name
     LIMIT 6"
);
$stmt->execute();
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($services as &$s) { $s['id'] = (int)$s['id']; $s['service_count'] = (int)$s['service_count']; }

// Stats
$totalStudents = (int)$conn->query("SELECT COUNT(DISTINCT user_id) FROM enrollments")->fetchColumn();
$totalCourses  = (int)$conn->query("SELECT COUNT(*) FROM courses WHERE is_active=1")->fetchColumn();
$totalCerts    = (int)$conn->query("SELECT COUNT(*) FROM enrollments WHERE certificate_issued=1")->fetchColumn();

// Banners
$banners = [];
try {
    $stmt = $conn->prepare("SELECT id, title, subtitle, image_path, link_url FROM advertisement_banners WHERE is_active=1 ORDER BY display_order, created_at DESC");
    $stmt->execute();
    $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Hero videos (top 3 by created_at)
$heroVids = [];
try {
    $stmt = $conn->prepare("SELECT id, title, description, youtube_url FROM hero_videos WHERE is_active=1 ORDER BY created_at DESC LIMIT 3");
    $stmt->execute();
    $heroVids = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Learning-outcome stats (fixed figures, matching the frontend transform section)
$outcomeStats = [
    ['pct' => '87%', 'label' => 'of learners report career benefits'],
    ['pct' => '85%', 'label' => 'report increased confidence'],
    ['pct' => '73%', 'label' => 'report a positive impact on their career'],
];

echo json_encode([
    'courses'       => $courses,
    'categories'    => $categories,
    'services'      => $services,
    'banners'       => $banners,
    'stats'         => [
        'students'       => $totalStudents,
        'courses'        => $totalCourses,
        'certificates'   => $totalCerts,
    ],
    'hero_videos'   => array_values($heroVids),
    'outcome_stats' => $outcomeStats,
]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['courses'=>[],'categories'=>[],'services'=>[],'banners'=>[],'stats'=>['students'=>0,'courses'=>0,'certificates'=>0],'hero_videos'=>[],'outcome_stats'=>[]]);
}