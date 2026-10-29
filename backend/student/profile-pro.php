<?php
require_once __DIR__ . '/../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
require_once '../includes/auth.php';
require_once '../config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$message = '';
$error = '';

// Handle profile update with CSRF protection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security error: Invalid token';
    } else {
        $full_name = sanitizeInput($_POST['full_name']);
        $email = sanitizeInput($_POST['email']);
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $address = sanitizeInput($_POST['address'] ?? '');
        $bio = sanitizeInput($_POST['bio'] ?? '');
        
        if (empty($full_name) || empty($email)) {
            $error = 'Full name and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            try {
                // Check if email exists for other users
                $query = "SELECT id FROM users WHERE email = ? AND id != ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$email, $_SESSION['user_id']]);
                
                if ($stmt->fetch()) {
                    $error = 'Email already exists for another user.';
                } else {
                    // Update user profile
                    $query = "UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, bio = ?, updated_at = NOW() WHERE id = ?";
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$full_name, $email, $phone, $address, $bio, $_SESSION['user_id']]);
                    
                    $_SESSION['full_name'] = $full_name;
                    $message = 'Profile updated successfully!';
                }
            } catch (PDOException $e) {
                $error = 'Error updating profile. Please try again.';
            }
        }
    }
}

// Get user data
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get comprehensive user statistics
$stats = [];
try {
    // Course statistics
    $query = "SELECT 
                COUNT(*) as total_courses,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_courses,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_courses,
                AVG(progress_percentage) as avg_progress,
                MAX(enrollment_date) as latest_enrollment
              FROM enrollments WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $course_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Service statistics
    $query = "SELECT COUNT(*) as total_services FROM service_requests WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $service_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Order statistics
    $query = "SELECT 
                COUNT(*) as total_orders, 
                SUM(CASE WHEN payment_status = 'paid' THEN amount ELSE 0 END) as total_spent,
                MAX(order_date) as latest_order
              FROM orders WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $order_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Certificate count
    $query = "SELECT COUNT(*) as total_certificates FROM enrollments WHERE user_id = ? AND status = 'completed' AND certificate_issued = 1";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $cert_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stats = array_merge($course_stats, $service_stats, $order_stats, $cert_stats);
    
    // Calculate learning streak (days with activity)
    $query = "SELECT COUNT(DISTINCT DATE(last_accessed)) as learning_days 
              FROM enrollments 
              WHERE user_id = ? AND last_accessed >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $streak_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['learning_streak'] = $streak_stats['learning_days'] ?? 0;
    
} catch (PDOException $e) {
    $stats = [
        'total_courses' => 0, 'completed_courses' => 0, 'active_courses' => 0,
        'avg_progress' => 0, 'total_services' => 0, 'total_orders' => 0, 
        'total_spent' => 0, 'total_certificates' => 0, 'learning_streak' => 0
    ];
}

