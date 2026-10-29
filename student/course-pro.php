<?php
session_start();
require_once '../includes/auth.php';
require_once '../config/database.php';

require_once __DIR__ . '/../includes/csrf.php';
gira_csrf_require(true);

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Verify enrollment with enhanced security
$query = "SELECT e.*, c.title, c.description, c.image_url, c.duration, c.price 
          FROM enrollments e 
          JOIN courses c ON e.course_id = c.id 
          WHERE e.user_id = ? AND e.course_id = ? AND e.status IN ('active', 'completed')";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id'], $course_id]);
$enrollment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$enrollment) {
    header('Location: dashboard.php?error=access_denied');
    exit();
}

// Get course structure with progress
$query = "SELECT cc.*, 
          (SELECT COUNT(*) FROM course_lessons cl WHERE cl.chapter_id = cc.id) as lesson_count,
          (SELECT COUNT(*) FROM user_section_progress usp 
           JOIN course_lessons cl ON usp.section_id = cl.id 
           WHERE cl.chapter_id = cc.id AND usp.user_id = ? AND usp.is_completed = 1) as completed_lessons
          FROM course_chapters cc 
          WHERE cc.course_id = ? 
          ORDER BY cc.display_order, cc.chapter_number";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id'], $course_id]);
$chapters = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current lesson
$current_lesson_id = isset($_GET['lesson']) ? (int)$_GET['lesson'] : null;
$current_lesson = null;

if ($current_lesson_id) {
    $query = "SELECT cl.*, cc.title as chapter_title, cc.id as chapter_id,
              (SELECT COUNT(*) FROM user_section_progress WHERE section_id = cl.id AND user_id = ? AND is_completed = 1) as is_completed
              FROM course_lessons cl 
              JOIN course_chapters cc ON cl.chapter_id = cc.id 
              WHERE cl.id = ? AND cc.course_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $current_lesson_id, $course_id]);
    $current_lesson = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle lesson completion with CSRF protection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_lesson']) && $current_lesson_id) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        die('Security error: Invalid token');
    }
    
    // Mark lesson as completed
    $query = "INSERT INTO user_section_progress (user_id, course_id, section_id, section_type, is_completed, completed_at) 
              VALUES (?, ?, ?, 'chapter', 1, NOW())
              ON DUPLICATE KEY UPDATE is_completed = 1, completed_at = NOW()";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $course_id, $current_lesson_id]);
    
    // Update enrollment progress
    $query = "SELECT COUNT(*) as total_lessons FROM course_lessons cl 
              JOIN course_chapters cc ON cl.chapter_id = cc.id 
              WHERE cc.course_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$course_id]);
    $total_lessons = $stmt->fetch(PDO::FETCH_ASSOC)['total_lessons'];
    
    $query = "SELECT COUNT(*) as completed_lessons FROM user_section_progress usp
              JOIN course_lessons cl ON usp.section_id = cl.id
              JOIN course_chapters cc ON cl.chapter_id = cc.id
              WHERE usp.user_id = ? AND cc.course_id = ? AND usp.is_completed = 1";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $course_id]);
    $completed_lessons = $stmt->fetch(PDO::FETCH_ASSOC)['completed_lessons'];
    
    $progress = $total_lessons > 0 ? round(($completed_lessons / $total_lessons) * 100) : 0;
    
    $query = "UPDATE enrollments SET progress_percentage = ?, last_accessed = NOW() 
              WHERE user_id = ? AND course_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$progress, $_SESSION['user_id'], $course_id]);
    
    header("Location: course-pro.php?id=$course_id&lesson=$current_lesson_id&completed=1");
    exit();
}

