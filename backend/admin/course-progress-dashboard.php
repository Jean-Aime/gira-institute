<?php
require_once '../includes/session.php';
require_once '../config/database.php';
checkAdmin();


$courseId = $_GET['course_id'] ?? 0;
$database = new Database();
$db = $database->getConnection();

// Get course details
$stmt = $db->prepare("SELECT * FROM courses WHERE id = ? AND created_by = ?");
$stmt->execute([$courseId, $_SESSION['user_id']]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: courses.php');
    exit();
}

// Get enrollment statistics
$stmt = $db->prepare("SELECT COUNT(*) as total_enrollments FROM enrollments WHERE course_id = ?");
$stmt->execute([$courseId]);
$totalEnrollments = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) as completed FROM enrollments WHERE course_id = ? AND status = 'completed'");
$stmt->execute([$courseId]);
$completedEnrollments = $stmt->fetchColumn();

// Get student progress
$stmt = $db->prepare("
    SELECT u.full_name, u.email, e.enrollment_date, e.progress_percentage, e.status
    FROM enrollments e 
    JOIN users u ON e.user_id = u.id 
    WHERE e.course_id = ? 
    ORDER BY e.enrollment_date DESC
");
$stmt->execute([$courseId]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress Dashboard - <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($course['title']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid #e2e8f0; margin-bottom: 2rem;">
                <div>
                    <h1 style="color: #1e40af; margin: 0;">Progress Dashboard</h1>
                    <p style="color: #666; margin: 0.5rem 0 0 0;"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($course['title']); ?></p>
                </div>
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <a href="courses.php" class="btn btn-outline">← Back to Courses</a>
                    <div class="dropdown" style="position: relative;">
                        <button onclick="toggleDropdown()" style="background: none; border: none; cursor: pointer; display: flex; align-items: center; gap: 0.5rem;">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #1e40af 0%, #059669 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo strtoupper(substr($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'A', 0, 1)); ?>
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

            <!-- Statistics Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                <div class="card" style="text-align: center; padding: 2rem;">
                    <h3 style="color: #1e40af; margin: 0 0 0.5rem 0; font-size: 2rem;"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $totalEnrollments; ?></h3>
                    <p style="color: #666; margin: 0;">Total Enrollments</p>
                </div>
                
                <div class="card" style="text-align: center; padding: 2rem;">
                    <h3 style="color: #059669; margin: 0 0 0.5rem 0; font-size: 2rem;"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $completedEnrollments; ?></h3>
                    <p style="color: #666; margin: 0;">Completed</p>
                </div>
                
                <div class="card" style="text-align: center; padding: 2rem;">
                    <h3 style="color: #dc2626; margin: 0 0 0.5rem 0; font-size: 2rem;"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $totalEnrollments - $completedEnrollments; ?></h3>
                    <p style="color: #666; margin: 0;">In Progress</p>
                </div>
                
                <div class="card" style="text-align: center; padding: 2rem;">
                    <h3 style="color: #7c3aed; margin: 0 0 0.5rem 0; font-size: 2rem;">
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $totalEnrollments > 0 ? round(($completedEnrollments / $totalEnrollments) * 100) : 0; ?>%
                    </h3>
                    <p style="color: #666; margin: 0;">Completion Rate</p>
                </div>
            </div>

            <!-- Student Progress Table -->
            <div class="card">
                <h3 style="margin: 0 0 1.5rem 0; color: #1e40af;">Student Progress</h3>
                
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (empty($students)): ?>
                <div style="text-align: center; padding: 3rem; color: #666;">
                    <p>No students enrolled in this course yet.</p>
                </div>
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                                <th style="padding: 1rem; text-align: left; font-weight: 600; color: #374151;">Student</th>
                                <th style="padding: 1rem; text-align: left; font-weight: 600; color: #374151;">Email</th>
                                <th style="padding: 1rem; text-align: center; font-weight: 600; color: #374151;">Progress</th>
                                <th style="padding: 1rem; text-align: center; font-weight: 600; color: #374151;">Status</th>
                                <th style="padding: 1rem; text-align: center; font-weight: 600; color: #374151;">Enrolled</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($students as $student): ?>
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="padding: 1rem; font-weight: 500;"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($student['full_name']); ?></td>
                                <td style="padding: 1rem; color: #666;"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($student['email']); ?></td>
                                <td style="padding: 1rem; text-align: center;">
                                    <div style="background: #e2e8f0; border-radius: 10px; height: 8px; position: relative; margin: 0 auto; width: 100px;">
                                        <div style="background: #059669; height: 100%; border-radius: 10px; width: <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $student['progress_percentage']; ?>%;"></div>
                                    </div>
                                    <small style="color: #666; margin-top: 0.25rem; display: block;"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo round($student['progress_percentage']); ?>%</small>
                                </td>
                                <td style="padding: 1rem; text-align: center;">
                                    <span class="status-badge status-<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $student['status']; ?>">
                                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo ucfirst($student['status']); ?>
                                    </span>
                                </td>
                                <td style="padding: 1rem; text-align: center; color: #666; font-size: 0.9rem;">
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo date('M j, Y', strtotime($student['enrollment_date'])); ?>
                                </td>
                            </tr>
                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
            </div>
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
    </script>
</body>
</html>