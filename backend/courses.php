<?php
session_start();
require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$category = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$query = "SELECT c.*, sc.name as category_name, 
          (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) as student_count
          FROM courses c 
          LEFT JOIN service_categories sc ON c.category_id = sc.id 
          WHERE c.is_active = 1";

$params = [];
if ($category) {
    $query .= " AND c.category_id = ?";
    $params[] = $category;
}
if ($search) {
    $query .= " AND (c.title LIKE ? OR c.description LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$query .= " ORDER BY c.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories
$stmt = $conn->prepare("SELECT * FROM service_categories WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses - GIRA Learning</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="courses-hero">
        <div class="container">
            <h1 class="courses-hero-title">GIRA Learning Courses</h1>
            <p class="courses-hero-subtitle">Discover world-class courses designed by experts to advance your career and expand your knowledge</p>
        </div>
    </section>

    <main class="courses-main">
        <div class="container">
            <!-- Search and Filter Section -->
            <div class="search-filter-section">
                <div class="search-controls">
                    <div class="search-form">
                        <form method="GET" class="search-form-inner">
                            <input type="text" name="search" placeholder="Search courses..." value="<?php echo htmlspecialchars($search); ?>" class="search-input">
                            <button type="submit" class="search-btn">Search</button>
                        </form>
                    </div>
                    <div class="courses-count">
                        <?php echo count($courses); ?> courses found
                    </div>
                </div>
                
                <!-- Categories Filter -->
                <div class="category-filter-tabs">
                    <a href="courses.php" class="category-filter-tab <?php echo !$category ? 'active' : ''; ?>">All</a>
                    <?php foreach ($categories as $cat): ?>
                    <a href="courses.php?category=<?php echo $cat['id']; ?>" class="category-filter-tab <?php echo $category == $cat['id'] ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <?php if (empty($courses)): ?>
                <div class="no-courses">
                    <div class="no-courses-icon">📚</div>
                    <h3 class="no-courses-title">No courses found</h3>
                    <p class="no-courses-text">Try adjusting your search or filter criteria</p>
                    <a href="courses.php" class="no-courses-btn">View All Courses</a>
                </div>
            <?php else: ?>
                <div class="courses-listing-grid">
                    <?php foreach ($courses as $course): ?>
                    <div class="course-listing-card" onclick="location.href='course-detail.php?id=<?php echo $course['id']; ?>'">
                        
                        <?php if ($course['image_url']): ?>
                        <img src="<?php echo htmlspecialchars($course['image_url']); ?>" alt="<?php echo htmlspecialchars($course['title']); ?>" class="course-listing-image">
                        <?php else: ?>
                        <div class="course-listing-placeholder">
                            <?php echo htmlspecialchars($course['title']); ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="course-listing-content">
                            <?php if ($course['category_name']): ?>
                            <div class="course-listing-category">
                                <span class="course-listing-category-badge">
                                    <?php echo htmlspecialchars($course['category_name']); ?>
                                </span>
                            </div>
                            <?php endif; ?>
                            
                            <h3 class="course-listing-title">
                                <?php echo htmlspecialchars($course['title']); ?>
                            </h3>
                            <p class="course-listing-instructor">by GIRA Learning</p>
                            
                            <div class="course-listing-rating">
                                <span class="course-listing-stars">★★★★★</span>
                                <span class="course-listing-rating-number">4.8</span>
                                <span class="course-listing-students">(<?php echo $course['student_count']; ?> students)</span>
                            </div>
                            
                            <div class="course-listing-footer">
                                <div class="course-listing-price">
                                    RWF <?php echo number_format($course['price']); ?>
                                </div>
                                <button class="course-listing-enroll-btn">
                                    Enroll Now
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
    
    <script src="assets/js/main.js"></script>
</body>
</html>