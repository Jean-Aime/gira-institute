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

$course_id = isset($_GET['id']) ? $_GET['id'] : 0;
$chapter_id = isset($_GET['chapter']) ? $_GET['chapter'] : null;

// Verify enrollment
$query = "SELECT e.*, c.title, c.description, c.file_path FROM enrollments e 
          JOIN courses c ON e.course_id = c.id 
          WHERE e.user_id = ? AND e.course_id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id'], $course_id]);
$enrollment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$enrollment) {
    header('Location: dashboard.php');
    exit();
}

// Get course chapters
$query = "SELECT * FROM course_chapters WHERE course_id = ? ORDER BY chapter_number";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$chapters = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current chapter
$current_chapter = null;
if ($chapter_id) {
    foreach ($chapters as $chapter) {
        if ($chapter['id'] == $chapter_id) {
            $current_chapter = $chapter;
            break;
        }
    }
} else if (!empty($chapters)) {
    $current_chapter = $chapters[0];
    $chapter_id = $current_chapter['id'];
}

// Get completed chapters
$query = "SELECT section_id FROM user_section_progress WHERE user_id = ? AND course_id = ? AND section_type = 'chapter' AND is_completed = 1";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id'], $course_id]);
$completed_chapters = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Mark chapter as completed
if (isset($_POST['complete_chapter']) && $current_chapter) {
    $query = "INSERT INTO user_section_progress (user_id, course_id, section_id, section_type, is_completed, completed_at) VALUES (?, ?, ?, 'chapter', 1, NOW()) ON DUPLICATE KEY UPDATE is_completed = 1, completed_at = NOW()";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $course_id, $current_chapter['id']]);
    
    // Update enrollment progress
    $progress = round((count($completed_chapters) + 1) / count($chapters) * 100);
    $query = "UPDATE enrollments SET progress_percentage = ? WHERE user_id = ? AND course_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$progress, $_SESSION['user_id'], $course_id]);
    
    header("Location: course-reader.php?id=$course_id&chapter=$chapter_id&completed=1");
    exit();
}

