<?php
session_start();
require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$searchQuery = $_GET['q'] ?? '';
$courses = [];
$services = [];

if (!empty($searchQuery)) {
    // Search courses
    $query = "SELECT c.*, sc.name as category_name 
              FROM courses c 
              LEFT JOIN service_categories sc ON c.category_id = sc.id 
              WHERE c.is_active = 1 AND (c.title LIKE ? OR c.description LIKE ?)
              ORDER BY c.title";
    $stmt = $conn->prepare($query);
    $searchTerm = '%' . $searchQuery . '%';
    $stmt->execute([$searchTerm, $searchTerm]);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Search services
    $query = "SELECT s.*, sc.name as category_name 
              FROM services s 
              LEFT JOIN service_categories sc ON s.category_id = sc.id 
              WHERE s.is_active = 1 AND (s.name LIKE ? OR s.description LIKE ?)
              ORDER BY s.name";
    $stmt = $conn->prepare($query);
    $stmt->execute([$searchTerm, $searchTerm]);
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['role'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - GIRA Learning</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <script>
        // Pre-fill search input with query
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                searchInput.value = '<?php echo htmlspecialchars($searchQuery); ?>';
            }
        });
    </script>

    <main style="padding: 2rem 0; min-height: 70vh;">
        <div class="container">
            <h1 style="margin-bottom: 2rem;">Search Results for "<?php echo htmlspecialchars($searchQuery); ?>"</h1>
            
            <?php if (empty($searchQuery)): ?>
                <div class="alert alert-info">
                    Please enter a search term to find courses and services.
                </div>
            <?php elseif (empty($courses) && empty($services)): ?>
                <div class="alert alert-info">
                    No results found for "<?php echo htmlspecialchars($searchQuery); ?>". Try different keywords.
                </div>
            <?php else: ?>
                
                <?php if (!empty($courses)): ?>
                <section style="margin-bottom: 3rem;">
                    <h2 style="margin-bottom: 1.5rem; color: var(--text-primary);">Courses (<?php echo count($courses); ?>)</h2>
                    <div class="course-grid">
                        <?php foreach ($courses as $course): ?>
                        <div class="course-card" onclick="location.href='course-detail.php?id=<?php echo $course['id']; ?>'">
                            <?php if ($course['image_url']): ?>
                            <img src="<?php echo htmlspecialchars($course['image_url']); ?>" alt="<?php echo htmlspecialchars($course['title']); ?>" class="course-image">
                            <?php else: ?>
                            <div class="course-image" style="background: var(--gradient-primary); display: flex; align-items: center; justify-content: center; color: white; font-weight: 600;">
                                <?php echo htmlspecialchars(substr($course['title'], 0, 20)); ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="course-content">
                                <h3 class="course-title"><?php echo htmlspecialchars($course['title']); ?></h3>
                                <p class="course-instructor">GIRA Learning</p>
                                
                                <div class="course-rating">
                                    <span class="stars">★★★★★</span>
                                    <span style="font-size: 0.875rem; color: #1c1d1f; margin-left: 0.25rem;">4.8</span>
                                </div>
                                
                                <div class="course-price">RWF <?php echo number_format($course['price']); ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>
                
                <?php if (!empty($services)): ?>
                <section>
                    <h2 style="margin-bottom: 1.5rem; color: var(--text-primary);">Services (<?php echo count($services); ?>)</h2>
                    <div class="course-grid">
                        <?php foreach ($services as $service): ?>
                        <div class="course-card" onclick="location.href='service-detail.php?id=<?php echo $service['id']; ?>'">
                            <?php if (isset($service['image_url']) && $service['image_url']): ?>
                            <img src="<?php echo htmlspecialchars($service['image_url']); ?>" alt="<?php echo htmlspecialchars($service['name']); ?>" class="course-image">
                            <?php else: ?>
                            <div class="course-image" style="background: var(--gradient-secondary); display: flex; align-items: center; justify-content: center; color: white; font-weight: 600;">
                                <?php echo htmlspecialchars(substr($service['name'], 0, 20)); ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="course-content">
                                <h3 class="course-title"><?php echo htmlspecialchars($service['name']); ?></h3>
                                <p class="course-instructor">Professional Service</p>
                                
                                <div style="margin: 1rem 0;">
                                    <span class="status-badge status-active">Service</span>
                                </div>
                                
                                <div class="course-price">RWF <?php echo number_format($service['base_price']); ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>
                
            <?php endif; ?>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script src="assets/js/main.js"></script>
</body>
</html>