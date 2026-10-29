<?php
// Redirect to professional version
header('Location: profile-pro.php');
exit();

// OLD CODE BELOW - KEPT FOR REFERENCE
/*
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

$message = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    
    if (empty($full_name) || empty($email)) {
        $error = 'Full name and email are required.';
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
                $query = "UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, bio = ? WHERE id = ?";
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

// Get user data
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get user statistics
$stats = [];
try {
    // Course stats
    $query = "SELECT COUNT(*) as total_courses, 
                     SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_courses
              FROM enrollments WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $course_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Service stats
    $query = "SELECT COUNT(*) as total_services FROM service_requests WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $service_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Order stats
    $query = "SELECT COUNT(*) as total_orders, SUM(amount) as total_spent FROM orders WHERE user_id = ? AND payment_status = 'paid'";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $order_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stats = array_merge($course_stats, $service_stats, $order_stats);
} catch (PDOException $e) {
    $stats = ['total_courses' => 0, 'completed_courses' => 0, 'total_services' => 0, 'total_orders' => 0, 'total_spent' => 0];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - GIRA E-Learning</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" onclick="toggleSidebar()">
        ☰
    </button>
    
    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3>Student Portal</h3>
                <p><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="my-courses.php">My Courses</a></li>
                <li><a href="my-services.php">My Services</a></li>
                <li><a href="certificates.php">Certificates</a></li>
                <li><a href="orders.php">Orders</a></li>
                <li><a href="profile.php" class="active">Profile</a></li>
                <li><a href="../courses.php">Browse Courses</a></li>
                <li><a href="../services.php">Browse Services</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1>My Profile</h1>
            </div>
            
            <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <div class="profile-grid">
                <!-- Profile Form -->
                <div class="profile-form-section">
                    <div class="dashboard-section">
                        <div class="section-header">
                            <h2>Personal Information</h2>
                        </div>
                        
                        <form method="POST" class="profile-form">
                            <div class="form-row">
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
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="phone">Phone Number</label>
                                    <input type="tel" id="phone" name="phone" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="address">Address</label>
                                    <input type="text" id="address" name="address" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="bio">Bio</label>
                                <textarea id="bio" name="bio" class="form-control" rows="4" 
                                          placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Update Profile</button>
                                <button type="button" class="btn btn-outline" onclick="resetForm()">Reset</button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Profile Stats -->
                <div class="profile-stats-section">
                    <!-- User Card -->
                    <div class="user-card">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($user['full_name'], 0, 2)); ?>
                        </div>
                        <div class="user-info">
                            <h3><?php echo htmlspecialchars($user['full_name']); ?></h3>
                            <p><?php echo htmlspecialchars($user['email']); ?></p>
                            <div class="user-meta">
                                <span>Member since <?php echo date('M Y', strtotime($user['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Statistics -->
                    <div class="profile-stats">
                        <h3>My Statistics</h3>
                        
                        <div class="stat-item">
                            <div class="stat-icon">📚</div>
                            <div class="stat-details">
                                <div class="stat-number"><?php echo $stats['total_courses'] ?? 0; ?></div>
                                <div class="stat-label">Courses Enrolled</div>
                            </div>
                        </div>
                        
                        <div class="stat-item">
                            <div class="stat-icon">✅</div>
                            <div class="stat-details">
                                <div class="stat-number"><?php echo $stats['completed_courses'] ?? 0; ?></div>
                                <div class="stat-label">Courses Completed</div>
                            </div>
                        </div>
                        
                        <div class="stat-item">
                            <div class="stat-icon">🛠️</div>
                            <div class="stat-details">
                                <div class="stat-number"><?php echo $stats['total_services'] ?? 0; ?></div>
                                <div class="stat-label">Services Requested</div>
                            </div>
                        </div>
                        
                        <div class="stat-item">
                            <div class="stat-icon">💰</div>
                            <div class="stat-details">
                                <div class="stat-number">RWF <?php echo number_format($stats['total_spent'] ?? 0); ?></div>
                                <div class="stat-label">Total Invested</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="quick-actions">
                        <h3>Quick Actions</h3>
                        <div class="action-buttons">
                            <a href="../courses.php" class="action-btn">
                                <span class="action-icon">📚</span>
                                Browse Courses
                            </a>
                            <a href="../services.php" class="action-btn">
                                <span class="action-icon">🛠️</span>
                                Request Service
                            </a>
                            <a href="orders.php" class="action-btn">
                                <span class="action-icon">📋</span>
                                View Orders
                            </a>
                            <a href="certificates.php" class="action-btn">
                                <span class="action-icon">🏆</span>
                                My Certificates
                            </a>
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
            location.reload();
        }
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
</body>
</html>
*/
