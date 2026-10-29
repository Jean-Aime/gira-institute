<?php
// Redirect to professional learning interface
$course_id = isset($_GET['id']) ? $_GET['id'] : '';
$lesson_id = isset($_GET['lesson']) ? $_GET['lesson'] : '';

$redirect_url = '../course-learning-pro.php?id=' . $course_id;
if ($lesson_id) {
    $redirect_url .= '&lesson=' . $lesson_id;
}

header('Location: ' . $redirect_url);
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

$course_id = isset($_GET['id']) ? $_GET['id'] : 0;

// Verify enrollment
$query = "SELECT e.*, c.title, c.description FROM enrollments e 
          JOIN courses c ON e.course_id = c.id 
          WHERE e.user_id = ? AND e.course_id = ? AND e.status = 'active'";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id'], $course_id]);
$enrollment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$enrollment) {
    header('Location: dashboard.php');
    exit();
}

// Get course details including PDF
$query = "SELECT * FROM courses WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$course_details = $stmt->fetch(PDO::FETCH_ASSOC);

// Get course chapters and lessons
$query = "SELECT c.*, 
          (SELECT COUNT(*) FROM lessons l WHERE l.chapter_id = c.id AND l.is_active = 1) as lesson_count
          FROM chapters c 
          WHERE c.course_id = ? AND c.is_active = 1 
          ORDER BY c.display_order, c.chapter_number";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$chapters = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get lessons for each chapter
