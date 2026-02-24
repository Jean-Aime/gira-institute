<?php
session_start();
require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['role'] ?? null;

// Get featured courses
$query = "SELECT c.*, sc.name as category_name, 
          (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) as student_count
          FROM courses c 
          LEFT JOIN service_categories sc ON c.category_id = sc.id 
          WHERE c.is_active = 1 ORDER BY c.created_at DESC LIMIT 8";
$stmt = $conn->prepare($query);
$stmt->execute();
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories with course count
$query = "SELECT sc.*, COUNT(c.id) as course_count 
          FROM service_categories sc 
          LEFT JOIN courses c ON sc.id = c.category_id AND c.is_active = 1
          WHERE sc.is_active = 1 
          GROUP BY sc.id 
          ORDER BY sc.display_order, sc.name 
          LIMIT 8";
$stmt = $conn->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get service categories for services section
$query = "SELECT sc.*, COUNT(s.id) as service_count 
          FROM service_categories sc 
          LEFT JOIN services s ON sc.id = s.category_id AND s.is_active = 1
          WHERE sc.is_active = 1 
          GROUP BY sc.id 
          ORDER BY sc.display_order, sc.name 
          LIMIT 6";
$stmt = $conn->prepare($query);
$stmt->execute();
$service_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get hero videos
$hero_videos = [];
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS hero_videos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        youtube_url VARCHAR(500) NOT NULL,
        description TEXT,
        is_active TINYINT(1) DEFAULT 1,
        display_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    $stmt = $conn->prepare("SELECT * FROM hero_videos WHERE is_active = 1 ORDER BY display_order, title LIMIT 5");
    $stmt->execute();
    $hero_videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table creation failed
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GIRA Learning - Learn Without Limits</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="hero-grid">
                <div>
                    <h1 class="hero-title">Skills that drive you forward</h1>
                    <p class="hero-subtitle">Technology and the world of work change fast — with us, you're faster. Get the skills to achieve goals and stay competitive.</p>
                    <div class="hero-buttons">
                        <a href="courses.php" class="btn-primary">View plans</a>
                        <a href="courses.php" class="btn-outline-primary">Try GIRA</a>
                    </div>
                </div>
                
                <!-- YouTube Video Slider -->
                <div class="video-slider-container">
                    <?php if (!empty($hero_videos)): ?>
                    <div id="videoSlider" class="video-slider">
                        <?php foreach ($hero_videos as $index => $video): ?>
                        <?php 
                        preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $video['youtube_url'], $matches);
                        $video_id = $matches[1] ?? '';
                        ?>
                        <div class="video-slide" style="display: <?php echo $index === 0 ? 'block' : 'none'; ?>;">
                            <iframe src="https://www.youtube.com/embed/<?php echo $video_id; ?>" 
                                    title="<?php echo htmlspecialchars($video['title']); ?>" 
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                    allowfullscreen>
                            </iframe>
                            <div class="video-overlay">
                                <h4 class="video-title"><?php echo htmlspecialchars($video['title']); ?></h4>
                                <p class="video-description"><?php echo htmlspecialchars($video['description'] ?? ''); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if (count($hero_videos) > 1): ?>
                    <div class="slider-dots">
                        <?php foreach ($hero_videos as $index => $video): ?>
                        <button onclick="showSlide(<?php echo $index; ?>)" 
                                class="slider-dot <?php echo $index === 0 ? 'active' : ''; ?>">
                        </button>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php else: ?>
                    <div class="video-placeholder">
                        <h3 class="placeholder-title">Featured Videos</h3>
                        <p class="placeholder-text">No videos available at the moment.</p>
                        <p class="placeholder-note">Add videos in the admin panel to display them here.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Advertisement Banners Section -->
    <section class="banners-section">
        <div class="container">
            <?php
            // Create advertisement_banners table if it doesn't exist
            try {
                $conn->exec("CREATE TABLE IF NOT EXISTS advertisement_banners (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    title VARCHAR(255) NOT NULL,
                    subtitle TEXT,
                    image_path VARCHAR(500),
                    link_url VARCHAR(500),
                    is_active TINYINT(1) DEFAULT 1,
                    display_order INT DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )");
            } catch (PDOException $e) {
                // Table creation failed
            }
            
            // Get active banners
            $banners = [];
            try {
                $query = "SELECT * FROM advertisement_banners WHERE is_active = 1 ORDER BY display_order, created_at DESC";
                $stmt = $conn->prepare($query);
                $stmt->execute();
                $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                // Query failed
            }
            ?>
            
            <?php if (!empty($banners)): ?>
            <div class="banners-horizontal-container">
                <div class="banners-horizontal-grid">
                    <?php 
                    // Duplicate banners for seamless loop
                    $duplicated_banners = array_merge($banners, $banners, $banners);
                    foreach ($duplicated_banners as $banner): 
                    ?>
                    <div class="banner-item-horizontal">
                        <?php if ($banner['link_url']): ?>
                        <a href="<?php echo htmlspecialchars($banner['link_url']); ?>" class="banner-link" target="_blank">
                        <?php endif; ?>
                        
                        <?php if ($banner['image_path']): ?>
                        <img src="<?php echo htmlspecialchars($banner['image_path']); ?>" alt="<?php echo htmlspecialchars($banner['title']); ?>" class="banner-image-horizontal">
                        <?php else: ?>
                        <div class="banner-placeholder-horizontal">
                            <h3><?php echo htmlspecialchars($banner['title']); ?></h3>
                            <?php if ($banner['subtitle']): ?>
                            <p><?php echo htmlspecialchars($banner['subtitle']); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($banner['link_url']): ?>
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Featured Courses -->
    <section class="courses-section">
        <div class="container">

            
            <!-- Category Tabs -->
            <div class="category-filter">
                <div class="category-tabs-container">
                    <?php $tabCategories = array_slice($categories, 0, 6); ?>
                    <?php foreach ($tabCategories as $index => $cat): ?>
                    <button onclick="showCategoryTab(<?php echo $index; ?>)" 
                            class="category-tab-btn <?php echo $index === 0 ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Course Grid -->
            <div class="courses-grid">
                <?php foreach (array_slice($courses, 0, 6) as $course): ?>
                <div class="course-card-home" onclick="location.href='course-detail.php?id=<?php echo $course['id']; ?>'">
                    
                    <!-- Course Image -->
                    <?php if ($course['image_url']): ?>
                    <div class="course-image-container">
                        <img src="<?php echo htmlspecialchars($course['image_url']); ?>" class="course-image">
                        <?php if ($course['category_name']): ?>
                        <div class="course-category-badge">
                            <?php echo htmlspecialchars($course['category_name']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <div class="course-placeholder">
                        <?php echo htmlspecialchars($course['title']); ?>
                        <?php if ($course['category_name']): ?>
                        <div class="course-category-badge-alt">
                            <?php echo htmlspecialchars($course['category_name']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Course Content -->
                    <div class="course-content-home">
                        <h3 class="course-title-home">
                            <?php echo htmlspecialchars($course['title']); ?>
                        </h3>
                        <p class="course-instructor">by GIRA Learning</p>
                        
                        <!-- Rating and Stats -->
                        <div class="course-rating">
                            <span class="rating-stars">4.8</span>
                            <div class="rating-stars">★★★★★</div>
                            <span class="rating-students">(<?php echo $course['student_count']; ?> students)</span>
                        </div>
                        
                        <!-- Price and Action -->
                        <div class="course-footer">
                            <div class="course-price">
                                RWF <?php echo number_format($course['price']); ?>
                            </div>
                            <button class="course-enroll-btn">
                                Enroll Now
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Call to Action -->
            <div class="cta-section">
                <h3 class="cta-title">Ready to start learning?</h3>
                <p class="cta-description">Join thousands of learners advancing their careers with GIRA</p>
                <a href="courses.php" class="cta-button">Explore All Courses</a>
            </div>
        </div>
    </section>

    <!-- Learning Focused Section -->
    <section class="instructor-section">
        <div class="container">
            <div class="instructor-grid">
                <div>
                    <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Become an instructor" class="instructor-image">
                </div>
                <div>
                    <h2 class="instructor-title">Become an instructor</h2>
                    <p class="instructor-description">Instructors from around the world teach millions of learners on GIRA. We provide the tools and skills to teach what you love.</p>
                    <a href="contact.php" class="instructor-cta">Start teaching today</a>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Professional Services Section -->
    <section class="professional-services-section">
        <div class="container">
            <div class="services-header">
                <h2 class="services-title">Professional Services</h2>
                <p class="services-description">Expert solutions for academic, research, and professional development needs</p>
            </div>
            
            <div class="services-grid">
                <?php foreach (array_slice($service_categories, 0, 6) as $service): ?>
                <div class="service-card" onclick="location.href='service-category.php?id=<?php echo $service['id']; ?>'">
                    <div class="service-icon">
                        <?php echo strtoupper(substr($service['name'], 0, 2)); ?>
                    </div>
                    <h3 class="service-title">
                        <?php echo htmlspecialchars($service['name']); ?>
                    </h3>
                    <p class="service-description">
                        <?php echo htmlspecialchars($service['description'] ?? 'Professional services in this category'); ?>
                    </p>
                    <div class="service-stats">
                        <span><?php echo $service['service_count']; ?> services</span>
                        <span class="service-stats-count"><?php echo $service['service_count']; ?></span>
                    </div>
                    <div class="service-arrow">→</div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="services-cta">
                <a href="services.php" class="services-cta-button">View All Services</a>
            </div>
        </div>
    </section>
    
    <!-- Professional Services Section -->
    <section class="services-section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Professional Services</h2>
                <p class="section-description">Expert solutions for academic, research, and professional development needs</p>
            </div>
            
            <div class="services-grid">
                <?php foreach (array_slice($service_categories, 0, 6) as $service): ?>
                <div class="service-card" onclick="location.href='service-category.php?id=<?php echo $service['id']; ?>'">
                    <div class="service-icon">
                        <?php echo strtoupper(substr($service['name'], 0, 2)); ?>
                    </div>
                    <h3 class="service-title">
                        <?php echo htmlspecialchars($service['name']); ?>
                    </h3>
                    <p class="service-description">
                        <?php echo htmlspecialchars($service['description'] ?? 'Professional services in this category'); ?>
                    </p>
                    <div class="service-stats">
                        <span class="service-stats-count">
                            <?php echo $service['service_count']; ?> services
                        </span>
                    </div>
                    <div class="service-arrow">→</div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="services-cta">
                <a href="services.php" class="services-cta-button">View All Services</a>
            </div>
        </div>
    </section>

    <!-- GIRA for Business -->
    <section class="business-section">
        <div class="container">
            <div class="business-grid">
                <div>
                    <div class="business-badge">GIRA BUSINESS</div>
                    <h2 class="business-title">Upskill your team with GIRA Business</h2>
                    <ul class="business-features">
                        <li class="business-feature">✓ Unlimited access to 25,000+ top GIRA courses, anytime, anywhere</li>
                        <li class="business-feature">✓ International course collection in 14 languages</li>
                        <li class="business-feature">✓ Top certifications in tech and business</li>
                    </ul>
                    <div class="business-buttons">
                        <a href="contact.php" class="btn-business-primary">Get GIRA Business</a>
                        <a href="about.php" class="btn-business-outline">Learn more</a>
                    </div>
                </div>
                <div>
                    <img src="https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="GIRA Business" class="business-image">
                </div>
            </div>
        </div>
    </section>

    <!-- Transform Your Life Section -->
    <section class="transform-section">
        <div class="container">
            <h2 class="section-title">Transform your life through education</h2>
            <div class="transform-grid">
                <div class="transform-stat">
                    <div class="transform-icon primary">📈</div>
                    <div class="transform-percentage">87%</div>
                    <p class="transform-description">of learners report career benefits</p>
                </div>
                <div class="transform-stat">
                    <div class="transform-icon secondary">💪</div>
                    <div class="transform-percentage">85%</div>
                    <p class="transform-description">report increased confidence</p>
                </div>
                <div class="transform-stat">
                    <div class="transform-icon primary">🎯</div>
                    <div class="transform-percentage">73%</div>
                    <p class="transform-description">report a positive impact on their career</p>
                </div>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <script src="assets/js/main.js"></script>
    <script>
        // Video slider functionality
        let currentSlide = 0;
        const slides = document.querySelectorAll('.video-slide');
        const dots = document.querySelectorAll('.slider-dot');
        
        function showSlide(index) {
            slides.forEach(slide => slide.style.display = 'none');
            dots.forEach(dot => dot.classList.remove('active'));
            
            if (slides[index]) {
                slides[index].style.display = 'block';
                dots[index].classList.add('active');
                currentSlide = index;
            }
        }
        
        if (slides.length > 1) {
            setInterval(() => {
                currentSlide = (currentSlide + 1) % slides.length;
                showSlide(currentSlide);
            }, 10000);
        }
        

        
        // Category tab functionality
        function showCategoryTab(index) {
            const tabs = document.querySelectorAll('.category-tab-btn');
            tabs.forEach((tab, i) => {
                if (i === index) {
                    tab.classList.add('active');
                } else {
                    tab.classList.remove('active');
                }
            });
        }
    </script>
</body>
</html>