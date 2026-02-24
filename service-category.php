<?php
session_start();
require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$category_id = $_GET['id'] ?? 0;

// Get category details
$query = "SELECT * FROM service_categories WHERE id = ? AND is_active = 1";
$stmt = $conn->prepare($query);
$stmt->execute([$category_id]);
$category = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    header('Location: services.php');
    exit();
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$price_range = $_GET['price_range'] ?? '';

// Build services query with filters
$query = "SELECT * FROM services WHERE category_id = ? AND is_active = 1";
$params = [$category_id];

if ($search) {
    $query .= " AND (name LIKE ? OR description LIKE ? OR subservice_name LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if ($price_range) {
    if ($price_range === '0-500000') {
        $query .= " AND base_price BETWEEN 0 AND 500000";
    } elseif ($price_range === '500000-1000000') {
        $query .= " AND base_price BETWEEN 500000 AND 1000000";
    } elseif ($price_range === '1000000-') {
        $query .= " AND base_price > 1000000";
    }
}

$query .= " ORDER BY name";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($category['name']); ?> - GIRA Services</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <section class="courses-hero">
        <div class="container">
            <h1 class="courses-hero-title"><?php echo htmlspecialchars($category['name']); ?></h1>
            <p class="courses-hero-subtitle">Professional services tailored to your specific needs</p>
        </div>
    </section>

    <main class="courses-main">
        <div class="container">
            <!-- Filter Section -->
            <div class="search-filter-section">
                <div class="search-controls">
                    <div class="search-form">
                        <form method="GET" class="search-form-inner">
                            <input type="hidden" name="id" value="<?php echo $category_id; ?>">
                            <input type="text" name="search" placeholder="Search services in this category..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" class="search-input">
                            <select name="price_range" class="search-input" style="max-width: 200px;">
                                <option value="">All Prices</option>
                                <option value="0-500000" <?php echo ($_GET['price_range'] ?? '') === '0-500000' ? 'selected' : ''; ?>>Under 500K</option>
                                <option value="500000-1000000" <?php echo ($_GET['price_range'] ?? '') === '500000-1000000' ? 'selected' : ''; ?>>500K - 1M</option>
                                <option value="1000000-" <?php echo ($_GET['price_range'] ?? '') === '1000000-' ? 'selected' : ''; ?>>Above 1M</option>
                            </select>
                            <button type="submit" class="search-btn">Filter</button>
                        </form>
                    </div>
                    <div class="courses-count">
                        <?php echo count($services); ?> services found
                    </div>
                </div>
            </div>
            
            <div class="courses-listing-grid">
                <?php foreach ($services as $service): ?>
                <div class="course-listing-card" onclick="location.href='service-detail.php?id=<?php echo $service['id']; ?>'">
                    <div class="course-listing-placeholder">
                        <?php 
                        // Display subservice name if available, otherwise fall back to service name
                        echo htmlspecialchars($service['subservice_name'] ?? $service['name']); 
                        ?>
                    </div>
                    
                    <div class="course-listing-content">
                        <!-- Display subservice name as the main title -->
                        <h3 class="course-listing-title">
                            <?php echo htmlspecialchars($service['subservice_name'] ?? $service['name']); ?>
                        </h3>
                        
                        <!-- Show the main service name as a subtitle/category indicator -->
                        <p class="course-listing-instructor">
                            <?php echo htmlspecialchars($service['name']); ?> Service
                        </p>
                        
                        <p class="student-course-description">
                            <?php echo htmlspecialchars(substr($service['description'], 0, 120)) . '...'; ?>
                        </p>
                        
                        <div class="course-listing-footer">
                            <div class="course-listing-price">
                                <?php if ($service['base_price'] > 0): ?>
                                    RWF <?php echo number_format($service['base_price']); ?>
                                <?php else: ?>
                                    Custom Quote
                                <?php endif; ?>
                            </div>
                            <button class="course-listing-enroll-btn">View Details</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <?php if (empty($services)): ?>
            <div class="no-courses">
                <div class="no-courses-icon">🛠️</div>
                <h3 class="no-courses-title">No services available</h3>
                <p class="no-courses-text">Services in this category are coming soon</p>
                <a href="services.php" class="no-courses-btn">Browse Other Categories</a>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>