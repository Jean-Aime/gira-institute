<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/auth.php';
require_once '../config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Get user's enrollments with enhanced data
$query = "SELECT e.*, c.title, c.description, c.image_url, c.price, c.duration, c.course_level,
          0 as total_modules,
          0 as total_lessons,
          0 as completed_lessons
          FROM enrollments e 
          JOIN courses c ON e.course_id = c.id 
          WHERE e.user_id = ?
          ORDER BY e.enrollment_date DESC LIMIT 6";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get comprehensive statistics
$query = "SELECT 
            COUNT(*) as total_courses,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_courses,
            SUM(CASE WHEN status = 'active' AND progress_percentage > 0 THEN 1 ELSE 0 END) as in_progress_courses,
            AVG(progress_percentage) as avg_progress,
            SUM(CASE WHEN progress_percentage = 100 THEN 1 ELSE 0 END) as certificates_earned
          FROM enrollments 
          WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$course_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get learning streak
$query = "SELECT COUNT(DISTINCT DATE(last_accessed)) as learning_days
          FROM enrollments 
          WHERE user_id = ? AND last_accessed >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$learning_streak = $stmt->fetch(PDO::FETCH_ASSOC)['learning_days'] ?? 0;

// Get upcoming Zoom classes for enrolled courses (only for selected students)
$upcoming_zoom_classes = [];
try {
    $query = "SELECT zc.*, c.title as course_title 
              FROM zoom_classes zc 
              JOIN courses c ON zc.course_id = c.id 
              JOIN enrollments e ON c.id = e.course_id 
              JOIN zoom_class_students zcs ON zc.id = zcs.class_id
              WHERE e.user_id = ? AND zcs.student_id = ? 
              AND zc.scheduled_datetime >= NOW() 
              AND zc.scheduled_datetime <= DATE_ADD(NOW(), INTERVAL 7 DAY)
              ORDER BY zc.scheduled_datetime ASC LIMIT 3";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    $upcoming_zoom_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Zoom classes table doesn't exist yet
}

