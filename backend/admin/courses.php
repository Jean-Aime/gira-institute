<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
require_once '../includes/manager_permissions.php';
checkAdminOrManager();
requirePermission('manage_courses');
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

$message = '';
$error = '';

// Handle course actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['toggle_status'])) {
        $course_id = $_POST['course_id'];
        $query = "UPDATE courses SET is_active = NOT is_active WHERE id = ?";
        $stmt = $conn->prepare($query);
        if ($stmt->execute([$course_id])) {
            $message = 'Training status updated successfully!';
        } else {
            $error = 'Failed to update training status.';
        }
    }
    
    if (isset($_POST['delete_course'])) {
        $course_id = $_POST['course_id'];
        
        try {
            $conn->beginTransaction();
            
            // Delete enrollments first (this was causing the original error)
            $conn->prepare("DELETE FROM enrollments WHERE course_id = ?")->execute([$course_id]);
            
            // Delete orders if they exist
            try {
                $conn->prepare("DELETE FROM orders WHERE course_id = ?")->execute([$course_id]);
            } catch (Exception $e) {}
            
            // Finally delete the course
            $conn->prepare("DELETE FROM courses WHERE id = ?")->execute([$course_id]);
            
            $conn->commit();
            $message = 'Training deleted successfully!';
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Failed to delete training: ' . $e->getMessage();
        }
    }
}

// Get ALL courses with statistics (managers can see all courses)
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? '';

$query = "SELECT c.*, 
          (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) as enrollment_count,
          (SELECT COUNT(*) FROM orders o WHERE o.course_id = c.id) as sales_count
          FROM courses c 
          WHERE 1=1";

$params = [];
if ($search) {
    $query .= " AND (c.title LIKE ? OR c.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status !== '') {
    $query .= " AND c.is_active = ?";
    $params[] = $status;
}

$query .= " ORDER BY c.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filter (simplified)
$categories = [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Training Management - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid #e2e8f0; margin-bottom: 2rem;">
                <h1 style="color: #1e40af; margin: 0;">Training Management</h1>
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <a href="course-add.php" class="btn">+ Add New Training</a>
                    <div class="dropdown" style="position: relative;">
                        <button onclick="toggleDropdown()" style="background: none; border: none; cursor: pointer; display: flex; align-items: center; gap: 0.5rem;">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #1e40af 0%, #059669 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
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
                        <label for="search">Search Training</label>
                        <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by title or description...">
                    </div>
                    
                    <div class="form-group" style="margin: 0;">
                        <label for="category">Category</label>
                        <select id="category" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" style="margin: 0;">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="">All Status</option>
                            <option value="1" <?php echo $status === '1' ? 'selected' : ''; ?>>Active</option>
                            <option value="0" <?php echo $status === '0' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn">Filter</button>
                </form>
            </div>

            <!-- Courses Grid -->
            <?php if (empty($courses)): ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <h3 style="color: #666; margin-bottom: 1rem;">No training found</h3>
                <p style="color: #999; margin-bottom: 2rem;">Start by creating your first training</p>
                <a href="course-add.php" class="btn">Create Training</a>
            </div>
            <?php else: ?>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 2rem;">
                <?php foreach ($courses as $course): ?>
                <div class="card" style="padding: 0; overflow: hidden;">
                    <?php if ($course['image_url']): ?>
                    <img src="../<?php echo htmlspecialchars($course['image_url']); ?>" alt="<?php echo htmlspecialchars($course['title']); ?>" style="width: 100%; height: 200px; object-fit: cover;">
                    <?php else: ?>
                    <div style="width: 100%; height: 200px; background: linear-gradient(135deg, #1e40af 0%, #059669 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; font-weight: bold;">
                        <?php echo htmlspecialchars(substr($course['title'], 0, 2)); ?>
                    </div>
                    <?php endif; ?>
                    
                    <div style="padding: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                            <h3 style="margin: 0; color: #1e40af; font-size: 1.1rem;"><?php echo htmlspecialchars($course['title']); ?></h3>
                            <span class="status-badge <?php echo $course['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                <?php echo $course['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </div>
                        
                        <p style="color: #666; margin-bottom: 1rem; font-size: 0.9rem; line-height: 1.4;">
                            <?php echo htmlspecialchars(substr($course['description'], 0, 100)) . '...'; ?>
                        </p>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem; font-size: 0.9rem;">
                            <div>
                                <strong>Price:</strong> $<?php echo number_format($course['price'], 2); ?>
                            </div>
                            <div>
                                <strong>Duration:</strong> <?php echo htmlspecialchars($course['duration'] ?? 'N/A'); ?>
                            </div>
                            <div>
                                <strong>Enrollments:</strong> <?php echo $course['enrollment_count']; ?>
                            </div>
                            <div>
                                <strong>Sales:</strong> <?php echo $course['sales_count']; ?>
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-bottom: 0.5rem;">
                            <a href="course-edit.php?id=<?php echo $course['id']; ?>" class="btn btn-outline" style="text-align: center; font-size: 0.9rem;">✏️ Edit</a>
                            <a href="course-content-pro.php?id=<?php echo $course['id']; ?>" class="btn btn-primary" style="text-align: center; font-size: 0.9rem;">📝 Content</a>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr; gap: 0.5rem;">
                            <a href="../preview-course.php?id=<?php echo $course['id']; ?>" class="btn btn-success" style="text-align: center; font-size: 0.9rem;">👁️ Preview</a>
                        </div>
                        <div style="margin-top: 0.5rem;">
                            <a href="course-progress-dashboard.php?course_id=<?php echo $course['id']; ?>" class="btn btn-outline" style="width: 100%; text-align: center; font-size: 0.9rem;">📊 Progress Dashboard</a>
                        </div>
                        
                        <div style="display: flex; gap: 0.5rem; margin-top: 0.5rem;">
                            <form method="POST" style="flex: 1;">
                                <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                <button type="submit" name="toggle_status" class="btn <?php echo $course['is_active'] ? 'btn-outline' : 'btn-success'; ?>" style="width: 100%; font-size: 0.9rem;">
                                    <?php echo $course['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                </button>
                            </form>
                            
                            <form method="POST" style="flex: 1;" onsubmit="return confirm('Are you sure you want to delete this course?')">
                                <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                <button type="submit" name="delete_course" class="btn btn-danger" style="width: 100%; font-size: 0.9rem;">Delete</button>
                            </form>
                        </div>
                        
                        <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #eee; font-size: 0.8rem; color: #666;">
                            Created: <?php echo date('M j, Y', strtotime($course['created_at'])); ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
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
    });
    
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
    </script>
</body>
</html>