// Get lessons for current chapter
$chapter_lessons = [];
if ($current_lesson && $current_lesson['chapter_id']) {
    $query = "SELECT cl.*, 
              (SELECT COUNT(*) FROM user_section_progress WHERE section_id = cl.id AND user_id = ? AND is_completed = 1) as is_completed
              FROM course_lessons cl 
              WHERE cl.chapter_id = ? 
              ORDER BY cl.id";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $current_lesson['chapter_id']]);
    $chapter_lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($enrollment['title']); ?> - GIRA E-Learning</title>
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
        <!-- Course Navigation Sidebar -->
        <aside class="sidebar course-sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="course-info">
                    <h3><?php echo htmlspecialchars($enrollment['title']); ?></h3>
                    <div class="course-progress">
                        <div class="progress-info">
                            <span>Progress</span>
                            <span><?php echo $enrollment['progress_percentage']; ?>%</span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar" style="width: <?php echo $enrollment['progress_percentage']; ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="course-navigation">
                <div class="nav-section">
                    <a href="course-pro.php?id=<?php echo $course_id; ?>" 
                       class="nav-item <?php echo !$current_lesson_id ? 'active' : ''; ?>">
                        <span class="nav-icon">📋</span>
                        <span class="nav-text">Course Overview</span>
                    </a>
                </div>
                
                <?php foreach ($chapters as $chapter): ?>
                <div class="nav-section">
                    <div class="chapter-header">
                        <span class="chapter-title">
                            <?php echo htmlspecialchars($chapter['title']); ?>
                        </span>
                        <span class="chapter-progress">
                            <?php echo $chapter['completed_lessons']; ?>/<?php echo $chapter['lesson_count']; ?>
                        </span>
                    </div>
                    
                    <?php
                    // Get lessons for this chapter
                    $query = "SELECT cl.*, 
                              (SELECT COUNT(*) FROM user_section_progress WHERE section_id = cl.id AND user_id = ? AND is_completed = 1) as is_completed
                              FROM course_lessons cl 
                              WHERE cl.chapter_id = ? 
                              ORDER BY cl.id";
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$_SESSION['user_id'], $chapter['id']]);
                    $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>
                    
                    <?php foreach ($lessons as $lesson): ?>
                    <a href="course-pro.php?id=<?php echo $course_id; ?>&lesson=<?php echo $lesson['id']; ?>" 
                       class="nav-item lesson-item <?php echo $current_lesson_id == $lesson['id'] ? 'active' : ''; ?>">
                        <span class="nav-icon">
                            <?php if ($lesson['is_completed']): ?>
                            <span class="completed-icon">✓</span>
                            <?php else: ?>
                            <span class="lesson-icon">📝</span>
                            <?php endif; ?>
                        </span>
                        <span class="nav-text"><?php echo htmlspecialchars($lesson['title']); ?></span>
                        <?php if ($lesson['duration']): ?>
                        <span class="lesson-duration"><?php echo $lesson['duration']; ?>min</span>
                        <?php endif; ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="sidebar-footer">
                <a href="dashboard.php" class="back-link">
                    <span>←</span> Back to Dashboard
                </a>
            </div>
        </aside>

        <!-- Main Learning Content -->
        <main class="main-content learning-content">
            <?php if ($current_lesson): ?>
            <!-- Lesson Content -->
            <div class="lesson-header">
                <div class="lesson-info">
                    <div class="breadcrumb">
                        <span><?php echo htmlspecialchars($current_lesson['chapter_title']); ?></span>
                        <span>→</span>
                        <span><?php echo htmlspecialchars($current_lesson['title']); ?></span>
                    </div>
                    <h1><?php echo htmlspecialchars($current_lesson['title']); ?></h1>
                    <?php if ($current_lesson['duration']): ?>
                    <div class="lesson-meta">
                        <span class="duration">⏱️ <?php echo $current_lesson['duration']; ?> minutes</span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="lesson-actions">
                    <?php if (!$current_lesson['is_completed']): ?>
                    <form method="POST" class="completion-form">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <button type="submit" name="complete_lesson" class="btn btn-success">
                            <span>✓</span> Mark Complete
                        </button>
                    </form>
                    <?php else: ?>
                    <div class="completed-badge">
                        <span>✓</span> Completed
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (isset($_GET['completed'])): ?>
            <div class="alert alert-success fade-in">
                🎉 Lesson completed! Great progress on your learning journey.
            </div>
            <?php endif; ?>
            
            <div class="lesson-content-area">
                <?php if ($current_lesson['video_url']): ?>
                <div class="video-container">
                    <iframe src="<?php echo htmlspecialchars($current_lesson['video_url']); ?>" 
                            frameborder="0" allowfullscreen></iframe>
                </div>
                <?php endif; ?>
                
                <div class="lesson-text">
                    <?php echo nl2br(htmlspecialchars($current_lesson['content'])); ?>
                </div>
                
                <?php if ($current_lesson['resources']): ?>
                <div class="lesson-resources">
                    <h3>📎 Additional Resources</h3>
                    <div class="resources-content">
                        <?php echo nl2br(htmlspecialchars($current_lesson['resources'])); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Lesson Navigation -->
            <div class="lesson-navigation">
                <?php
                // Find previous and next lessons
                $current_index = array_search($current_lesson_id, array_column($chapter_lessons, 'id'));
                $prev_lesson = $current_index > 0 ? $chapter_lessons[$current_index - 1] : null;
                $next_lesson = $current_index < count($chapter_lessons) - 1 ? $chapter_lessons[$current_index + 1] : null;
                ?>
                
                <div class="nav-buttons">
                    <?php if ($prev_lesson): ?>
                    <a href="course-pro.php?id=<?php echo $course_id; ?>&lesson=<?php echo $prev_lesson['id']; ?>" 
                       class="btn btn-outline nav-btn">
                        <span>←</span> Previous Lesson
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($next_lesson): ?>
                    <a href="course-pro.php?id=<?php echo $course_id; ?>&lesson=<?php echo $next_lesson['id']; ?>" 
                       class="btn nav-btn">
                        Next Lesson <span>→</span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php else: ?>
            <!-- Course Overview -->
            <div class="course-overview">
                <div class="course-header">
                    <div class="course-image">
                        <?php if ($enrollment['image_url']): ?>
                        <img src="../<?php echo htmlspecialchars($enrollment['image_url']); ?>" 
                             alt="<?php echo htmlspecialchars($enrollment['title']); ?>">
                        <?php else: ?>
                        <div class="placeholder-image">
                            <span>📚</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="course-details">
                        <h1><?php echo htmlspecialchars($enrollment['title']); ?></h1>
                        <p class="course-description"><?php echo htmlspecialchars($enrollment['description']); ?></p>
                        
                        <div class="course-stats">
                            <div class="stat-item">
                                <span class="stat-icon">📚</span>
                                <span><?php echo count($chapters); ?> Chapters</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-icon">⏱️</span>
                                <span><?php echo $enrollment['duration'] ?? 'Self-paced'; ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-icon">🎯</span>
                                <span><?php echo $enrollment['progress_percentage']; ?>% Complete</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="chapters-overview">
                    <h2>📋 Course Content</h2>
                    <div class="chapters-grid">
                        <?php foreach ($chapters as $chapter): ?>
                        <div class="chapter-card">
                            <div class="chapter-info">
                                <h3><?php echo htmlspecialchars($chapter['title']); ?></h3>
                                <p><?php echo htmlspecialchars($chapter['description'] ?? ''); ?></p>
                            </div>
                            
                            <div class="chapter-progress">
                                <div class="progress-text">
                                    <?php echo $chapter['completed_lessons']; ?> of <?php echo $chapter['lesson_count']; ?> lessons
                                </div>
                                <div class="progress">
                                    <?php 
                                    $chapter_progress = $chapter['lesson_count'] > 0 ? 
                                        ($chapter['completed_lessons'] / $chapter['lesson_count']) * 100 : 0;
                                    ?>
                                    <div class="progress-bar" style="width: <?php echo $chapter_progress; ?>%"></div>
                                </div>
                            </div>
                            
                            <?php if ($chapter['lesson_count'] > 0): ?>
                            <?php
                            // Get first lesson of this chapter
                            $query = "SELECT id FROM course_lessons WHERE chapter_id = ? ORDER BY id LIMIT 1";
                            $stmt = $conn->prepare($query);
                            $stmt->execute([$chapter['id']]);
                            $first_lesson = $stmt->fetch(PDO::FETCH_ASSOC);
                            ?>
                            <a href="course-pro.php?id=<?php echo $course_id; ?>&lesson=<?php echo $first_lesson['id']; ?>" 
                               class="btn btn-outline chapter-btn">
                                Start Chapter
                            </a>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('active');
    }

    // Auto-hide sidebar on mobile after navigation
    document.querySelectorAll('.nav-item').forEach(item => {
        item.addEventListener('click', () => {
            if (window.innerWidth <= 768) {
                document.getElementById('sidebar').classList.remove('active');
            }
        });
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
    </script>

    <style>
    /* Additional styles for course learning interface */
    .course-sidebar {
        background: linear-gradient(180deg, #1e40af 0%, #1e3a8a 100%);
    }

    .course-info h3 {
        font-size: 1.1rem;
        margin-bottom: 1rem;
        line-height: 1.4;
    }

    .course-progress {
        margin-top: 1rem;
    }

    .progress-info {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
        font-size: 0.875rem;
        color: rgba(255, 255, 255, 0.8);
    }

    .course-navigation {
        padding: 1rem 0;
        max-height: calc(100vh - 200px);
        overflow-y: auto;
    }

    .nav-section {
        margin-bottom: 1rem;
    }

    .chapter-header {
        padding: 0.75rem 1.5rem;
        background: rgba(0, 0, 0, 0.2);
        color: white;
        font-weight: 600;
        font-size: 0.875rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .chapter-progress {
        font-size: 0.75rem;
        opacity: 0.8;
    }

    .nav-item {
        display: flex;
        align-items: center;
        padding: 0.75rem 1.5rem;
        color: rgba(255, 255, 255, 0.8);
        text-decoration: none;
        transition: all 0.3s ease;
        border-left: 3px solid transparent;
    }

    .nav-item:hover {
        background: rgba(255, 255, 255, 0.1);
        color: white;
        border-left-color: rgba(255, 255, 255, 0.3);
    }

    .nav-item.active {
        background: rgba(255, 255, 255, 0.15);
        color: white;
        border-left-color: #ffffff;
    }

    .lesson-item {
        padding-left: 2.5rem;
        font-size: 0.875rem;
    }

    .nav-icon {
        margin-right: 0.75rem;
        width: 20px;
        display: flex;
        justify-content: center;
    }

    .completed-icon {
        color: #10b981;
        font-weight: bold;
    }

    .lesson-duration {
        margin-left: auto;
        font-size: 0.75rem;
        opacity: 0.7;
    }

    .sidebar-footer {
        padding: 1rem 1.5rem;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        margin-top: auto;
    }

    .back-link {
        color: rgba(255, 255, 255, 0.8);
        text-decoration: none;
        font-size: 0.875rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .back-link:hover {
        color: white;
    }

    .learning-content {
        padding: 0;
    }

    .lesson-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        padding: 2rem;
        background: var(--bg-primary);
        border-bottom: 1px solid var(--border-color);
        box-shadow: var(--shadow-sm);
    }

    .breadcrumb {
        font-size: 0.875rem;
        color: var(--text-secondary);
        margin-bottom: 0.5rem;
    }

    .lesson-header h1 {
        font-size: 1.75rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 0.5rem;
    }

    .lesson-meta {
        display: flex;
        gap: 1rem;
        font-size: 0.875rem;
        color: var(--text-secondary);
    }

    .completion-form {
        margin: 0;
    }

    .completed-badge {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1.5rem;
        background: rgba(16, 185, 129, 0.1);
        color: var(--success-color);
        border-radius: var(--radius-md);
        font-weight: 600;
    }

    .lesson-content-area {
        padding: 2rem;
    }

    .video-container {
        margin-bottom: 2rem;
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-lg);
    }

    .video-container iframe {
        width: 100%;
        height: 400px;
        border: none;
    }

    .lesson-text {
        font-size: 1rem;
        line-height: 1.8;
        color: var(--text-primary);
        margin-bottom: 2rem;
    }

    .lesson-resources {
        background: var(--bg-tertiary);
        padding: 1.5rem;
        border-radius: var(--radius-lg);
        margin-top: 2rem;
    }

    .lesson-resources h3 {
        color: var(--text-primary);
        margin-bottom: 1rem;
    }

    .lesson-navigation {
        padding: 2rem;
        background: var(--bg-secondary);
        border-top: 1px solid var(--border-color);
    }

    .nav-buttons {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
    }

    .nav-btn {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .course-overview {
        padding: 2rem;
    }

    .course-header {
        display: flex;
        gap: 2rem;
        margin-bottom: 3rem;
        background: var(--bg-primary);
        padding: 2rem;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-md);
    }

    .course-image {
        width: 200px;
        height: 150px;
        border-radius: var(--radius-lg);
        overflow: hidden;
        flex-shrink: 0;
    }

    .course-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .placeholder-image {
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        color: white;
    }

    .course-details h1 {
        font-size: 2rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 1rem;
    }

    .course-description {
        color: var(--text-secondary);
        font-size: 1rem;
        line-height: 1.6;
        margin-bottom: 1.5rem;
    }

    .course-stats {
        display: flex;
        gap: 2rem;
    }

    .stat-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.875rem;
        color: var(--text-secondary);
    }

    .chapters-overview h2 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 1.5rem;
    }

    .chapters-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
        gap: 1.5rem;
    }

    .chapter-card {
        background: var(--bg-primary);
        padding: 1.5rem;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-md);
        border: 1px solid var(--border-color);
        transition: var(--transition);
    }

    .chapter-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
    }

    .chapter-card h3 {
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.5rem;
    }

    .chapter-card p {
        color: var(--text-secondary);
        font-size: 0.875rem;
        margin-bottom: 1rem;
    }

    .chapter-progress {
        margin-bottom: 1rem;
    }

    .progress-text {
        font-size: 0.875rem;
        color: var(--text-secondary);
        margin-bottom: 0.5rem;
    }

    .chapter-btn {
        width: 100%;
        justify-content: center;
    }

    @media (max-width: 768px) {
        .lesson-header {
            flex-direction: column;
            gap: 1rem;
        }

        .course-header {
            flex-direction: column;
            text-align: center;
        }

        .course-image {
            width: 100%;
            height: 200px;
        }

        .course-stats {
            justify-content: center;
            flex-wrap: wrap;
        }

        .chapters-grid {
            grid-template-columns: 1fr;
        }

        .nav-buttons {
            flex-direction: column;
        }

        .video-container iframe {
            height: 250px;
        }
    }
    </style>
</body>
</html>