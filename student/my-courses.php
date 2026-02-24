<?php
// Redirect to professional version
header('Location: my-courses-pro.php');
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

// Get user's enrollments with course details
$query = "SELECT e.*, c.title, c.description, c.image_url, c.price, c.duration,
          (SELECT COUNT(*) FROM course_chapters ch WHERE ch.course_id = c.id) as total_chapters,
          (SELECT COUNT(*) FROM course_lessons l JOIN course_chapters ch ON l.chapter_id = ch.id WHERE ch.course_id = c.id) as total_lessons
          FROM enrollments e 
          JOIN courses c ON e.course_id = c.id 
          WHERE e.user_id = ? 
          ORDER BY e.enrollment_date DESC";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - GIRA E-Learning</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/student-dashboard.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div style="padding: 0 2rem; margin-bottom: 2rem;">
                <h3 style="color: white;">Student Portal</h3>
                <p style="color: #bdc3c7;"><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="my-courses.php" class="active">My Courses</a></li>
                <li><a href="my-services.php">My Services</a></li>
                <li><a href="certificates.php">Certificates</a></li>
                <li><a href="orders.php">Orders</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="../courses.php">Browse Courses</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 style="color: #1e40af;">My Courses</h1>
                <a href="../courses.php" class="btn">Browse More Courses</a>
            </div>

            <?php if (empty($enrollments)): ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <h3 style="color: #666; margin-bottom: 1rem;">No courses enrolled yet</h3>
                <p style="color: #999; margin-bottom: 2rem;">Start your learning journey by enrolling in a course</p>
                <a href="../courses.php" class="btn">Browse Courses</a>
            </div>
            <?php else: ?>
            
            <!-- Filter Tabs -->
            <div style="margin-bottom: 2rem;">
                <div class="filter-tabs">
                    <button class="filter-tab active" onclick="filterCourses('all')">All Courses</button>
                    <button class="filter-tab" onclick="filterCourses('in_progress')">In Progress</button>
                    <button class="filter-tab" onclick="filterCourses('completed')">Completed</button>
                </div>
            </div>

            <div class="course-grid">
                <?php foreach ($enrollments as $enrollment): ?>
                <div class="course-card" data-status="<?php echo $enrollment['status']; ?>">
                    <?php if ($enrollment['image_url']): ?>
                    <img src="../<?php echo htmlspecialchars($enrollment['image_url']); ?>" alt="<?php echo htmlspecialchars($enrollment['title']); ?>" class="course-image">
                    <?php else: ?>
                    <div class="course-image" style="background: linear-gradient(135deg, #1e40af 0%, #059669 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem;">
                        <?php echo htmlspecialchars(substr($enrollment['title'], 0, 2)); ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="course-content">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                            <h3 class="course-title"><?php echo htmlspecialchars($enrollment['title']); ?></h3>
                            <span class="status-badge status-<?php echo $enrollment['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $enrollment['status'])); ?>
                            </span>
                        </div>
                        
                        <p class="course-description"><?php echo htmlspecialchars(substr($enrollment['description'], 0, 120)) . '...'; ?></p>
                        
                        <div style="display: flex; gap: 1rem; margin: 1rem 0; font-size: 0.9rem; color: #666;">
                            <span>📚 <?php echo $enrollment['total_chapters'] ?? 0; ?> chapters</span>
                            <span>📝 <?php echo $enrollment['total_lessons'] ?? 0; ?> lessons</span>
                            <span>⏱️ <?php echo $enrollment['duration'] ?? 'N/A'; ?></span>
                        </div>
                        
                        <div style="margin: 1rem 0;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                <span>Progress</span>
                                <span><?php echo $enrollment['progress_percentage']; ?>%</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar" style="width: <?php echo $enrollment['progress_percentage']; ?>%"></div>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 0.5rem;">
                            <a href="../course-learning-pro.php?id=<?php echo $enrollment['course_id']; ?>" class="btn" style="flex: 1; text-align: center;">
                                <?php echo $enrollment['status'] === 'completed' ? 'Review' : 'Continue'; ?>
                            </a>
                            <?php if ($enrollment['status'] === 'completed' && $enrollment['certificate_issued']): ?>
                            <a href="certificate.php?id=<?php echo $enrollment['id']; ?>" class="btn btn-success">Certificate</a>
                            <?php endif; ?>
                        </div>
                        
                        <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #eee; font-size: 0.9rem; color: #666;">
                            Enrolled: <?php echo date('M j, Y', strtotime($enrollment['enrollment_date'])); ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
    function filterCourses(status) {
        const cards = document.querySelectorAll('.course-card');
        const tabs = document.querySelectorAll('.filter-tab');
        
        tabs.forEach(tab => tab.classList.remove('active'));
        event.target.classList.add('active');
        
        cards.forEach(card => {
            if (status === 'all' || card.dataset.status === status) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }
    </script>
</body>
</html>