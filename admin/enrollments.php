<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
require_once '../config/database.php';
checkAdmin();

$database = new Database();
$conn = $database->getConnection();

$message = '';
$error = '';

// Handle enrollment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $enrollment_id = $_POST['enrollment_id'];
        $new_status = $_POST['new_status'];
        
        $query = "UPDATE enrollments SET status = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        if ($stmt->execute([$new_status, $enrollment_id])) {
            $message = 'Enrollment status updated successfully!';
        } else {
            $error = 'Failed to update enrollment status.';
        }
    }
    
    if (isset($_POST['issue_certificate'])) {
        $enrollment_id = $_POST['enrollment_id'];
        
        $query = "UPDATE enrollments SET certificate_issued = 1, completion_date = NOW() WHERE id = ?";
        $stmt = $conn->prepare($query);
        if ($stmt->execute([$enrollment_id])) {
            $message = 'Certificate issued successfully!';
        } else {
            $error = 'Failed to issue certificate.';
        }
    }
}

// Ensure enrollments table supports both courses and services
try {
    $conn->exec("ALTER TABLE enrollments 
                 ADD COLUMN IF NOT EXISTS service_id INT NULL,
                 ADD COLUMN IF NOT EXISTS order_id INT NULL,
                 ADD COLUMN IF NOT EXISTS enrollment_type ENUM('course', 'service') DEFAULT 'course'");
} catch (Exception $e) {
    // Columns might already exist
}

// Get enrollments with details (both courses and services)
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$type = $_GET['type'] ?? '';

$query = "SELECT e.*, u.email, u.full_name,
                 COALESCE(c.title, s.name) as item_title,
                 COALESCE(c.price, s.base_price, 0) as price,
                 COALESCE(e.enrollment_type, 'course') as enrollment_type
          FROM enrollments e 
          JOIN users u ON e.user_id = u.id
          LEFT JOIN courses c ON e.course_id = c.id
          LEFT JOIN services s ON e.service_id = s.id
          WHERE 1=1";

$params = [];
if ($search) {
    $query .= " AND (u.email LIKE ? OR u.full_name LIKE ? OR c.title LIKE ? OR s.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status) {
    $query .= " AND e.status = ?";
    $params[] = $status;
}
if ($type) {
    $query .= " AND COALESCE(e.enrollment_type, 'course') = ?";
    $params[] = $type;
}

$query .= " ORDER BY e.enrollment_date DESC";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats = [];
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM enrollments");
$stmt->execute();
$stats['total'] = $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) as courses FROM enrollments WHERE COALESCE(enrollment_type, 'course') = 'course'");
$stmt->execute();
$stats['courses'] = $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) as services FROM enrollments WHERE enrollment_type = 'service'");
$stmt->execute();
$stats['services'] = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enrollments Management - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid #e2e8f0; margin-bottom: 2rem;">
                <h1 style="color: #1e40af; margin: 0;">Enrollments Management</h1>
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <div style="display: flex; gap: 1rem; font-size: 0.9rem;">
                        <span style="color: #666;">Total: <?php echo $stats['total']; ?></span>
                        <span style="color: #1e40af;">Courses: <?php echo $stats['courses']; ?></span>
                        <span style="color: #059669;">Services: <?php echo $stats['services']; ?></span>
                    </div>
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
                <form method="GET" style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 1rem; align-items: end;">
                    <div class="form-group" style="margin: 0;">
                        <label for="search">Search</label>
                        <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by student, email, course, or service...">
                    </div>
                    
                    <div class="form-group" style="margin: 0;">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="">All Status</option>
                            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="suspended" <?php echo $status === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                        </select>
                    </div>
                    
                    <div class="form-group" style="margin: 0;">
                        <label for="type">Type</label>
                        <select id="type" name="type">
                            <option value="">All Types</option>
                            <option value="course" <?php echo $type === 'course' ? 'selected' : ''; ?>>Courses</option>
                            <option value="service" <?php echo $type === 'service' ? 'selected' : ''; ?>>Services</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn">Filter</button>
                </form>
            </div>

            <!-- Enrollments Table -->
            <?php if (empty($enrollments)): ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <h3 style="color: #666; margin-bottom: 1rem;">No enrollments found</h3>
                <p style="color: #999;">Enrollments will appear here when students enroll in courses</p>
            </div>
            <?php else: ?>
            
            <div class="card" style="padding: 0; overflow: hidden;">
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Course/Service</th>
                                <th>Type</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Enrolled</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrollments as $enrollment): ?>
                            <tr>
                                <td>
                                    <div>
                                        <div style="font-weight: 600; color: #1e40af;">
                                            <?php echo htmlspecialchars($enrollment['full_name'] ?? 'User ID: ' . $enrollment['user_id']); ?>
                                        </div>
                                        <div style="font-size: 0.8rem; color: #666;">
                                            <?php echo htmlspecialchars($enrollment['email']); ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 600;">
                                        <?php echo htmlspecialchars($enrollment['item_title']); ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $enrollment['enrollment_type'] === 'service' ? 'status-info' : 'status-primary'; ?>">
                                        <?php echo $enrollment['enrollment_type'] === 'service' ? 'Service' : 'Course'; ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="color: #059669; font-weight: 600;">
                                        RWF <?php echo number_format($enrollment['price']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $enrollment['status']; ?>">
                                        <?php echo ucfirst($enrollment['status']); ?>
                                    </span>
                                </td>
                                <td style="font-size: 0.9rem; color: #666;">
                                    <?php echo date('M j, Y', strtotime($enrollment['enrollment_date'])); ?>
                                </td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="enrollment_id" value="<?php echo $enrollment['id']; ?>">
                                        <select name="new_status" onchange="this.form.submit()" style="font-size: 0.8rem; padding: 0.25rem;">
                                            <option value="">Change Status</option>
                                            <option value="active" <?php echo $enrollment['status'] === 'active' ? 'disabled' : ''; ?>>Active</option>
                                            <option value="completed" <?php echo $enrollment['status'] === 'completed' ? 'disabled' : ''; ?>>Completed</option>
                                            <option value="suspended" <?php echo $enrollment['status'] === 'suspended' ? 'disabled' : ''; ?>>Suspended</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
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