// Recent activity
$recent_activity = [];
try {
    $query = "SELECT 'course' as type, c.title as item_name, e.last_accessed as activity_date
              FROM enrollments e 
              JOIN courses c ON e.course_id = c.id 
              WHERE e.user_id = ? AND e.last_accessed IS NOT NULL
              UNION ALL
              SELECT 'order' as type, 
                     CASE WHEN o.course_id IS NOT NULL THEN c.title ELSE 'Service Request' END as item_name,
                     o.order_date as activity_date
              FROM orders o 
              LEFT JOIN courses c ON o.course_id = c.id
              WHERE o.user_id = ?
              ORDER BY activity_date DESC LIMIT 5";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    $recent_activity = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recent_activity = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - GIRA E-Learning</title>
    <link rel="stylesheet" href="../assets/css/student-portal-pro.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" onclick="toggleSidebar()">☰</button>
    
    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3>Student Portal</h3>
                <p><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard-pro.php">📊 Dashboard</a></li>
                <li><a href="my-courses-pro.php">📚 My Courses</a></li>
                <li><a href="my-services-pro.php">🛠️ My Services</a></li>
                <li><a href="certificates-pro.php">🏆 Certificates</a></li>
                <li><a href="orders-pro.php">📋 Orders</a></li>
                <li><a href="shared-resources.php">📁 Shared Resources</a></li>
                <li><a href="chat.php">💬 Chat with Admin</a></li>
                <li><a href="profile-pro.php" class="active">👤 Profile</a></li>
                <li><a href="../courses.php">🔍 Browse Courses</a></li>
                <li><a href="../logout.php">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1>My Profile</h1>
            </div>
            
            <?php if ($message): ?>
            <div class="alert alert-success fade-in"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-error fade-in"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <div class="profile-layout">
                <!-- Profile Overview Card -->
                <div class="profile-overview-card">
                    <div class="profile-header">
                        <div class="profile-avatar">
                            <div class="avatar-circle">
                                <?php echo strtoupper(substr($user['full_name'], 0, 2)); ?>
                            </div>
                            <div class="avatar-status online"></div>
                        </div>
                        
                        <div class="profile-info">
                            <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
                            <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>
                            <div class="profile-meta">
                                <span class="meta-item">
                                    <span class="meta-icon">📅</span>
                                    Member since <?php echo date('M Y', strtotime($user['created_at'])); ?>
                                </span>
                                <span class="meta-item">
                                    <span class="meta-icon">🔥</span>
                                    <?php echo $stats['learning_streak']; ?> day learning streak
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Stats -->
                    <div class="quick-stats">
                        <div class="quick-stat">
                            <div class="stat-value"><?php echo $stats['total_courses']; ?></div>
                            <div class="stat-label">Courses</div>
                        </div>
                        <div class="quick-stat">
                            <div class="stat-value"><?php echo $stats['total_certificates']; ?></div>
                            <div class="stat-label">Certificates</div>
                        </div>
                        <div class="quick-stat">
                            <div class="stat-value"><?php echo round($stats['avg_progress'] ?? 0); ?>%</div>
                            <div class="stat-label">Avg Progress</div>
                        </div>
                        <div class="quick-stat">
                            <div class="stat-value">RWF <?php echo number_format($stats['total_spent'] ?? 0); ?></div>
                            <div class="stat-label">Invested</div>
                        </div>
                    </div>
                </div>
                
                <!-- Main Profile Content -->
                <div class="profile-main-content">
                    <!-- Personal Information Form -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Personal Information</h3>
                            <p>Update your personal details and contact information</p>
                        </div>
                        
                        <form method="POST" class="profile-form" id="profileForm">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="full_name">Full Name *</label>
                                    <input type="text" id="full_name" name="full_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email">Email Address *</label>
                                    <input type="email" id="email" name="email" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="phone">Phone Number</label>
                                    <input type="tel" id="phone" name="phone" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                           placeholder="+250 XXX XXX XXX">
                                </div>
                                
                                <div class="form-group">
                                    <label for="address">Address</label>
                                    <input type="text" id="address" name="address" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>"
                                           placeholder="City, Country">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="bio">About Me</label>
                                <textarea id="bio" name="bio" class="form-control" rows="4" 
                                          placeholder="Tell us about yourself, your interests, and learning goals..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary" id="saveBtn">
                                    <span>💾</span> Save Changes
                                </button>
                                <button type="button" class="btn btn-outline" onclick="resetForm()">
                                    <span>🔄</span> Reset
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Learning Statistics -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Learning Analytics</h3>
                            <p>Track your learning progress and achievements</p>
                        </div>
                        
                        <div class="analytics-grid">
                            <div class="analytics-card">
                                <div class="analytics-icon">📚</div>
                                <div class="analytics-content">
                                    <div class="analytics-number"><?php echo $stats['total_courses']; ?></div>
                                    <div class="analytics-label">Total Courses</div>
                                    <div class="analytics-detail">
                                        <?php echo $stats['active_courses']; ?> active, <?php echo $stats['completed_courses']; ?> completed
                                    </div>
                                </div>
                            </div>
                            
                            <div class="analytics-card">
                                <div class="analytics-icon">🏆</div>
                                <div class="analytics-content">
                                    <div class="analytics-number"><?php echo $stats['total_certificates']; ?></div>
                                    <div class="analytics-label">Certificates Earned</div>
                                    <div class="analytics-detail">Professional achievements</div>
                                </div>
                            </div>
                            
                            <div class="analytics-card">
                                <div class="analytics-icon">🛠️</div>
                                <div class="analytics-content">
                                    <div class="analytics-number"><?php echo $stats['total_services']; ?></div>
                                    <div class="analytics-label">Services Requested</div>
                                    <div class="analytics-detail">Expert consultations</div>
                                </div>
                            </div>
                            
                            <div class="analytics-card">
                                <div class="analytics-icon">💰</div>
                                <div class="analytics-content">
                                    <div class="analytics-number">RWF <?php echo number_format($stats['total_spent'] ?? 0); ?></div>
                                    <div class="analytics-label">Learning Investment</div>
                                    <div class="analytics-detail">Total spent on education</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Activity -->
                    <?php if (!empty($recent_activity)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h3>Recent Activity</h3>
                            <p>Your latest learning activities</p>
                        </div>
                        
                        <div class="activity-list">
                            <?php foreach ($recent_activity as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <?php echo $activity['type'] === 'course' ? '📚' : '🛒'; ?>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">
                                        <?php if ($activity['type'] === 'course'): ?>
                                        Accessed course: <?php echo htmlspecialchars($activity['item_name']); ?>
                                        <?php else: ?>
                                        Placed order: <?php echo htmlspecialchars($activity['item_name']); ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="activity-date">
                                        <?php echo date('M j, Y g:i A', strtotime($activity['activity_date'])); ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Sidebar Actions -->
                <div class="profile-sidebar">
                    <!-- Quick Actions -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Quick Actions</h3>
                        </div>
                        
                        <div class="action-buttons">
                            <a href="../courses.php" class="action-btn">
                                <span class="action-icon">🔍</span>
                                <div class="action-content">
                                    <div class="action-title">Browse Courses</div>
                                    <div class="action-desc">Discover new learning opportunities</div>
                                </div>
                            </a>
                            
                            <a href="../services.php" class="action-btn">
                                <span class="action-icon">🛠️</span>
                                <div class="action-content">
                                    <div class="action-title">Request Service</div>
                                    <div class="action-desc">Get expert consultation</div>
                                </div>
                            </a>
                            
                            <a href="certificates-pro.php" class="action-btn">
                                <span class="action-icon">🏆</span>
                                <div class="action-content">
                                    <div class="action-title">View Certificates</div>
                                    <div class="action-desc">Download your achievements</div>
                                </div>
                            </a>
                            
                            <a href="orders-pro.php" class="action-btn">
                                <span class="action-icon">📋</span>
                                <div class="action-content">
                                    <div class="action-title">Order History</div>
                                    <div class="action-desc">Track your purchases</div>
                                </div>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Account Security -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Account Security</h3>
                        </div>
                        
                        <div class="security-info">
                            <div class="security-item">
                                <span class="security-icon">🔒</span>
                                <div class="security-content">
                                    <div class="security-title">Password</div>
                                    <div class="security-desc">Last updated: Never</div>
                                </div>
                                <button class="btn btn-outline btn-sm">Change</button>
                            </div>
                            
                            <div class="security-item">
                                <span class="security-icon">📧</span>
                                <div class="security-content">
                                    <div class="security-title">Email Verified</div>
                                    <div class="security-desc">Your email is verified</div>
                                </div>
                                <span class="status-badge status-active">✓</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('active');
    }
    
    function resetForm() {
        if (confirm('Are you sure you want to reset all changes?')) {
            document.getElementById('profileForm').reset();
        }
    }
    
    // Form validation and submission
    document.getElementById('profileForm').addEventListener('submit', function(e) {
        const saveBtn = document.getElementById('saveBtn');
        saveBtn.innerHTML = '<span class="spinner"></span> Saving...';
        saveBtn.disabled = true;
    });
    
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
    
    // Auto-save draft (optional enhancement)
    let saveTimeout;
    document.querySelectorAll('.form-control').forEach(input => {
        input.addEventListener('input', function() {
            clearTimeout(saveTimeout);
            saveTimeout = setTimeout(() => {
                // Could implement auto-save draft functionality here
                console.log('Auto-saving draft...');
            }, 2000);
        });
    });
    </script>

    <style>
    /* Additional styles for profile page */
    .profile-layout {
        display: grid;
        grid-template-columns: 1fr 2fr 1fr;
        gap: 2rem;
        align-items: start;
    }

    .profile-overview-card {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        color: white;
        border-radius: var(--radius-lg);
        padding: 2rem;
        box-shadow: var(--shadow-xl);
        position: sticky;
        top: 2rem;
    }

    .profile-header {
        text-align: center;
        margin-bottom: 2rem;
    }

    .profile-avatar {
        position: relative;
        display: inline-block;
        margin-bottom: 1rem;
    }

    .avatar-circle {
        width: 80px;
        height: 80px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        font-weight: 700;
        border: 4px solid rgba(255, 255, 255, 0.3);
    }

    .avatar-status {
        position: absolute;
        bottom: 5px;
        right: 5px;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        border: 3px solid white;
    }

    .avatar-status.online {
        background: #10b981;
    }

    .profile-info h2 {
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }

    .profile-email {
        opacity: 0.9;
        margin-bottom: 1rem;
    }

    .profile-meta {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        font-size: 0.875rem;
    }

    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        opacity: 0.9;
    }

    .quick-stats {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }

    .quick-stat {
        text-align: center;
        padding: 1rem;
        background: rgba(255, 255, 255, 0.1);
        border-radius: var(--radius-md);
    }

    .stat-value {
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 0.25rem;
    }

    .stat-label {
        font-size: 0.75rem;
        opacity: 0.8;
    }

    .profile-main-content {
        display: flex;
        flex-direction: column;
        gap: 2rem;
    }

    .card-header {
        margin-bottom: 2rem;
    }

    .card-header h3 {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 0.5rem;
    }

    .card-header p {
        color: var(--text-secondary);
        font-size: 0.875rem;
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .form-actions {
        display: flex;
        gap: 1rem;
        padding-top: 1rem;
        border-top: 1px solid var(--border-light);
    }

    .analytics-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
    }

    .analytics-card {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1.5rem;
        background: var(--bg-secondary);
        border-radius: var(--radius-lg);
        border: 1px solid var(--border-light);
    }

    .analytics-icon {
        font-size: 2rem;
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--bg-primary);
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-sm);
    }

    .analytics-number {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 0.25rem;
    }

    .analytics-label {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--text-secondary);
        margin-bottom: 0.25rem;
    }

    .analytics-detail {
        font-size: 0.75rem;
        color: var(--text-light);
    }

    .activity-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .activity-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background: var(--bg-secondary);
        border-radius: var(--radius-md);
        border: 1px solid var(--border-light);
    }

    .activity-icon {
        font-size: 1.5rem;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--bg-primary);
        border-radius: var(--radius-sm);
    }

    .activity-title {
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.25rem;
    }

    .activity-date {
        font-size: 0.75rem;
        color: var(--text-light);
    }

    .profile-sidebar {
        display: flex;
        flex-direction: column;
        gap: 2rem;
        position: sticky;
        top: 2rem;
    }

    .action-buttons {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .action-btn {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background: var(--bg-secondary);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-md);
        text-decoration: none;
        color: var(--text-primary);
        transition: var(--transition);
    }

    .action-btn:hover {
        background: var(--bg-primary);
        box-shadow: var(--shadow-md);
        transform: translateY(-2px);
    }

    .action-icon {
        font-size: 1.25rem;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--bg-primary);
        border-radius: var(--radius-sm);
        box-shadow: var(--shadow-sm);
    }

    .action-title {
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .action-desc {
        font-size: 0.75rem;
        color: var(--text-secondary);
    }

    .security-info {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .security-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background: var(--bg-secondary);
        border-radius: var(--radius-md);
        border: 1px solid var(--border-light);
    }

    .security-icon {
        font-size: 1.25rem;
    }

    .security-content {
        flex: 1;
    }

    .security-title {
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .security-desc {
        font-size: 0.75rem;
        color: var(--text-secondary);
    }

    @media (max-width: 1200px) {
        .profile-layout {
            grid-template-columns: 1fr 2fr;
        }
        
        .profile-sidebar {
            grid-column: 1 / -1;
            grid-row: 1;
        }
    }

    @media (max-width: 768px) {
        .profile-layout {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .form-grid {
            grid-template-columns: 1fr;
        }

        .analytics-grid {
            grid-template-columns: 1fr;
        }

        .quick-stats {
            grid-template-columns: 1fr 1fr;
        }

        .form-actions {
            flex-direction: column;
        }
    }
    </style>
</body>
</html>