$lessons = [];
foreach ($chapters as $chapter) {
    $query = "SELECT l.*, 
              (SELECT COUNT(*) FROM user_progress up WHERE up.lesson_id = l.id AND up.user_id = ?) as is_completed
              FROM lessons l 
              WHERE l.chapter_id = ? AND l.is_active = 1 
              ORDER BY l.display_order, l.lesson_number";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $chapter['id']]);
    $lessons[$chapter['id']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get current lesson
$current_lesson_id = isset($_GET['lesson']) ? $_GET['lesson'] : null;
$current_lesson = null;

if ($current_lesson_id) {
    $query = "SELECT l.*, c.title as chapter_title FROM lessons l 
              JOIN chapters c ON l.chapter_id = c.id 
              WHERE l.id = ? AND c.course_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$current_lesson_id, $course_id]);
    $current_lesson = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Mark lesson as completed
if (isset($_POST['complete_lesson']) && $current_lesson_id) {
    $query = "INSERT IGNORE INTO user_progress (user_id, course_id, chapter_id, lesson_id) 
              VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $course_id, $current_lesson['chapter_id'], $current_lesson_id]);
    
    // Update enrollment progress
    $query = "SELECT COUNT(*) as total_lessons FROM lessons l 
              JOIN chapters c ON l.chapter_id = c.id 
              WHERE c.course_id = ? AND l.is_active = 1 AND c.is_active = 1";
    $stmt = $conn->prepare($query);
    $stmt->execute([$course_id]);
    $total_lessons = $stmt->fetch(PDO::FETCH_ASSOC)['total_lessons'];
    
    $query = "SELECT COUNT(*) as completed_lessons FROM user_progress 
              WHERE user_id = ? AND course_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $course_id]);
    $completed_lessons = $stmt->fetch(PDO::FETCH_ASSOC)['completed_lessons'];
    
    $progress = $total_lessons > 0 ? round(($completed_lessons / $total_lessons) * 100) : 0;
    
    $query = "UPDATE enrollments SET progress_percentage = ?, last_accessed = NOW() 
              WHERE user_id = ? AND course_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$progress, $_SESSION['user_id'], $course_id]);
    
    header("Location: course.php?id=$course_id&lesson=$current_lesson_id&completed=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($enrollment['title']); ?> - GIRA E-Learning</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div style="padding: 0 2rem; margin-bottom: 2rem;">
                <h3 style="color: white; font-size: 1rem;"><?php echo htmlspecialchars($enrollment['title']); ?></h3>
                <div style="margin-top: 1rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; color: #bdc3c7; font-size: 0.9rem;">
                        <span>Progress</span>
                        <span><?php echo $enrollment['progress_percentage']; ?>%</span>
                    </div>
                    <div class="progress">
                        <div class="progress-bar" style="width: <?php echo $enrollment['progress_percentage']; ?>%"></div>
                    </div>
                </div>
            </div>
            
            <ul class="sidebar-menu" style="max-height: 60vh; overflow-y: auto;">
                <?php if ($course_details['file_path']): ?>
                <li style="margin-bottom: 1rem;">
                    <a href="course.php?id=<?php echo $course_id; ?>" 
                       style="display: block; padding: 0.75rem 2rem; color: #bdc3c7; text-decoration: none; font-weight: bold;
                              <?php echo !$current_lesson_id ? 'background: #34495e; color: white;' : ''; ?>">
                        📄 Course Material (PDF)
                    </a>
                </li>
                <?php endif; ?>
                <?php foreach ($chapters as $chapter): ?>
                <li style="margin-bottom: 1rem;">
                    <div style="padding: 0.5rem 2rem; background: #34495e; color: #ecf0f1; font-weight: bold; font-size: 0.9rem;">
                        Chapter <?php echo $chapter['chapter_number']; ?>: <?php echo htmlspecialchars($chapter['title']); ?>
                    </div>
                    <?php if (isset($lessons[$chapter['id']])): ?>
                    <?php foreach ($lessons[$chapter['id']] as $lesson): ?>
                    <a href="course.php?id=<?php echo $course_id; ?>&lesson=<?php echo $lesson['id']; ?>" 
                       style="display: block; padding: 0.5rem 2.5rem; color: #bdc3c7; text-decoration: none; font-size: 0.9rem; 
                              <?php echo $current_lesson_id == $lesson['id'] ? 'background: #34495e; color: white;' : ''; ?>">
                        <?php if ($lesson['is_completed']): ?>
                        <span style="color: #27ae60;">✓</span>
                        <?php endif; ?>
                        <?php echo htmlspecialchars($lesson['title']); ?>
                    </a>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
            
            <div style="padding: 1rem 2rem; border-top: 1px solid #34495e;">
                <a href="dashboard.php" style="color: #bdc3c7; text-decoration: none;">← Back to Dashboard</a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <?php if ($current_lesson): ?>
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <div>
                        <h1 style="color: #667eea; margin-bottom: 0.5rem;"><?php echo htmlspecialchars($current_lesson['title']); ?></h1>
                        <p style="color: #666;"><?php echo htmlspecialchars($current_lesson['chapter_title']); ?></p>
                    </div>
                    <?php if (!$current_lesson['is_completed']): ?>
                    <form method="POST" style="margin: 0;">
                        <button type="submit" name="complete_lesson" class="btn btn-success">Mark as Complete</button>
                    </form>
                    <?php else: ?>
                    <span style="color: #27ae60; font-weight: bold;">✓ Completed</span>
                    <?php endif; ?>
                </div>
                
                <?php if (isset($_GET['completed'])): ?>
                <div class="alert alert-success">Lesson marked as completed!</div>
                <?php endif; ?>
                
                <?php if ($current_lesson['video_url']): ?>
                <div style="margin-bottom: 2rem;">
                    <iframe src="<?php echo htmlspecialchars($current_lesson['video_url']); ?>" 
                            width="100%" height="400" frameborder="0" allowfullscreen></iframe>
                </div>
                <?php endif; ?>
                
                <div style="line-height: 1.8; font-size: 1.1rem;">
                    <?php echo nl2br(htmlspecialchars($current_lesson['content'])); ?>
                </div>
                
                <?php if ($current_lesson['duration']): ?>
                <div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid #e9ecef; color: #666;">
                    <strong>Duration:</strong> <?php echo $current_lesson['duration']; ?> minutes
                </div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="card">
                <h2 style="color: #667eea; margin-bottom: 1rem;">Welcome to <?php echo htmlspecialchars($enrollment['title']); ?></h2>
                <p style="color: #666; margin-bottom: 2rem;"><?php echo htmlspecialchars($enrollment['description']); ?></p>
                
                <?php if ($course_details['file_path']): ?>
                <div style="margin-bottom: 2rem;">
                    <h3 style="color: #667eea; margin-bottom: 1rem;">Course Material</h3>
                    <div style="border: 1px solid #ddd; border-radius: 8px; overflow: hidden;">
                        <iframe src="../<?php echo htmlspecialchars($course_details['file_path']); ?>" 
                                width="100%" height="600" frameborder="0">
                            <p>Your browser does not support PDFs. 
                               <a href="../<?php echo htmlspecialchars($course_details['file_path']); ?>" target="_blank">Download the PDF</a>.</p>
                        </iframe>
                    </div>
                    <div style="margin-top: 1rem; text-align: center;">
                        <a href="../<?php echo htmlspecialchars($course_details['file_path']); ?>" target="_blank" class="btn btn-secondary">Open PDF in New Tab</a>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($chapters)): ?>
                <p>Select a lesson from the sidebar to continue with structured learning.</p>
                <?php elseif (!$course_details['file_path']): ?>
                <p>Course content is being prepared. Please check back later.</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
*/
