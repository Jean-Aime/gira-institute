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

// Get chapters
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

// Mark chapter complete
if (isset($_POST['complete_chapter']) && $current_chapter) {
    $query = "INSERT INTO user_section_progress (user_id, course_id, section_id, section_type, is_completed, completed_at) VALUES (?, ?, ?, 'chapter', 1, NOW()) ON DUPLICATE KEY UPDATE is_completed = 1, completed_at = NOW()";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $course_id, $current_chapter['id']]);
    
    $progress = round((count($completed_chapters) + 1) / count($chapters) * 100);
    $query = "UPDATE enrollments SET progress_percentage = ? WHERE user_id = ? AND course_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$progress, $_SESSION['user_id'], $course_id]);
    
    header("Location: pdf-course.php?id=$course_id&chapter=$chapter_id&completed=1");
    exit();
}

$progress = count($chapters) > 0 ? round(count($completed_chapters) / count($chapters) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($enrollment['title']); ?> - Course</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
    body { margin: 0; font-family: Arial, sans-serif; }
    .course-container { display: flex; height: 100vh; }
    .chapters-sidebar { width: 350px; background: #2c3e50; color: white; overflow-y: auto; }
    .content-area { flex: 1; background: #f8f9fa; overflow-y: auto; padding: 2rem; }
    .chapter-item { padding: 1rem; border-bottom: 1px solid #34495e; cursor: pointer; transition: background 0.3s; }
    .chapter-item:hover { background: #34495e; }
    .chapter-item.active { background: #3498db; }
    .chapter-item.completed { background: #27ae60; }
    .progress-bar { width: 100%; height: 8px; background: #34495e; border-radius: 4px; margin: 1rem 0; }
    .progress-fill { height: 100%; background: #27ae60; border-radius: 4px; transition: width 0.3s; }
    .chapter-content { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); line-height: 1.8; }
    </style>
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="course-container">
        <div class="chapters-sidebar">
            <div style="padding: 2rem; border-bottom: 1px solid #34495e;">
                <h3 style="margin: 0 0 1rem 0;"><?php echo htmlspecialchars($enrollment['title']); ?></h3>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
                </div>
                <p style="margin: 0; font-size: 0.9rem;"><?php echo count($completed_chapters); ?> of <?php echo count($chapters); ?> chapters completed (<?php echo $progress; ?>%)</p>
            </div>
            
            <?php foreach ($chapters as $chapter): ?>
            <div class="chapter-item <?php echo $chapter['id'] == $chapter_id ? 'active' : ''; ?> <?php echo in_array($chapter['id'], $completed_chapters) ? 'completed' : ''; ?>"
                 onclick="location.href='pdf-course.php?id=<?php echo $course_id; ?>&chapter=<?php echo $chapter['id']; ?>'">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div style="font-weight: bold; margin-bottom: 0.25rem;">Chapter <?php echo $chapter['chapter_number']; ?></div>
                        <div style="font-size: 0.9rem; opacity: 0.9;"><?php echo htmlspecialchars($chapter['title']); ?></div>
                    </div>
                    <?php if (in_array($chapter['id'], $completed_chapters)): ?>
                    <span style="font-size: 1.2rem;">✓</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            
            <div style="padding: 1rem; border-top: 1px solid #34495e;">
                <a href="dashboard.php" style="color: #bdc3c7; text-decoration: none;">← Back to Dashboard</a>
            </div>
        </div>
        
        <div class="content-area">
            <?php if ($current_chapter): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <div>
                    <h1 style="color: #2c3e50; margin: 0 0 0.5rem 0;">Chapter <?php echo $current_chapter['chapter_number']; ?>: <?php echo htmlspecialchars($current_chapter['title']); ?></h1>
                </div>
                <?php if (!in_array($current_chapter['id'], $completed_chapters)): ?>
                <form method="POST" style="margin: 0;">
                    <button type="submit" name="complete_chapter" class="btn btn-success">Mark Complete</button>
                </form>
                <?php else: ?>
                <span style="color: #27ae60; font-weight: bold; font-size: 1.1rem;">✓ Completed</span>
                <?php endif; ?>
            </div>
            
            <?php if (isset($_GET['completed'])): ?>
            <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 4px; margin-bottom: 2rem;">
                Chapter marked as completed!
            </div>
            <?php endif; ?>
            
            <div class="chapter-content">
                <?php echo nl2br(htmlspecialchars($current_chapter['content'])); ?>
            </div>
            
            <div style="display: flex; justify-content: space-between; margin-top: 2rem;">
                <?php 
                $prev = $next = null;
                for ($i = 0; $i < count($chapters); $i++) {
                    if ($chapters[$i]['id'] == $chapter_id) {
                        $prev = $i > 0 ? $chapters[$i-1] : null;
                        $next = $i < count($chapters)-1 ? $chapters[$i+1] : null;
                        break;
                    }
                }
                ?>
                
                <?php if ($prev): ?>
                <a href="pdf-course.php?id=<?php echo $course_id; ?>&chapter=<?php echo $prev['id']; ?>" class="btn btn-secondary">← Previous</a>
                <?php else: ?>
                <div></div>
                <?php endif; ?>
                
                <?php if ($next): ?>
                <a href="pdf-course.php?id=<?php echo $course_id; ?>&chapter=<?php echo $next['id']; ?>" class="btn">Next →</a>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="chapter-content" style="text-align: center;">
                <h3>No chapters available</h3>
                <p>Course content is being processed.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>