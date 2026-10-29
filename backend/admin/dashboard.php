<?php
require_once '../includes/session.php';
require_once '../config/database.php';
require_once '../includes/manager_permissions.php';

checkAdminOrManager();

$database = new Database();
$conn = $database->getConnection();

// Check if admin (full access)
$isAdmin = ($_SESSION['role'] === 'admin');

// Get statistics based on permissions
$stats = [];

// Courses - if has permission
if ($isAdmin || hasPermission('manage_courses')) {
    $query = "SELECT COUNT(*) as count FROM courses WHERE is_active = 1";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $stats['courses'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

// Students - Admin only
if ($isAdmin) {
    $query = "SELECT COUNT(*) as count FROM users WHERE user_type = 'client' AND is_approved = 1";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $stats['students'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

// Orders/Revenue - if has permission
if ($isAdmin || hasPermission('manage_orders')) {
    $query = "SELECT COUNT(*) as count FROM enrollments WHERE status = 'active'";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $stats['enrollments'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $query = "SELECT SUM(amount) as total FROM orders WHERE payment_status = 'paid'";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $stats['revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
}

// Services - if has permission
if ($isAdmin || hasPermission('manage_services')) {
    try {
        $query = "SELECT COUNT(*) as total_requests,
                         SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
                         SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_requests
                  FROM service_requests";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $service_stats = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats = array_merge($stats, $service_stats);
    } catch (PDOException $e) {
        $stats['total_requests'] = 0;
        $stats['pending_requests'] = 0;
        $stats['completed_requests'] = 0;
    }
}

// Videos - if has permission
if ($isAdmin || hasPermission('manage_videos')) {
    $query = "SELECT COUNT(*) as count FROM hero_videos WHERE is_active = 1";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $stats['videos'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

// Banners - if has permission
if ($isAdmin || hasPermission('manage_banners')) {
    $query = "SELECT COUNT(*) as count FROM advertisement_banners WHERE is_active = 1";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $stats['banners'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

// Publications - if has permission
if ($isAdmin || hasPermission('manage_publications')) {
    try {
        $query = "SELECT COUNT(*) as count FROM publications WHERE is_published = 1";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $stats['publications'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    } catch (PDOException $e) {
        $stats['publications'] = 0;
    }
}

// Contact Messages - Admin only
if ($isAdmin) {
    try {
        $query = "SELECT COUNT(*) as total_messages, 
                         SUM(CASE WHEN status = 'unread' THEN 1 ELSE 0 END) as unread_messages
                  FROM contact_messages";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $contact_stats = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats['total_messages'] = $contact_stats['total_messages'] ?? 0;
        $stats['unread_messages'] = $contact_stats['unread_messages'] ?? 0;
    } catch (PDOException $e) {
        $stats['total_messages'] = 0;
        $stats['unread_messages'] = 0;
    }
}

// Recent activities - only if has course permission
$recent_activities = [];
if ($isAdmin || hasPermission('manage_courses')) {
    $query = "SELECT 'enrollment' as type, e.enrollment_date as date, u.full_name, c.title as course_title
              FROM enrollments e 
              JOIN users u ON e.user_id = u.id 
              JOIN courses c ON e.course_id = c.id 
              ORDER BY e.enrollment_date DESC LIMIT 5";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Top courses - only if has course permission
$top_courses = [];
if ($isAdmin || hasPermission('manage_courses')) {
    $query = "SELECT c.title, c.price, COUNT(e.id) as enrollment_count, SUM(o.amount) as revenue
              FROM courses c 
              LEFT JOIN enrollments e ON c.id = e.course_id
              LEFT JOIN orders o ON c.id = o.course_id AND o.payment_status = 'paid'
              WHERE c.is_active = 1
              GROUP BY c.id 
              ORDER BY enrollment_count DESC 
              LIMIT 5";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $top_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - GIRA Learning</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div class="admin-header">
                <h1 class="admin-title">Dashboard Overview</h1>
                <div class="admin-dropdown">
                    <button onclick="toggleDropdown()" class="admin-profile-btn">
                        <div class="admin-avatar">
                            <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'A', 0, 1)); ?>
                        </div>
                    </button>
                    <div id="dropdown" class="admin-dropdown-menu">
                        <a href="profile.php" class="admin-dropdown-item">👤 Profile</a>
                        <a href="settings.php" class="admin-dropdown-item">⚙️ Settings</a>
                        <a href="../logout.php" class="admin-dropdown-item logout">🚪 Logout</a>
                    </div>
                </div>
            </div>
            
            <!-- Statistics Cards - Permission Based -->
            <div class="dashboard-stats-grid">
                <?php if (isset($stats['courses'])): ?>
                <div class="stat-card stat-primary">
                    <div class="stat-icon">📚</div>
                    <div class="stat-content">
                        <h3>Total Courses</h3>
                        <div class="stat-number"><?php echo $stats['courses']; ?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (isset($stats['students'])): ?>
                <div class="stat-card stat-success">
                    <div class="stat-icon">👥</div>
                    <div class="stat-content">
                        <h3>Total Students</h3>
                        <div class="stat-number"><?php echo $stats['students']; ?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (isset($stats['total_requests'])): ?>
                <div class="stat-card stat-info">
                    <div class="stat-icon">🛠️</div>
                    <div class="stat-content">
                        <h3>Service Requests</h3>
                        <div class="stat-number"><?php echo $stats['total_requests']; ?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (isset($stats['revenue'])): ?>
                <div class="stat-card stat-warning">
                    <div class="stat-icon">💰</div>
                    <div class="stat-content">
                        <h3>Total Revenue</h3>
                        <div class="stat-number">RWF <?php echo number_format($stats['revenue']); ?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (isset($stats['videos'])): ?>
                <div class="stat-card stat-primary">
                    <div class="stat-icon">🎥</div>
                    <div class="stat-content">
                        <h3>Total Videos</h3>
                        <div class="stat-number"><?php echo $stats['videos']; ?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (isset($stats['banners'])): ?>
                <div class="stat-card stat-success">
                    <div class="stat-icon">🖼️</div>
                    <div class="stat-content">
                        <h3>Active Banners</h3>
                        <div class="stat-number"><?php echo $stats['banners']; ?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (isset($stats['publications'])): ?>
                <div class="stat-card stat-info">
                    <div class="stat-icon">📰</div>
                    <div class="stat-content">
                        <h3>Publications</h3>
                        <div class="stat-number"><?php echo $stats['publications']; ?></div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (isset($stats['unread_messages'])): ?>
                <div class="stat-card <?php echo $stats['unread_messages'] > 0 ? 'stat-warning' : 'stat-success'; ?>">
                    <div class="stat-icon">📧</div>
                    <div class="stat-content">
                        <h3>Contact Messages</h3>
                        <div class="stat-number"><?php echo $stats['unread_messages']; ?> unread</div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Service Request Overview - Only if has permission -->
            <?php if (isset($stats['total_requests'])): ?>
            <div class="service-overview">
                <div class="overview-card">
                    <h3>Service Requests Overview</h3>
                    <div class="service-stats">
                        <div class="service-stat">
                            <span class="stat-number"><?php echo $stats['pending_requests']; ?></span>
                            <span class="stat-label">Pending</span>
                        </div>
                        <div class="service-stat">
                            <span class="stat-number"><?php echo $stats['completed_requests']; ?></span>
                            <span class="stat-label">Completed</span>
                        </div>
                        <div class="service-stat">
                            <span class="stat-number"><?php echo $stats['total_requests'] - $stats['pending_requests'] - $stats['completed_requests']; ?></span>
                            <span class="stat-label">In Progress</span>
                        </div>
                    </div>
                    <a href="service-requests.php" class="btn btn-primary">Manage Requests</a>
                </div>
            </div>
            <?php endif; ?>

            <div class="admin-content-grid">
                <!-- Quick Actions - Permission Based -->
                <div class="card">
                    <h2 style="margin-bottom: 2rem; color: #1c1d1f;">Quick Actions</h2>
                    <div class="admin-actions-grid">
                        <?php if ($isAdmin || hasPermission('manage_courses')): ?>
                        <a href="course-add.php" class="btn admin-action-btn">
                            📚<br>Add New Course
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($isAdmin || hasPermission('manage_categories')): ?>
                        <a href="categories.php" class="btn btn-outline admin-action-btn">
                            📂<br>Manage Categories
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($isAdmin): ?>
                        <a href="students.php" class="btn btn-outline admin-action-btn">
                            👥<br>View Students
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($isAdmin || hasPermission('manage_orders')): ?>
                        <a href="orders.php" class="btn btn-outline admin-action-btn">
                            💰<br>Manage Orders
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($isAdmin || hasPermission('manage_services')): ?>
                        <a href="services.php" class="btn btn-outline admin-action-btn">
                            🛠️<br>Manage Services
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($isAdmin): ?>
                        <a href="service-requests.php" class="btn btn-outline admin-action-btn">
                            📋<br>Service Requests
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($isAdmin || hasPermission('manage_videos')): ?>
                        <a href="videos.php" class="btn btn-outline admin-action-btn">
                            🎥<br>Manage Videos
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($isAdmin || hasPermission('manage_banners')): ?>
                        <a href="banners.php" class="btn btn-outline admin-action-btn">
                            🖼️<br>Manage Banners
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($isAdmin || hasPermission('manage_publications')): ?>
                        <a href="publications.php" class="btn btn-outline admin-action-btn">
                            📰<br>Manage Publications
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Activity - Only if has course permission -->
                <?php if (!empty($recent_activities)): ?>
                <div class="card">
                    <h3 style="margin-bottom: 1rem; color: #1c1d1f;">Recent Activity</h3>
                    <div class="admin-recent-activity">
                        <?php foreach ($recent_activities as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-name">
                                <?php echo htmlspecialchars($activity['full_name']); ?>
                            </div>
                            <div class="activity-action">
                                Enrolled in <?php echo htmlspecialchars($activity['course_title']); ?>
                            </div>
                            <div class="activity-date">
                                <?php echo date('M j, Y', strtotime($activity['date'])); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Course Performance - Only if has course permission -->
            <?php if (!empty($top_courses)): ?>
            <div class="card">
                <h2 style="margin-bottom: 2rem; color: #1c1d1f;">Top Performing Courses</h2>
                <div class="admin-table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Price</th>
                                <th>Enrollments</th>
                                <th>Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_courses as $course): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($course['title']); ?></td>
                                <td>RWF <?php echo number_format($course['price']); ?></td>
                                <td><?php echo $course['enrollment_count']; ?></td>
                                <td>RWF <?php echo number_format($course['revenue'] ?? 0); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
    function toggleDropdown() {
        const dropdown = document.getElementById('dropdown');
        dropdown.classList.toggle('show');
    }
    
    window.onclick = function(event) {
        if (!event.target.closest('.admin-dropdown')) {
            const dropdown = document.getElementById('dropdown');
            if (dropdown && dropdown.classList.contains('show')) {
                dropdown.classList.remove('show');
            }
        }
    }
    </script>
</body>
</html>