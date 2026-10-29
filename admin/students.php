<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
checkAdmin();
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

$message = '';
$error = '';

// Handle student actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['toggle_approval'])) {
        $user_id = $_POST['user_id'];
        $query = "UPDATE users SET is_approved = NOT is_approved WHERE id = ?";
        $stmt = $conn->prepare($query);
        if ($stmt->execute([$user_id])) {
            $message = 'Student status updated successfully!';
        } else {
            $error = 'Failed to update student status.';
        }
    }
    
    if (isset($_POST['delete_student'])) {
        $user_id = $_POST['user_id'];
        $query = "DELETE FROM users WHERE id = ? AND user_type = 'client'";
        $stmt = $conn->prepare($query);
        if ($stmt->execute([$user_id])) {
            $message = 'Student deleted successfully!';
        } else {
            $error = 'Failed to delete student.';
        }
    }
}

// Get students with statistics
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';

$query = "SELECT u.*, 
          (SELECT COUNT(*) FROM enrollments e WHERE e.user_id = u.id) as enrollment_count,
          (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) as order_count,
          (SELECT SUM(o.amount) FROM orders o WHERE o.user_id = u.id) as total_spent
          FROM users u 
          WHERE u.user_type = 'client'";

$params = [];
if ($search) {
    $query .= " AND (u.full_name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status !== '') {
    $query .= " AND u.is_approved = ?";
    $params[] = $status;
}

$query .= " ORDER BY u.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students Management - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid #e2e8f0; margin-bottom: 2rem;">
                <h1 style="color: #1e40af; margin: 0;">Students Management</h1>
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <span style="color: #666;">Total Students: <?php echo count($students); ?></span>
                    <div class="dropdown" style="position: relative;">
                        <button onclick="toggleDropdown()" style="background: none; border: none; cursor: pointer; display: flex; align-items: center; gap: 0.5rem;">
                            <div style="width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #1e40af 0%, #059669 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 1.2rem;">
                                <?php echo strtoupper(substr($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'A', 0, 1)); ?>
                            </div>
                        </button>
                        <div id="dropdown" style="display: none; position: absolute; right: 0; top: 100%; background: white; border: 1px solid #e2e8f0; border-radius: 4px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); min-width: 150px; z-index: 1000;">
                            <a href="profile.php" style="display: block; padding: 0.75rem 1rem; text-decoration: none; color: #374151; border-bottom: 1px solid #f3f4f6;">👤 Profile</a>
                            <a href="settings.php" style="display: block; padding: 0.75rem 1rem; text-decoration: none; color: #374151; border-bottom: 1px solid #f3f4f6;">⚙️ Settings</a>
                            <a href="../logout.php" style="display: block; padding: 0.75rem 1rem; text-decoration: none; color: #dc2626;">🚪 Logout</a>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Filters -->
            <div class="card" style="margin-bottom: 2rem;">
                <form method="GET" style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 1rem; align-items: end;">
                    <div class="form-group" style="margin: 0;">
                        <label for="search">Search Students</label>
                        <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name or email...">
                    </div>
                    
                    <div class="form-group" style="margin: 0;">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="">All Status</option>
                            <option value="1" <?php echo $status === '1' ? 'selected' : ''; ?>>Approved</option>
                            <option value="0" <?php echo $status === '0' ? 'selected' : ''; ?>>Pending</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn">Filter</button>
                </form>
            </div>

            <!-- Students Table -->
            <?php if (empty($students)): ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <h3 style="color: #666; margin-bottom: 1rem;">No students found</h3>
                <p style="color: #999;">Students will appear here when they register</p>
            </div>
            <?php else: ?>
            
            <div class="card" style="padding: 0; overflow: hidden;">
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Enrollments</th>
                                <th>Orders</th>
                                <th>Total Spent</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                                        <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #1e40af 0%, #059669 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 0.9rem;">
                                            <?php echo strtoupper(substr($student['full_name'] ?? 'U', 0, 2)); ?>
                                        </div>
                                        <div>
                                            <div style="font-weight: 600; color: #1e40af;">
                                                <?php echo htmlspecialchars($student['full_name'] ?? 'Unknown'); ?>
                                            </div>
                                            <div style="font-size: 0.8rem; color: #666;">
                                                ID: <?php echo $student['id']; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><?php echo htmlspecialchars($student['phone'] ?? 'N/A'); ?></td>
                                <td>
                                    <span style="background: #e3f2fd; color: #1e40af; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem; font-weight: 600;">
                                        <?php echo $student['enrollment_count']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="background: #f3e5f5; color: #7b1fa2; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem; font-weight: 600;">
                                        <?php echo $student['order_count']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="color: #059669; font-weight: 600;">
                                        $<?php echo number_format($student['total_spent'] ?? 0, 2); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $student['is_approved'] ? 'status-active' : 'status-pending'; ?>">
                                        <?php echo $student['is_approved'] ? 'Approved' : 'Pending'; ?>
                                    </span>
                                </td>
                                <td style="font-size: 0.9rem; color: #666;">
                                    <?php echo date('M j, Y', strtotime($student['created_at'])); ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $student['id']; ?>">
                                            <button type="submit" name="toggle_approval" class="btn <?php echo $student['is_approved'] ? 'btn-outline' : 'btn-success'; ?>" style="font-size: 0.8rem; padding: 0.5rem 0.75rem;">
                                                <?php echo $student['is_approved'] ? 'Suspend' : 'Approve'; ?>
                                            </button>
                                        </form>
                                        
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this student?')">
                                            <input type="hidden" name="user_id" value="<?php echo $student['id']; ?>">
                                            <button type="submit" name="delete_student" class="btn btn-danger" style="font-size: 0.8rem; padding: 0.5rem 0.75rem;">Delete</button>
                                        </form>
                                    </div>
                                </td>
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
        dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
    }
    
    window.onclick = function(event) {
        if (!event.target.closest('.dropdown')) {
            const dropdown = document.getElementById('dropdown');
            if (dropdown && dropdown.style.display === 'block') {
                dropdown.style.display = 'none';
            }
        }
    }
    
    // Auto-hide alerts
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);
    </script>
</body>
</html>