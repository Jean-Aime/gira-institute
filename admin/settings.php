<?php
require_once '../includes/session.php';
require_once '../config/database.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
checkAdmin();


$database = new Database();
$conn = $database->getConnection();

$message = '';
$error = '';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        
        if (empty($full_name) || empty($email)) {
            $error = 'Full name and email are required.';
        } else {
            $query = "UPDATE users SET full_name = ?, email = ? WHERE id = ?";
            $stmt = $conn->prepare($query);
            
            if ($stmt->execute([$full_name, $email, $_SESSION['user_id']])) {
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;
                $message = 'Profile updated successfully!';
            } else {
                $error = 'Failed to update profile.';
            }
        }
    }
    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'All password fields are required.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New passwords do not match.';
        } elseif (strlen($new_password) < 6) {
            $error = 'New password must be at least 6 characters long.';
        } else {
            $query = "SELECT password FROM users WHERE id = ?";
            $stmt = $conn->prepare($query);
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (password_verify($current_password, $user['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $query = "UPDATE users SET password = ? WHERE id = ?";
                $stmt = $conn->prepare($query);
                
                if ($stmt->execute([$hashed_password, $_SESSION['user_id']])) {
                    $message = 'Password changed successfully!';
                } else {
                    $error = 'Failed to change password.';
                }
            } else {
                $error = 'Current password is incorrect.';
            }
        }
    }
}

// Get current user data
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get system statistics
$stats = [];

// Total users
$query = "SELECT COUNT(*) as count FROM users WHERE user_type = 'client'";
$stmt = $conn->prepare($query);
$stmt->execute();
$stats['users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total courses
$query = "SELECT COUNT(*) as count FROM courses";
$stmt = $conn->prepare($query);
$stmt->execute();
$stats['courses'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total enrollments
$query = "SELECT COUNT(*) as count FROM enrollments";
$stmt = $conn->prepare($query);
$stmt->execute();
$stats['enrollments'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total revenue
$query = "SELECT SUM(amount) as total FROM orders";
$stmt = $conn->prepare($query);
$stmt->execute();
$stats['revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <h1 style="color: #1e40af; margin-bottom: 2rem;">Settings</h1>

            <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
                <!-- Settings Forms -->
                <div>
                    <!-- Profile Settings -->
                    <div class="card" style="margin-bottom: 2rem;">
                        <h2 style="color: #1e40af; margin-bottom: 2rem;">Profile Settings</h2>
                        
                        <form method="POST">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem;">
                                <div class="form-group">
                                    <label for="full_name">Full Name</label>
                                    <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email">Email Address</label>
                                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                                </div>
                            </div>
                            
                            <button type="submit" name="update_profile" class="btn">Update Profile</button>
                        </form>
                    </div>

                    <!-- Password Settings -->
                    <div class="card" style="margin-bottom: 2rem;">
                        <h2 style="color: #1e40af; margin-bottom: 2rem;">Change Password</h2>
                        
                        <form method="POST">
                            <div class="form-group" style="margin-bottom: 1rem;">
                                <label for="current_password">Current Password</label>
                                <input type="password" id="current_password" name="current_password" required>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem;">
                                <div class="form-group">
                                    <label for="new_password">New Password</label>
                                    <input type="password" id="new_password" name="new_password" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password</label>
                                    <input type="password" id="confirm_password" name="confirm_password" required>
                                </div>
                            </div>
                            
                            <button type="submit" name="change_password" class="btn btn-outline">Change Password</button>
                        </form>
                    </div>

                    <!-- System Information -->
                    <div class="card">
                        <h2 style="color: #1e40af; margin-bottom: 2rem;">System Information</h2>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                            <div>
                                <h4 style="margin-bottom: 1rem; color: #374151;">Platform Details</h4>
                                <div style="space-y: 0.5rem;">
                                    <div style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #f3f4f6;">
                                        <span>Platform Name:</span>
                                        <strong>GIRA E-Learning</strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #f3f4f6;">
                                        <span>Version:</span>
                                        <strong>1.0.0</strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #f3f4f6;">
                                        <span>PHP Version:</span>
                                        <strong><?php echo phpversion(); ?></strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; padding: 0.5rem 0;">
                                        <span>Server Time:</span>
                                        <strong><?php echo date('Y-m-d H:i:s'); ?></strong>
                                    </div>
                                </div>
                            </div>
                            
                            <div>
                                <h4 style="margin-bottom: 1rem; color: #374151;">Database Statistics</h4>
                                <div style="space-y: 0.5rem;">
                                    <div style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #f3f4f6;">
                                        <span>Total Users:</span>
                                        <strong><?php echo $stats['users']; ?></strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #f3f4f6;">
                                        <span>Total Courses:</span>
                                        <strong><?php echo $stats['courses']; ?></strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #f3f4f6;">
                                        <span>Total Enrollments:</span>
                                        <strong><?php echo $stats['enrollments']; ?></strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; padding: 0.5rem 0;">
                                        <span>Total Revenue:</span>
                                        <strong>$<?php echo number_format($stats['revenue'], 2); ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Admin Profile -->
                <div>
                    <div class="card" style="text-align: center;">
                        <div style="width: 100px; height: 100px; background: linear-gradient(135deg, #1e40af 0%, #059669 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem auto; color: white; font-size: 2rem; font-weight: bold;">
                            <?php echo strtoupper(substr($user['full_name'] ?? 'A', 0, 2)); ?>
                        </div>
                        <h3 style="margin-bottom: 0.5rem; color: #1e40af;"><?php echo htmlspecialchars($user['full_name'] ?? 'Admin'); ?></h3>
                        <p style="color: #666; margin-bottom: 1rem;"><?php echo htmlspecialchars($user['email'] ?? ''); ?></p>
                        <p style="color: #999; font-size: 0.9rem; margin-bottom: 2rem;">
                            Administrator since <?php echo date('F Y', strtotime($user['created_at'])); ?>
                        </p>
                        
                        <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px;">
                            <h4 style="margin-bottom: 1rem; color: #1e40af;">Quick Actions</h4>
                            <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                                <a href="courses.php" class="btn btn-outline" style="width: 100%;">Manage Courses</a>
                                <a href="students.php" class="btn btn-outline" style="width: 100%;">View Students</a>
                                <a href="orders.php" class="btn btn-outline" style="width: 100%;">Check Orders</a>
                                <a href="analytics.php" class="btn btn-outline" style="width: 100%;">View Analytics</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    // Auto-hide alerts
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);

    // Form validation
    document.querySelector('form').addEventListener('submit', function(e) {
        const newPassword = document.getElementById('new_password');
        const confirmPassword = document.getElementById('confirm_password');
        
        if (newPassword && confirmPassword) {
            if (newPassword.value !== confirmPassword.value) {
                e.preventDefault();
                alert('New passwords do not match!');
                return false;
            }
            
            if (newPassword.value.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
        }
    });
    </script>
</body>
</html>