// Get service statistics and recent services
$service_stats = ['total_requests' => 0, 'completed_requests' => 0, 'pending_requests' => 0, 'paid_requests' => 0];
$recent_services = [];
try {
    // Ensure payment_status column exists
    $conn->exec("ALTER TABLE service_requests 
                 ADD COLUMN IF NOT EXISTS payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
                 ADD COLUMN IF NOT EXISTS payment_date TIMESTAMP NULL,
                 ADD COLUMN IF NOT EXISTS base_price DECIMAL(10,2) DEFAULT 0");
    
    $query = "SELECT 
                COUNT(*) as total_requests,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_requests,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
                SUM(CASE WHEN COALESCE(payment_status, 'pending') = 'paid' THEN 1 ELSE 0 END) as paid_requests
              FROM service_requests 
              WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $service_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get recent services (all, not just paid)
    $query = "SELECT sr.*, s.name as service_name, 
                     COALESCE(s.base_price, sr.base_price, 0) as base_price,
                     COALESCE(sr.payment_status, 'pending') as payment_status
              FROM service_requests sr
              LEFT JOIN services s ON sr.service_id = s.id
              WHERE sr.user_id = ?
              ORDER BY sr.created_at DESC LIMIT 3";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $recent_services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Service tables don't exist or payment columns missing
    try {
        $query = "SELECT 
                    COUNT(*) as total_requests,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_requests,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
                    0 as paid_requests
                  FROM service_requests 
                  WHERE user_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$_SESSION['user_id']]);
        $service_stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $query = "SELECT sr.*, s.name as service_name, s.base_price
                  FROM service_requests sr
                  LEFT JOIN services s ON sr.service_id = s.id
                  WHERE sr.user_id = ?
                  ORDER BY sr.created_at DESC LIMIT 3";
        $stmt = $conn->prepare($query);
        $stmt->execute([$_SESSION['user_id']]);
        $recent_services = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Add default payment status
        foreach ($recent_services as &$service) {
            $service['payment_status'] = 'pending';
        }
    } catch (PDOException $e) {
        // Service tables don't exist
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - GIRA E-Learning</title>
    <link rel="stylesheet" href="../assets/css/student-portal-pro.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<?php include __DIR__ . '/../includes/csrf-assets.php'; ?>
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
                <li><a href="dashboard-pro.php" class="active">📊 Dashboard</a></li>
                <li><a href="my-courses-pro.php">📚 My Courses</a></li>
                <li><a href="my-services-pro.php">🛠️ My Services</a></li>
                <li><a href="certificates-pro.php">🏆 Certificates</a></li>
                <li><a href="orders-pro.php">📋 Orders</a></li>
                <li><a href="service-resources.php">📁 Service Resources</a></li>
                <li><a href="chat.php">💬 Chat with Admin</a></li>
                <li><a href="profile-pro.php">👤 Profile</a></li>
                <li><a href="../courses.php">🔍 Browse Courses</a></li>
                <li><a href="../logout.php">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Welcome Section -->
            <div class="welcome-hero">
                <div class="welcome-content">
                    <h1>Good <?php echo date('H') < 12 ? 'Morning' : (date('H') < 18 ? 'Afternoon' : 'Evening'); ?>, <?php echo htmlspecialchars(explode(' ', $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Student')[0]); ?>! 🚀</h1>
                    <p>Ready to continue your learning journey? You're making excellent progress!</p>
                </div>
                <div class="welcome-actions">
                    <a href="../courses.php" class="btn">Explore New Courses</a>
                    <a href="my-courses-pro.php" class="btn btn-outline">Continue Learning</a>
                </div>
            </div>

            <!-- Statistics Grid -->
            <div class="dashboard-stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-card-content">
                        <div class="stat-icon">📚</div>
                        <div class="stat-content">
                            <h3>Enrolled Courses</h3>
                            <div class="stat-number"><?php echo $course_stats['total_courses'] ?? 0; ?></div>
                            <div class="stat-detail"><?php echo $course_stats['in_progress_courses'] ?? 0; ?> in progress</div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-success">
                    <div class="stat-card-content">
                        <div class="stat-icon">🎓</div>
                        <div class="stat-content">
                            <h3>Completed</h3>
                            <div class="stat-number"><?php echo $course_stats['completed_courses'] ?? 0; ?></div>
                            <div class="stat-detail"><?php echo $course_stats['certificates_earned'] ?? 0; ?> certificates</div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-warning">
                    <div class="stat-card-content">
                        <div class="stat-icon">🔥</div>
                        <div class="stat-content">
                            <h3>Learning Streak</h3>
                            <div class="stat-number"><?php echo $learning_streak; ?></div>
                            <div class="stat-detail">days this week</div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-info">
                    <div class="stat-card-content">
                        <div class="stat-icon">🛠️</div>
                        <div class="stat-content">
                            <h3>Services</h3>
                            <div class="stat-number"><?php echo $service_stats['paid_requests'] ?? 0; ?></div>
                            <div class="stat-detail"><?php echo $service_stats['completed_requests'] ?? 0; ?> completed</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Upcoming Zoom Classes -->
            <?php if (!empty($upcoming_zoom_classes)): ?>
            <div class="zoom-classes-section">
                <h2>🎥 Upcoming Live Classes</h2>
                <div class="zoom-classes-grid">
                    <?php foreach ($upcoming_zoom_classes as $class): ?>
                    <?php
                    $scheduled = new DateTime($class['scheduled_datetime']);
                    $now = new DateTime();
                    $time_diff = $scheduled->getTimestamp() - $now->getTimestamp();
                    $is_live = $time_diff <= 0 && $time_diff >= -($class['duration_minutes'] * 60);
                    $is_soon = $time_diff > 0 && $time_diff <= 3600; // Within 1 hour
                    ?>
                    <div class="zoom-class-card <?php echo $is_live ? 'live' : ($is_soon ? 'soon' : ''); ?>">
                        <div class="class-header">
                            <div class="class-course"><?php echo htmlspecialchars($class['course_title']); ?></div>
                            <?php if ($is_live): ?>
                            <div class="live-badge">🔴 LIVE NOW</div>
                            <?php elseif ($is_soon): ?>
                            <div class="soon-badge">⏰ STARTING SOON</div>
                            <?php endif; ?>
                        </div>
                        <h4><?php echo htmlspecialchars($class['title']); ?></h4>
                        <?php if ($class['description']): ?>
                        <p class="class-description"><?php echo htmlspecialchars($class['description']); ?></p>
                        <?php endif; ?>
                        <div class="class-details">
                            <div class="class-time">
                                <i class="icon">📅</i>
                                <?php echo $scheduled->format('M j, Y \a\t g:i A'); ?>
                            </div>
                            <div class="class-duration">
                                <i class="icon">⏱️</i>
                                <?php echo $class['duration_minutes']; ?> minutes
                            </div>
                        </div>
                        <a href="<?php echo htmlspecialchars($class['zoom_link']); ?>" target="_blank" class="btn class-join-btn <?php echo $is_live ? 'live' : ''; ?>">
                            <?php echo $is_live ? '🔴 Join Live Class' : '🎥 Join Class'; ?>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="quick-actions-section">
                <h2>🚀 Quick Actions</h2>
                <div class="quick-actions-grid">
                    <a href="../courses.php" class="quick-action-card">
                        <div class="action-icon">🔍</div>
                        <div class="action-content">
                            <h4>Browse Courses</h4>
                            <p>Discover new learning opportunities</p>
                        </div>
                    </a>
                    <a href="my-courses-pro.php" class="quick-action-card">
                        <div class="action-icon">📚</div>
                        <div class="action-content">
                            <h4>My Courses</h4>
                            <p>Continue your learning journey</p>
                        </div>
                    </a>
                    <a href="certificates-pro.php" class="quick-action-card">
                        <div class="action-icon">🏆</div>
                        <div class="action-content">
                            <h4>Certificates</h4>
                            <p>View your achievements</p>
                        </div>
                    </a>
                    <a href="../services.php" class="quick-action-card">
                        <div class="action-icon">🛠️</div>
                        <div class="action-content">
                            <h4>Services</h4>
                            <p>Get professional help</p>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Recent Services -->
            <?php if (!empty($recent_services)): ?>
            <div class="dashboard-section">
                <div class="section-header">
                    <h2>🛠️ My Services</h2>
                    <a href="my-services-pro.php" class="view-all-link">View All →</a>
                </div>
                
                <div class="services-grid">
                    <?php foreach ($recent_services as $service): ?>
                    <div class="service-card fade-in">
                        <div class="service-header">
                            <h4><?php echo htmlspecialchars($service['service_name'] ?? $service['title']); ?></h4>
                            <div class="service-status-badges">
                                <span class="status-badge status-<?php echo $service['status']; ?>">
                                    <?php 
                                    $status_icons = [
                                        'pending' => '⏳ Pending Review',
                                        'assigned' => '👀 Assigned',
                                        'in_progress' => '🔄 In Progress', 
                                        'completed' => '✅ Completed',
                                        'cancelled' => '❌ Cancelled'
                                    ];
                                    echo $status_icons[$service['status']] ?? ucfirst($service['status']);
                                    ?>
                                </span>
                                <?php 
                                $payment_status = $service['payment_status'] ?? 'pending';
                                // Refresh payment status from database
                                try {
                                    $refresh_query = "SELECT payment_status FROM service_requests WHERE id = ?";
                                    $refresh_stmt = $conn->prepare($refresh_query);
                                    $refresh_stmt->execute([$service['id']]);
                                    $fresh_status = $refresh_stmt->fetchColumn();
                                    if ($fresh_status) {
                                        $payment_status = $fresh_status;
                                    }
                                } catch (PDOException $e) {
                                    // Use cached status if refresh fails
                                }
                                ?>
                                <span class="payment-badge payment-<?php echo $payment_status; ?>">
                                    <?php echo $payment_status === 'paid' ? '💰 Paid' : '💳 Payment Required'; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="service-content">
                            <p><?php echo htmlspecialchars(substr($service['description'], 0, 100)) . '...'; ?></p>
                            
                            <div class="service-meta">
                                <div class="meta-item">
                                    <span>💰 RWF <?php echo number_format($service['base_price'] ?? 0); ?></span>
                                </div>
                                <div class="meta-item">
                                    <span>📅 <?php echo date('M j, Y', strtotime($service['created_at'])); ?></span>
                                </div>
                                <?php if ($service['deadline']): ?>
                                <div class="meta-item">
                                    <span>⏰ Due: <?php echo date('M j', strtotime($service['deadline'])); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="service-progress">
                                <?php
                                $progress = 0;
                                switch($service['status']) {
                                    case 'pending': $progress = 25; break;
                                    case 'assigned': $progress = 50; break;
                                    case 'in_progress': $progress = 75; break;
                                    case 'completed': $progress = 100; break;
                                }
                                ?>
                                <div class="progress-header">
                                    <span>Progress</span>
                                    <span><?php echo $progress; ?>%</span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar" style="width: <?php echo $progress; ?>%"></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="service-actions">
                            <?php if ($payment_status === 'pending'): ?>
                            <a href="../service-payment.php?id=<?php echo $service['id']; ?>" class="btn btn-primary">💳 Pay Now</a>
                            <?php elseif (in_array($service['status'], ['assigned', 'in_progress', 'completed'])): ?>
                            <button class="btn btn-success" onclick="shareResource(<?php echo $service['id']; ?>)">📁 Share Resource</button>
                            <?php endif; ?>
                            <a href="my-services-pro.php" class="btn btn-outline">View Details</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Recent Courses -->
            <div class="dashboard-section">
                <div class="section-header">
                    <h2>📚 Recent Courses</h2>
                    <a href="my-courses-pro.php" class="view-all-link">View All →</a>
                </div>
                
                <?php if (empty($enrollments)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📚</div>
                    <h3>Start Your Learning Journey</h3>
                    <p>Enroll in your first course and begin building new skills today</p>
                    <a href="../courses.php" class="btn">Browse Courses</a>
                </div>
                <?php else: ?>
                <div class="course-grid compact">
                    <?php foreach ($enrollments as $enrollment): ?>
                    <div class="course-card compact fade-in">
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
                            
                            <?php if ($enrollment['status'] === 'completed'): ?>
                            <div class="completion-badge">✓</div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="course-content compact">
                            <h3 class="course-title compact"><?php echo htmlspecialchars($enrollment['title']); ?></h3>
                            
                            <div class="progress-section compact">
                                <div class="progress-header">
                                    <span>Progress</span>
                                    <span class="progress-percentage"><?php echo $enrollment['progress_percentage']; ?>%</span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar" style="width: <?php echo $enrollment['progress_percentage']; ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="course-actions">
                                <a href="course-pro.php?id=<?php echo $enrollment['course_id']; ?>" class="btn course-btn compact">
                                    <?php echo $enrollment['status'] === 'completed' ? '📖 Review' : '▶️ Continue'; ?>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Learning Progress Overview -->
            <div class="progress-overview-section">
                <div class="card">
                    <div class="card-header">
                        <h3>📈 Learning Progress Overview</h3>
                        <p>Track your learning journey and achievements</p>
                    </div>
                    
                    <div class="progress-metrics">
                        <div class="metric-item">
                            <div class="metric-circle">
                                <svg viewBox="0 0 36 36" class="circular-chart">
                                    <path class="circle-bg" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/>
                                    <path class="circle" stroke-dasharray="<?php echo round($course_stats['avg_progress'] ?? 0); ?>, 100" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/>
                                    <text x="18" y="20.35" class="percentage"><?php echo round($course_stats['avg_progress'] ?? 0); ?>%</text>
                                </svg>
                            </div>
                            <div class="metric-content">
                                <h4>Overall Progress</h4>
                                <p>Average completion across all courses</p>
                            </div>
                        </div>
                        
                        <div class="metric-stats">
                            <div class="metric-stat">
                                <span class="stat-number"><?php echo $course_stats['total_courses'] ?? 0; ?></span>
                                <span class="stat-label">Total Courses</span>
                            </div>
                            <div class="metric-stat">
                                <span class="stat-number"><?php echo $course_stats['completed_courses'] ?? 0; ?></span>
                                <span class="stat-label">Completed</span>
                            </div>
                            <div class="metric-stat">
                                <span class="stat-number"><?php echo $learning_streak; ?></span>
                                <span class="stat-label">Day Streak</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Share Resource Modal -->
    <div id="shareResourceModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div class="modal-content" style="background: white; margin: 5% auto; padding: 0; border-radius: 12px; max-width: 500px; box-shadow: 0 20px 25px rgba(0,0,0,0.1);">
            <div class="modal-header" style="padding: 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <h3>Share Resource</h3>
                <button onclick="closeResourceModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div class="modal-body" style="padding: 1.5rem;">
                <form id="resourceForm" enctype="multipart/form-data">
                    <input type="hidden" id="serviceRequestId" name="service_request_id">
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Resource Title</label>
                        <input type="text" id="resourceTitle" name="title" class="form-control" style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px;" placeholder="e.g., Project Files" required>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Description</label>
                        <textarea id="resourceDescription" name="description" class="form-control" style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px;" rows="3" placeholder="Describe the resource..."></textarea>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Resource File</label>
                        <input type="file" id="resourceFile" name="resource_file" class="form-control" style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px;" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer" style="padding: 1.5rem; border-top: 1px solid #e2e8f0; text-align: right;">
                <button class="btn btn-outline" onclick="closeResourceModal()">Cancel</button>
                <button class="btn btn-primary" onclick="submitResource()">Share Resource</button>
            </div>
        </div>
    </div>

    <script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('active');
    }

    function shareResource(serviceRequestId) {
        document.getElementById('serviceRequestId').value = serviceRequestId;
        document.getElementById('resourceForm').reset();
        document.getElementById('serviceRequestId').value = serviceRequestId;
        document.getElementById('shareResourceModal').style.display = 'block';
    }

    function closeResourceModal() {
        document.getElementById('shareResourceModal').style.display = 'none';
    }

    function submitResource() {
        const form = document.getElementById('resourceForm');
        const formData = new FormData(form);
        
        formData.append('action', 'share_resource');
        formData.append('csrf_token', '<?php echo $_SESSION['csrf_token'] ?? ''; ?>');
        
        fetch('share-resource.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                closeResourceModal();
            } else {
                alert('Error: ' + data.error);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while sharing the resource');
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
    </script>

    <style>
    /* Dashboard-specific styles */
    .welcome-hero {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        color: white;
        padding: 3rem 2rem;
        border-radius: var(--radius-xl);
        margin-bottom: 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: var(--shadow-xl);
        position: relative;
        overflow: hidden;
    }

    .welcome-hero::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -20%;
        width: 200px;
        height: 200px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
    }

    .welcome-content h1 {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        position: relative;
        z-index: 2;
    }

    .welcome-content p {
        font-size: 1.125rem;
        opacity: 0.9;
        position: relative;
        z-index: 2;
    }

    .welcome-actions {
        display: flex;
        gap: 1rem;
        position: relative;
        z-index: 2;
    }

    .welcome-actions .btn {
        background: white;
        color: var(--primary-color);
        border: 2px solid white;
    }

    .welcome-actions .btn-outline {
        background: transparent;
        color: white;
        border-color: rgba(255, 255, 255, 0.5);
    }

    .welcome-actions .btn-outline:hover {
        background: white;
        color: var(--primary-color);
    }

    .stat-detail {
        font-size: 0.875rem;
        color: var(--text-light);
        margin-top: 0.25rem;
    }

    .quick-actions-section {
        margin-bottom: 3rem;
    }

    .quick-actions-section h2 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 1.5rem;
    }

    .quick-actions-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
    }

    .quick-action-card {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1.5rem;
        background: var(--bg-primary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        text-decoration: none;
        color: inherit;
        transition: var(--transition);
        box-shadow: var(--shadow-sm);
    }

    .quick-action-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-lg);
        text-decoration: none;
        color: inherit;
    }

    .action-icon {
        font-size: 2rem;
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        color: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-md);
    }

    .action-content h4 {
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.25rem;
    }

    .action-content p {
        color: var(--text-secondary);
        font-size: 0.875rem;
        margin: 0;
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }

    .section-header h2 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-primary);
    }

    .view-all-link {
        color: var(--primary-color);
        text-decoration: none;
        font-weight: 600;
        font-size: 0.875rem;
    }

    .view-all-link:hover {
        text-decoration: underline;
    }

    .course-stats {
        display: flex;
        gap: 1rem;
        margin-bottom: 1rem;
        padding: 0.75rem;
        background: var(--bg-secondary);
        border-radius: var(--radius-md);
    }

    .stat-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        flex: 1;
        text-align: center;
    }

    .stat-label {
        font-size: 0.75rem;
        color: var(--text-secondary);
        margin-bottom: 0.25rem;
    }

    .stat-value {
        font-weight: 600;
        color: var(--text-primary);
        font-size: 0.875rem;
    }

    .course-btn {
        width: 100%;
        justify-content: center;
        font-weight: 600;
    }

    .progress-overview-section {
        margin-top: 3rem;
    }

    .progress-metrics {
        display: flex;
        align-items: center;
        gap: 3rem;
    }

    .metric-item {
        display: flex;
        align-items: center;
        gap: 2rem;
    }

    .metric-circle {
        width: 120px;
        height: 120px;
    }

    .circular-chart {
        display: block;
        margin: 10px auto;
        max-width: 80%;
        max-height: 250px;
    }

    .circle-bg {
        fill: none;
        stroke: var(--border-light);
        stroke-width: 3.8;
    }

    .circle {
        fill: none;
        stroke-width: 2.8;
        stroke-linecap: round;
        animation: progress 1s ease-in-out forwards;
        stroke: url(#gradient);
    }

    .percentage {
        fill: var(--text-primary);
        font-family: sans-serif;
        font-size: 0.5em;
        text-anchor: middle;
        font-weight: bold;
    }

    .metric-content h4 {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 0.5rem;
    }

    .metric-content p {
        color: var(--text-secondary);
        font-size: 0.875rem;
    }

    .metric-stats {
        display: flex;
        gap: 2rem;
        margin-left: auto;
    }

    .metric-stat {
        text-align: center;
    }

    .metric-stat .stat-number {
        display: block;
        font-size: 2rem;
        font-weight: 700;
        color: var(--primary-color);
        margin-bottom: 0.25rem;
    }

    .metric-stat .stat-label {
        font-size: 0.875rem;
        color: var(--text-secondary);
    }

    @keyframes progress {
        0% {
            stroke-dasharray: 0 100;
        }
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
    }

    /* Zoom Classes Styles */
    .zoom-classes-section {
        margin-bottom: 3rem;
    }

    .zoom-classes-section h2 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 1.5rem;
    }

    .zoom-classes-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 1.5rem;
    }

    .zoom-class-card {
        background: var(--bg-primary);
        border: 2px solid var(--border-color);
        border-radius: var(--radius-lg);
        padding: 1.5rem;
        transition: var(--transition);
        box-shadow: var(--shadow-sm);
        position: relative;
        overflow: hidden;
    }

    .zoom-class-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-lg);
    }

    .zoom-class-card.live {
        border-color: #ef4444;
        background: linear-gradient(135deg, #fef2f2 0%, #ffffff 100%);
    }

    .zoom-class-card.soon {
        border-color: #f59e0b;
        background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%);
    }

    .class-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }

    .class-course {
        font-size: 0.875rem;
        color: var(--text-secondary);
        font-weight: 500;
    }

    .live-badge {
        background: #ef4444;
        color: white;
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        animation: pulse 2s infinite;
    }

    .soon-badge {
        background: #f59e0b;
        color: white;
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.7; }
    }

    .zoom-class-card h4 {
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.75rem;
        line-height: 1.4;
    }

    .class-description {
        color: var(--text-secondary);
        font-size: 0.875rem;
        margin-bottom: 1rem;
        line-height: 1.5;
    }

    .class-details {
        display: flex;
        gap: 1.5rem;
        margin-bottom: 1.5rem;
        font-size: 0.875rem;
        color: var(--text-secondary);
    }

    .class-time, .class-duration {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .class-join-btn {
        width: 100%;
        justify-content: center;
        font-weight: 600;
        background: var(--primary-color);
        color: white;
        border: none;
    }

    .class-join-btn.live {
        background: #ef4444;
        animation: pulse 2s infinite;
    }

    .class-join-btn:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    /* Service Cards Styles */
    .services-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .service-card {
        background: var(--bg-primary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        padding: 1.5rem;
        transition: var(--transition);
        box-shadow: var(--shadow-sm);
    }

    .service-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-lg);
    }

    .service-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
        gap: 1rem;
    }

    .service-header h4 {
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--text-primary);
        margin: 0;
        flex: 1;
    }

    .service-content {
        margin-bottom: 1.5rem;
    }

    .service-content p {
        color: var(--text-secondary);
        font-size: 0.875rem;
        line-height: 1.5;
        margin-bottom: 1rem;
    }

    .service-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        margin-bottom: 1rem;
        font-size: 0.875rem;
    }

    .meta-item {
        color: var(--text-secondary);
    }

    .service-progress {
        margin-bottom: 1rem;
    }

    .service-progress .progress-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
        font-size: 0.875rem;
        font-weight: 500;
    }

    .service-actions {
        display: flex;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .service-actions .btn {
        flex: 1;
        min-width: 120px;
        font-size: 0.875rem;
        padding: 0.5rem 1rem;
    }

    .service-status-badges {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
        align-items: flex-end;
    }

    .payment-badge {
        padding: 0.25rem 0.5rem;
        border-radius: var(--radius-sm);
        font-size: 0.7rem;
        font-weight: 600;
    }

    .payment-paid {
        background: rgba(16, 185, 129, 0.1);
        color: var(--success-color);
        border: 1px solid rgba(16, 185, 129, 0.2);
    }

    .payment-pending {
        background: rgba(245, 158, 11, 0.1);
        color: var(--warning-color);
        border: 1px solid rgba(245, 158, 11, 0.2);
    }

    @media (max-width: 768px) {
        .services-grid {
            grid-template-columns: 1fr;
        }
        
        .service-header {
            flex-direction: column;
            align-items: stretch;
        }
        
        .service-actions {
            flex-direction: column;
        }
        
        .zoom-classes-grid {
            grid-template-columns: 1fr;
        }

        .class-details {
            flex-direction: column;
            gap: 0.75rem;
        }

        .welcome-hero {
            flex-direction: column;
            text-align: center;
            gap: 2rem;
        }

        .welcome-actions {
            width: 100%;
            flex-direction: column;
        }

        .quick-actions-grid {
            grid-template-columns: 1fr;
        }

        .progress-metrics {
            flex-direction: column;
            gap: 2rem;
        }

        .metric-item {
            flex-direction: column;
            text-align: center;
        }

        .metric-stats {
            margin-left: 0;
            justify-content: center;
        }

        .course-stats {
            flex-direction: column;
            gap: 0.5rem;
        }

        .stat-item {
            flex-direction: row;
            justify-content: space-between;
        }
    }
    </style>
</body>
</html>