<?php
session_start();
require_once '../includes/auth.php';
require_once '../config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Get user's enrollments with enhanced course details
$query = "SELECT e.*, c.title, c.description, c.image_url, c.price, c.duration,
          (SELECT COUNT(*) FROM course_chapters ch WHERE ch.course_id = c.id) as total_chapters,
          (SELECT COUNT(*) FROM course_lessons l 
           JOIN course_chapters ch ON l.chapter_id = ch.id 
           WHERE ch.course_id = c.id) as total_lessons,
          (SELECT COUNT(*) FROM user_section_progress usp 
           JOIN course_lessons cl ON usp.section_id = cl.id 
           JOIN course_chapters cc ON cl.chapter_id = cc.id 
           WHERE usp.user_id = e.user_id AND cc.course_id = c.id) as completed_lessons
          FROM enrollments e 
          JOIN courses c ON e.course_id = c.id 
          WHERE e.user_id = ? 
          ORDER BY e.enrollment_date DESC";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$stats = [
    'total_courses' => count($enrollments),
    'active_courses' => 0,
    'completed_courses' => 0,
    'total_progress' => 0
];

foreach ($enrollments as $enrollment) {
    if ($enrollment['status'] === 'completed') {
        $stats['completed_courses']++;
    } else {
        $stats['active_courses']++;
    }
    $stats['total_progress'] += $enrollment['progress_percentage'];
}