$progress_percentage = count($chapters) > 0 ? round(count($completed_chapters) / count($chapters) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($enrollment['title']); ?> - GIRA E-Learning</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
    .reader-layout { display: flex; min-height: 100vh; }
    .chapter-sidebar { width: 320px; background: #2c3e50; color: white; overflow-y: auto; }
    .content-area { flex: 1; display: flex; flex-direction: column; }
    .pdf-section { height: 60vh; border-bottom: 1px solid #ddd; }
    .chapter-content { flex: 1; padding: 2rem; background: #f8f9fa; }
    .chapter-item { padding: 1rem; margin: 0.5rem; border-radius: 8px; cursor: pointer; transition: all 0.3s; }
    .chapter-item:hover { background: #34495e; }
    .chapter-item.active { background: #3498db; }
    .chapter-item.completed { background: #27ae60; }
    .progress-header { padding: 2rem; border-bottom: 1px solid #34495e; text-align: center; }
    .progress-ring { width: 80px; height: 80px; margin: 0 auto 1rem; }
    </style>
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="reader-layout">
        <div class="chapter-sidebar">
            <div class="progress-header">
                <h3><?php echo htmlspecialchars($enrollment['title']); ?></h3>
                <div class="progress-ring">
                    <svg width="80" height="80">
                        <circle cx="40" cy="40" r="35" stroke="#34495e" stroke-width="8" fill="none"/>
                        <circle cx="40" cy="40" r="35" stroke="#27ae60" stroke-width="8" fill="none"
                                stroke-dasharray="<?php echo 2 * pi() * 35; ?>"
                                stroke-dashoffset="<?php echo 2 * pi() * 35 * (1 - $progress_percentage / 100); ?>"
                                transform="rotate(-90 40 40)"/>
                    </svg>
                    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); font-weight: bold;">
                        <?php echo $progress_percentage; ?>%
                    </div>
                </div>
                <p><?php echo count($completed_chapters); ?> of <?php echo count($chapters); ?> completed</p>
            </div>
            
            <div style="padding: 1rem;">
                <?php foreach ($chapters as $chapter): ?>
                <div class="chapter-item <?php echo $chapter['id'] == $chapter_id ? 'active' : ''; ?> <?php echo in_array($chapter['id'], $completed_chapters) ? 'completed' : ''; ?>"
                     onclick="location.href='course-reader.php?id=<?php echo $course_id; ?>&chapter=<?php echo $chapter['id']; ?>'">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="font-weight: bold; margin-bottom: 0.25rem;">
                                Chapter <?php echo $chapter['chapter_number']; ?>
                            </div>
                            <div style="font-size: 0.9rem; opacity: 0.9;">
                                <?php echo htmlspecialchars($chapter['title']); ?>
                            </div>
                        </div>
                        <?php if (in_array($chapter['id'], $completed_chapters)): ?>
                        <span style="font-size: 1.2rem;">✓</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div style="padding: 1rem; border-top: 1px solid #34495e;">
                <a href="dashboard.php" style="color: #bdc3c7; text-decoration: none;">← Back to Dashboard</a>
            </div>
        </div>
        
        <div class="content-area">
            <?php if ($enrollment['file_path']): ?>
            <div class="pdf-section">
                <iframe src="../<?php echo htmlspecialchars($enrollment['file_path']); ?>" 
                        width="100%" height="100%" frameborder="0"></iframe>
            </div>
            <?php endif; ?>
            
            <div class="chapter-content">
                <?php if ($current_chapter): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <div>
                        <h2 style="color: #2c3e50; margin-bottom: 0.5rem;">
                            Chapter <?php echo $current_chapter['chapter_number']; ?>: <?php echo htmlspecialchars($current_chapter['title']); ?>
                        </h2>
                    </div>
                    <?php if (!in_array($current_chapter['id'], $completed_chapters)): ?>
                    <form method="POST">
                        <button type="submit" name="complete_chapter" class="btn btn-success">Mark as Complete</button>
                    </form>
                    <?php else: ?>
                    <span style="color: #27ae60; font-weight: bold; font-size: 1.1rem;">✓ Completed</span>
                    <?php endif; ?>
                </div>
                
                <?php if (isset($_GET['completed'])): ?>
                <div class="alert alert-success">Chapter marked as completed!</div>
                <?php endif; ?>
                
                <div class="card">
                    <div style="line-height: 1.8; font-size: 1.1rem;">
                        <?php echo nl2br(htmlspecialchars($current_chapter['content'])); ?>
                    </div>
                </div>
                
                <div style="display: flex; justify-content: space-between; margin-top: 2rem;">
                    <?php 
                    $prev_chapter = null;
                    $next_chapter = null;
                    for ($i = 0; $i < count($chapters); $i++) {
                        if ($chapters[$i]['id'] == $chapter_id) {
                            $prev_chapter = $i > 0 ? $chapters[$i-1] : null;
                            $next_chapter = $i < count($chapters)-1 ? $chapters[$i+1] : null;
                            break;
                        }
                    }
                    ?>
                    
                    <?php if ($prev_chapter): ?>
                    <a href="course-reader.php?id=<?php echo $course_id; ?>&chapter=<?php echo $prev_chapter['id']; ?>" class="btn btn-secondary">← Previous Chapter</a>
                    <?php else: ?>
                    <div></div>
                    <?php endif; ?>
                    
                    <?php if ($next_chapter): ?>
                    <a href="course-reader.php?id=<?php echo $course_id; ?>&chapter=<?php echo $next_chapter['id']; ?>" class="btn">Next Chapter →</a>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div class="card" style="text-align: center;">
                    <h3>No chapters available</h3>
                    <p>Course content is being processed. Please check back later.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>