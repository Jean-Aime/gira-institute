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
    
    header("Location: simple-course.php?id=$course_id&chapter=$chapter_id&completed=1");
    exit();
}

$progress = count($chapters) > 0 ? round(count($completed_chapters) / count($chapters) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($enrollment['title']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
    body { margin: 0; font-family: Arial, sans-serif; }
    .course-layout { display: flex; height: 100vh; }
    .sidebar { width: 300px; background: #2c3e50; color: white; overflow-y: auto; }
    .content { flex: 1; padding: 2rem; overflow-y: auto; }
    .chapter-item { padding: 1rem; cursor: pointer; border-bottom: 1px solid #34495e; }
    .chapter-item:hover { background: #34495e; }
    .chapter-item.active { background: #3498db; }
    .chapter-item.completed { background: #27ae60; }
    </style>
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="course-layout">
        <div class="sidebar">
            <div style="padding: 2rem; border-bottom: 1px solid #34495e;">
                <h3><?php echo htmlspecialchars($enrollment['title']); ?></h3>
                <div style="background: #34495e; height: 8px; border-radius: 4px; margin: 1rem 0;">
                    <div style="background: #27ae60; height: 100%; border-radius: 4px; width: <?php echo $progress; ?>%;"></div>
                </div>
                <p><?php echo count($completed_chapters); ?> of <?php echo count($chapters); ?> completed</p>
            </div>
            
            <?php if (!empty($chapters)): ?>
            <?php foreach ($chapters as $chapter): ?>
            <div class="chapter-item <?php echo $chapter['id'] == $chapter_id ? 'active' : ''; ?> <?php echo in_array($chapter['id'], $completed_chapters) ? 'completed' : ''; ?>"
                 onclick="location.href='simple-course.php?id=<?php echo $course_id; ?>&chapter=<?php echo $chapter['id']; ?>'">
                <div style="display: flex; justify-content: space-between;">
                    <span>Chapter <?php echo $chapter['chapter_number']; ?>: <?php echo htmlspecialchars($chapter['title']); ?></span>
                    <?php if (in_array($chapter['id'], $completed_chapters)): ?>
                    <span>✓</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div style="padding: 2rem; text-align: center; color: #bdc3c7;">
                <p>No chapters found</p>
                <p>Course ID: <?php echo $course_id; ?></p>
            </div>
            <?php endif; ?>
            
            <div style="padding: 1rem;">
                <a href="dashboard.php" style="color: #bdc3c7; text-decoration: none;">← Back</a>
            </div>
        </div>
        
        <div class="content">
            <?php if ($current_chapter): ?>
            <div style="display: flex; justify-content: space-between; margin-bottom: 2rem;">
                <h1>Chapter <?php echo $current_chapter['chapter_number']; ?>: <?php echo htmlspecialchars($current_chapter['title']); ?></h1>
                <?php if (!in_array($current_chapter['id'], $completed_chapters)): ?>
                <form method="POST">
                    <button type="submit" name="complete_chapter" class="btn btn-success">Complete</button>
                </form>
                <?php else: ?>
                <span style="color: #27ae60; font-weight: bold;">✓ Completed</span>
                <?php endif; ?>
            </div>
            
            <?php if (isset($_GET['completed'])): ?>
            <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 4px; margin-bottom: 2rem;">
                Chapter completed!
            </div>
            <?php endif; ?>
            
            <div style="background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); line-height: 1.8;">
                <?php echo nl2br(htmlspecialchars($current_chapter['content'])); ?>
            </div>
            <?php else: ?>
            <div style="text-align: center; padding: 3rem;">
                <h3>No content available</h3>
                <p>Chapters found: <?php echo count($chapters); ?></p>
                <p>Course ID: <?php echo $course_id; ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>