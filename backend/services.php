<?php
session_start();
require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Get search parameter
$search = $_GET['search'] ?? '';

// Get all active service categories with search
$query = "SELECT * FROM service_categories WHERE is_active = 1";
$params = [];

if ($search) {
    $query .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$query .= " ORDER BY display_order, name";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GIRA Services - Professional Solutions</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <section class="courses-hero">
        <div class="container">
            <h1 class="courses-hero-title">GIRA Professional Services</h1>
            <p class="courses-hero-subtitle">Comprehensive solutions for academic, research, and professional development needs</p>
            <div style="display: flex; justify-content: center; gap: 1rem; margin-top: 2rem;">
                <a href="#services" class="btn btn-outline" style="color: white; border-color: white;">Explore Services</a>
                <a href="#contact" class="btn" style="background: white; color: var(--primary-blue);">Get Started</a>
            </div>
        </div>
    </section>

    <main class="courses-main">
        <div class="container">
            <!-- Filter Section -->
            <div class="search-filter-section">
                <div class="search-controls">
                    <div class="search-form">
                        <form method="GET" class="search-form-inner">
                            <input type="text" name="search" placeholder="Search services..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" class="search-input">
                            <button type="submit" class="search-btn">Search</button>
                        </form>
                    </div>
                    <div class="courses-count">
                        <?php echo count($categories); ?> categories available
                    </div>
                </div>
            </div>
            
            <section id="services">
                <div class="categories-grid">
                    <?php foreach ($categories as $category): ?>
                    <div class="category-card" onclick="location.href='service-category.php?id=<?php echo $category['id']; ?>'">
                        <div class="category-icon">
                            <?php echo strtoupper(substr($category['name'], 0, 2)); ?>
                        </div>
                        <h3 class="category-title"><?php echo htmlspecialchars($category['name']); ?></h3>
                        <p class="category-description">
                            <?php echo htmlspecialchars($category['description'] ?? 'Explore our professional services in this category'); ?>
                        </p>
                        <div class="category-stats">
                            <span class="category-stats-label">Available services</span>
                            <span class="category-stats-count">
                                <?php 
                                $count_query = "SELECT COUNT(*) as count FROM services WHERE category_id = ? AND is_active = 1";
                                $count_stmt = $conn->prepare($count_query);
                                $count_stmt->execute([$category['id']]);
                                echo $count_stmt->fetch()['count'];
                                ?>
                            </span>
                        </div>
                        <div class="category-arrow">→</div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            
            <!-- Why Choose GIRA Section -->
            <section style="background: var(--bg-primary); padding: 4rem 0; margin: 4rem 0; border-radius: 20px;">
                <div style="text-align: center; margin-bottom: 3rem;">
                    <h2 style="color: var(--primary-blue); font-size: 2.5rem; margin-bottom: 1rem;">Why Choose GIRA?</h2>
                    <p style="color: var(--text-secondary); font-size: 1.2rem; max-width: 600px; margin: 0 auto;">We deliver excellence through expertise, innovation, and commitment to your success</p>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem;">
                    <div style="text-align: center; padding: 2rem;">
                        <div style="width: 80px; height: 80px; background: var(--gradient-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-size: 2rem;">🎯</div>
                        <h3 style="color: var(--text-primary); margin-bottom: 1rem;">Expert Team</h3>
                        <p style="color: var(--text-secondary); line-height: 1.6;">Our certified professionals bring years of experience and deep expertise to every project</p>
                    </div>
                    <div style="text-align: center; padding: 2rem;">
                        <div style="width: 80px; height: 80px; background: var(--gradient-secondary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-size: 2rem;">⚡</div>
                        <h3 style="color: var(--text-primary); margin-bottom: 1rem;">Fast Delivery</h3>
                        <p style="color: var(--text-secondary); line-height: 1.6;">We understand deadlines matter. Get quality results delivered on time, every time</p>
                    </div>
                    <div style="text-align: center; padding: 2rem;">
                        <div style="width: 80px; height: 80px; background: var(--gradient-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-size: 2rem;">🛡️</div>
                        <h3 style="color: var(--text-primary); margin-bottom: 1rem;">Quality Assured</h3>
                        <p style="color: var(--text-secondary); line-height: 1.6;">Rigorous quality control processes ensure exceptional results that exceed expectations</p>
                    </div>
                </div>
            </section>
            
            <!-- Our Process Section -->
            <section style="background: var(--bg-secondary); padding: 4rem 0; margin: 4rem 0; border-radius: 20px;">
                <div style="text-align: center; margin-bottom: 3rem;">
                    <h2 style="color: var(--primary-blue); font-size: 2.5rem; margin-bottom: 1rem;">Our Process</h2>
                    <p style="color: var(--text-secondary); font-size: 1.2rem; max-width: 600px; margin: 0 auto;">Simple, transparent, and efficient workflow designed for your success</p>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem; max-width: 1000px; margin: 0 auto;">
                    <div style="background: white; padding: 2rem; border-radius: 16px; text-align: center; box-shadow: var(--shadow-md); position: relative;">
                        <div style="width: 60px; height: 60px; background: var(--gradient-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-weight: 700; font-size: 1.5rem;">1</div>
                        <h4 style="color: var(--text-primary); margin-bottom: 1rem;">Consultation</h4>
                        <p style="color: var(--text-secondary); line-height: 1.6;">We discuss your needs and requirements to understand your goals</p>
                    </div>
                    <div style="background: white; padding: 2rem; border-radius: 16px; text-align: center; box-shadow: var(--shadow-md);">
                        <div style="width: 60px; height: 60px; background: var(--gradient-secondary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-weight: 700; font-size: 1.5rem;">2</div>
                        <h4 style="color: var(--text-primary); margin-bottom: 1rem;">Planning</h4>
                        <p style="color: var(--text-secondary); line-height: 1.6;">We create a detailed plan and timeline tailored to your project</p>
                    </div>
                    <div style="background: white; padding: 2rem; border-radius: 16px; text-align: center; box-shadow: var(--shadow-md);">
                        <div style="width: 60px; height: 60px; background: var(--gradient-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-weight: 700; font-size: 1.5rem;">3</div>
                        <h4 style="color: var(--text-primary); margin-bottom: 1rem;">Execution</h4>
                        <p style="color: var(--text-secondary); line-height: 1.6;">Our experts work diligently to deliver exceptional results</p>
                    </div>
                    <div style="background: white; padding: 2rem; border-radius: 16px; text-align: center; box-shadow: var(--shadow-md);">
                        <div style="width: 60px; height: 60px; background: var(--gradient-secondary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-weight: 700; font-size: 1.5rem;">4</div>
                        <h4 style="color: var(--text-primary); margin-bottom: 1rem;">Delivery</h4>
                        <p style="color: var(--text-secondary); line-height: 1.6;">We deliver your completed project with ongoing support</p>
                    </div>
                </div>
            </section>
            
            <!-- Success Stats Section -->
            <section class="impact-section-final">
                <div class="impact-bg-pattern"></div>
                <div class="container">
                    <div class="impact-header-final">
                        <div class="impact-badge">EXCELLENCE DELIVERED</div>
                        <h2 class="impact-title-final">Our Impact</h2>
                        <p class="impact-subtitle-final">Numbers that speak to our commitment to excellence</p>
                    </div>
                    <div class="impact-grid-final">
                        <div class="impact-card-final">
                            <div class="card-glow"></div>
                            <div class="stat-icon-final">📊</div>
                            <div class="stat-counter" data-target="500">0</div>
                            <div class="stat-plus">+</div>
                            <h4>Projects Completed</h4>
                            <p>Successfully delivered across various industries worldwide</p>
                        </div>
                        <div class="impact-card-final">
                            <div class="card-glow"></div>
                            <div class="stat-icon-final">⭐</div>
                            <div class="stat-counter" data-target="98">0</div>
                            <div class="stat-plus">%</div>
                            <h4>Client Satisfaction</h4>
                            <p>Consistently exceeding expectations with quality results</p>
                        </div>
                        <div class="impact-card-final">
                            <div class="card-glow"></div>
                            <div class="stat-icon-final">🕒</div>
                            <div class="stat-counter" data-target="24">0</div>
                            <div class="stat-plus">/7</div>
                            <h4>Support Available</h4>
                            <p>Round-the-clock assistance for all your needs</p>
                        </div>
                        <div class="impact-card-final">
                            <div class="card-glow"></div>
                            <div class="stat-icon-final">🏆</div>
                            <div class="stat-counter" data-target="5">0</div>
                            <div class="stat-plus">+</div>
                            <h4>Years Experience</h4>
                            <p>Proven track record of excellence and innovation</p>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Contact Section -->
            <section id="contact" style="background: var(--bg-primary); padding: 4rem 0; margin: 4rem 0; border-radius: 20px;">
                <div style="text-align: center; margin-bottom: 3rem;">
                    <h2 style="color: var(--primary-blue); font-size: 2.5rem; margin-bottom: 1rem;">Ready to Get Started?</h2>
                    <p style="color: var(--text-secondary); font-size: 1.2rem; max-width: 600px; margin: 0 auto;">Contact us today to discuss your project and discover how we can help you achieve your goals</p>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; max-width: 800px; margin: 0 auto;">
                    <div style="text-align: center; padding: 2rem; background: var(--bg-secondary); border-radius: 16px;">
                        <div style="width: 60px; height: 60px; background: var(--gradient-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-size: 1.5rem;">📧</div>
                        <h4 style="color: var(--text-primary); margin-bottom: 1rem;">Email Us</h4>
                        <p style="color: var(--text-secondary); margin-bottom: 1rem;">Get in touch via email</p>
                        <a href="mailto:info@gira.com" style="color: var(--primary-blue); text-decoration: none; font-weight: 600;">info@gira.com</a>
                    </div>
                    <div style="text-align: center; padding: 2rem; background: var(--bg-secondary); border-radius: 16px;">
                        <div style="width: 60px; height: 60px; background: var(--gradient-secondary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: white; font-size: 1.5rem;">📞</div>
                        <h4 style="color: var(--text-primary); margin-bottom: 1rem;">Call Us</h4>
                        <p style="color: var(--text-secondary); margin-bottom: 1rem;">Speak with our experts</p>
                        <a href="tel:+250123456789" style="color: var(--primary-blue); text-decoration: none; font-weight: 600;">+250 123 456 789</a>
                    </div>
                </div>
                <div style="text-align: center; margin-top: 3rem; display: flex; gap: 1rem; justify-content: center;">
                    <a href="request-service.php" class="btn" style="background: var(--gradient-primary); color: white; padding: 1rem 2rem; text-decoration: none; border-radius: 8px; font-weight: 600; display: inline-block;">Request Custom Service</a>
                    <a href="contact.php" class="btn btn-outline" style="padding: 1rem 2rem; text-decoration: none; border-radius: 8px; font-weight: 600; display: inline-block;">Get Quote</a>
                </div>
            </section>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
    
    <script>
    // Counter Animation
    document.addEventListener('DOMContentLoaded', function() {
        const counters = document.querySelectorAll('.stat-counter');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const counter = entry.target;
                    const target = parseInt(counter.getAttribute('data-target'));
                    let current = 0;
                    const increment = target / 100;
                    const timer = setInterval(() => {
                        current += increment;
                        if (current >= target) {
                            counter.textContent = target;
                            clearInterval(timer);
                        } else {
                            counter.textContent = Math.floor(current);
                        }
                    }, 20);
                    observer.unobserve(counter);
                }
            });
        });
        counters.forEach(counter => observer.observe(counter));
    });
    </script>
</body>
</html>