$stats['avg_progress'] = $stats['total_courses'] > 0 ? 
    round($stats['total_progress'] / $stats['total_courses']) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - GIRA E-Learning</title>
    <link rel="stylesheet" href="../assets/css/student-portal-pro.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" onclick="toggleSidebar()">☰</button>
    
    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3>Student Portal</h3>
                <p><?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Student'); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard-pro.php">📊 Dashboard</a></li>
                <li><a href="my-courses-pro.php" class="active">📚 My Courses</a></li>
                <li><a href="my-services-pro.php">🛠️ My Services</a></li>
                <li><a href="certificates-pro.php">🏆 Certificates</a></li>
                <li><a href="orders-pro.php">📋 Orders</a></li>
                <li><a href="shared-resources.php">📁 Shared Resources</a></li>
                <li><a href="chat.php">💬 Chat with Admin</a></li>
                <li><a href="profile-pro.php">👤 Profile</a></li>
                <li><a href="../courses.php">🔍 Browse Courses</a></li>
                <li><a href="../logout.php">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1>My Learning Journey</h1>
                <div class="header-actions">
                    <a href="../courses.php" class="btn btn-outline">Browse More Courses</a>
                </div>
            </div>

            <!-- Learning Statistics -->
            <div class="dashboard-stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-card-content">
                        <div class="stat-icon">📚</div>
                        <div class="stat-content">
                            <h3>Total Courses</h3>
                            <div class="stat-number"><?php echo $stats['total_courses']; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-info">
                    <div class="stat-card-content">
                        <div class="stat-icon">🔄</div>
                        <div class="stat-content">
                            <h3>Active Learning</h3>
                            <div class="stat-number"><?php echo $stats['active_courses']; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-success">
                    <div class="stat-card-content">
                        <div class="stat-icon">✅</div>
                        <div class="stat-content">
                            <h3>Completed</h3>
                            <div class="stat-number"><?php echo $stats['completed_courses']; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-warning">
                    <div class="stat-card-content">
                        <div class="stat-icon">📈</div>
                        <div class="stat-content">
                            <h3>Avg Progress</h3>
                            <div class="stat-number"><?php echo $stats['avg_progress']; ?>%</div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (empty($enrollments)): ?>
            <!-- Empty State -->
            <div class="empty-state">
                <div class="empty-icon">📚</div>
                <h3>Start Your Learning Journey</h3>
                <p>You haven't enrolled in any courses yet. Discover amazing courses and begin learning today!</p>
                <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 2rem;">
                    <a href="../courses.php" class="btn">Browse Courses</a>
                    <a href="../services.php" class="btn btn-outline">Explore Services</a>
                </div>
            </div>
            <?php else: ?>
            
            <!-- Filter and Search -->
            <div class="courses-controls">
                <div class="filter-tabs-container">
                    <div class="filter-tabs">
                        <button class="filter-tab active" onclick="filterCourses('all')">All Courses</button>
                        <button class="filter-tab" onclick="filterCourses('active')">In Progress</button>
                        <button class="filter-tab" onclick="filterCourses('completed')">Completed</button>
                    </div>
                </div>
                
                <div class="search-container">
                    <input type="text" id="courseSearch" placeholder="Search your courses..." 
                           onkeyup="searchCourses()" class="search-input">
                </div>
            </div>

            <!-- Courses Grid -->
            <div class="course-grid compact" id="coursesGrid">
                <?php foreach ($enrollments as $enrollment): ?>
                <div class="course-card compact fade-in" 
                     data-status="<?php echo $enrollment['status']; ?>"
                     data-title="<?php echo strtolower($enrollment['title']); ?>">
                    
                    <!-- Course Image -->
                    <div class="course-image-container compact">
                        <?php if ($enrollment['image_url']): ?>
                        <img src="../<?php echo htmlspecialchars($enrollment['image_url']); ?>" 
                             alt="<?php echo htmlspecialchars($enrollment['title']); ?>" 
                             class="course-image">
                        <?php else: ?>
                        <div class="course-image placeholder-image">
                            <span>📚</span>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Status Badge -->
                        <div class="status-overlay">
                            <span class="status-badge status-<?php echo $enrollment['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $enrollment['status'])); ?>
                            </span>
                        </div>
                        
                        <!-- Progress Overlay -->
                        <?php if ($enrollment['progress_percentage'] > 0): ?>
                        <div class="progress-overlay">
                            <div class="progress-circle">
                                <span><?php echo $enrollment['progress_percentage']; ?>%</span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Course Content -->
                    <div class="course-content compact">
                        <h3 class="course-title compact"><?php echo htmlspecialchars($enrollment['title']); ?></h3>
                        
                        <!-- Progress Bar -->
                        <div class="progress-section compact">
                            <div class="progress-header">
                                <span class="progress-label">Progress</span>
                                <span class="progress-percentage"><?php echo $enrollment['progress_percentage']; ?>%</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar" style="width: <?php echo $enrollment['progress_percentage']; ?>%"></div>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="course-actions">
                            <a href="../course-learning-pro.php?id=<?php echo $enrollment['course_id']; ?>" 
                               class="btn course-btn compact">
                                <?php if ($enrollment['status'] === 'completed'): ?>
                                <span>📖</span> Review
                                <?php elseif ($enrollment['progress_percentage'] > 0): ?>
                                <span>▶️</span> Continue
                                <?php else: ?>
                                <span>🚀</span> Start
                                <?php endif; ?>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Learning Recommendations -->
            <div class="recommendations-section">
                <div class="card">
                    <h2>🎯 Continue Your Learning Journey</h2>
                    <p>Based on your current courses, here are some recommendations to enhance your skills:</p>
                    
                    <div class="recommendation-actions">
                        <a href="../courses.php" class="btn">Explore More Courses</a>
                        <a href="../services.php" class="btn btn-outline">Get Expert Help</a>
                        <a href="certificates-pro.php" class="btn btn-outline">View Certificates</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('active');
    }

    function filterCourses(status) {
        const cards = document.querySelectorAll('.course-card');
        const tabs = document.querySelectorAll('.filter-tab');
        
        // Update active tab
        tabs.forEach(tab => tab.classList.remove('active'));
        event.target.classList.add('active');
        
        // Filter cards
        cards.forEach(card => {
            const cardStatus = card.dataset.status;
            let show = false;
            
            switch(status) {
                case 'all':
                    show = true;
                    break;
                case 'active':
                    show = cardStatus === 'active';
                    break;
                case 'completed':
                    show = cardStatus === 'completed';
                    break;
            }
            
            if (show) {
                card.style.display = 'block';
                card.classList.add('fade-in');
            } else {
                card.style.display = 'none';
            }
        });
    }

    function searchCourses() {
        const searchTerm = document.getElementById('courseSearch').value.toLowerCase();
        const cards = document.querySelectorAll('.course-card');
        
        cards.forEach(card => {
            const title = card.dataset.title;
            if (title.includes(searchTerm)) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(e) {
        const sidebar = document.getElementById('sidebar');
        const toggle = document.querySelector('.mobile-menu-toggle');
        
        if (window.innerWidth <= 768 && 
            !sidebar.contains(e.target) && 
            !toggle.contains(e.target) && 
            sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
        }
    });

    // Add loading states to buttons
    document.querySelectorAll('.course-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            this.classList.add('loading');
            this.innerHTML = '<span class="spinner"></span> Loading...';
        });
    });
    </script>

    <style>
    /* Additional styles for my courses page */
    .courses-controls {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        gap: 2rem;
    }

    .search-container {
        flex: 0 0 300px;
    }

    .search-input {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 2px solid var(--border-color);
        border-radius: var(--radius-md);
        font-size: 0.875rem;
        transition: var(--transition);
    }

    .search-input:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.1);
    }

    .course-image-container {
        position: relative;
        overflow: hidden;
    }

    .status-overlay {
        position: absolute;
        top: 1rem;
        right: 1rem;
        z-index: 2;
    }

    .progress-overlay {
        position: absolute;
        bottom: 1rem;
        left: 1rem;
        z-index: 2;
    }

    .progress-circle {
        width: 50px;
        height: 50px;
        background: rgba(255, 255, 255, 0.9);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
        font-weight: 700;
        color: var(--primary-color);
        box-shadow: var(--shadow-md);
    }

    .course-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 0.75rem;
    }

    .completion-badge {
        font-size: 1.5rem;
        animation: bounce 2s infinite;
    }

    @keyframes bounce {
        0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
        40% { transform: translateY(-10px); }
        60% { transform: translateY(-5px); }
    }

    .course-meta {
        display: flex;
        gap: 1rem;
        margin-bottom: 1rem;
        font-size: 0.8rem;
        color: var(--text-secondary);
    }

    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }

    .meta-icon {
        font-size: 0.875rem;
    }

    .progress-section {
        margin-bottom: 1.5rem;
    }

    .progress-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
        font-size: 0.875rem;
    }

    .progress-label {
        color: var(--text-secondary);
        font-weight: 500;
    }

    .progress-percentage {
        color: var(--text-primary);
        font-weight: 700;
    }

    .progress-details {
        font-size: 0.75rem;
        color: var(--text-light);
        margin-top: 0.25rem;
    }

    .course-actions {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }

    .course-btn {
        flex: 1;
        justify-content: center;
        font-size: 0.875rem;
    }

    .certificate-btn {
        flex: 0 0 auto;
        padding: 0.75rem 1rem;
    }

    .enrollment-info {
        padding-top: 1rem;
        border-top: 1px solid var(--border-light);
        font-size: 0.75rem;
        color: var(--text-light);
    }

    .enrollment-date, .last-accessed {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.25rem;
    }

    .info-label {
        font-weight: 500;
    }

    .recommendations-section {
        margin-top: 3rem;
    }

    .recommendations-section h2 {
        color: var(--text-primary);
        margin-bottom: 1rem;
    }

    .recommendations-section p {
        color: var(--text-secondary);
        margin-bottom: 2rem;
    }

    .recommendation-actions {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .course-grid.compact {
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1rem;
    }

    .course-card.compact {
        padding: 0;
    }

    .course-image-container.compact {
        height: 120px;
    }

    .course-content.compact {
        padding: 1rem;
    }

    .course-title.compact {
        font-size: 1rem;
        margin-bottom: 1rem;
        line-height: 1.3;
    }

    .progress-section.compact {
        margin-bottom: 1rem;
    }

    .course-btn.compact {
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
        width: 100%;
        justify-content: center;
    }

    @media (max-width: 768px) {
        .courses-controls {
            flex-direction: column;
            align-items: stretch;
            gap: 1rem;
        }

        .search-container {
            flex: 1;
        }

        .course-meta {
            flex-direction: column;
            gap: 0.5rem;
        }

        .course-actions {
            flex-direction: column;
        }

        .recommendation-actions {
            flex-direction: column;
        }
    }
    </style>
</body>
</html>