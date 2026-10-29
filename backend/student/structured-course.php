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
$subheader_id = isset($_GET['sub']) ? $_GET['sub'] : null;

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

// Get chapters with subheaders
$query = "SELECT c.*, 
          (SELECT COUNT(*) FROM course_subheaders s WHERE s.chapter_id = c.id) as subheader_count
          FROM course_chapters c WHERE c.course_id = ? ORDER BY c.chapter_number";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$chapters = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Debug: Check if chapters exist
if (empty($chapters)) {
    // Try to get any chapters for this course
    $query = "SELECT * FROM course_chapters WHERE course_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$course_id]);
    $debug_chapters = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get subheaders for each chapter
$subheaders = [];
foreach ($chapters as $chapter) {
    $query = "SELECT * FROM course_subheaders WHERE chapter_id = ? ORDER BY subheader_number";
    $stmt = $conn->prepare($query);
    $stmt->execute([$chapter['id']]);
    $subheaders[$chapter['id']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get current content
$current_content = null;
$content_type = '';

if ($subheader_id) {
    $query = "SELECT s.*, c.title as chapter_title FROM course_subheaders s 
              JOIN course_chapters c ON s.chapter_id = c.id WHERE s.id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$subheader_id]);
    $current_content = $stmt->fetch(PDO::FETCH_ASSOC);
    $content_type = 'subheader';
} elseif ($chapter_id) {
    $query = "SELECT * FROM course_chapters WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$chapter_id]);
    $current_content = $stmt->fetch(PDO::FETCH_ASSOC);
    $content_type = 'chapter';
} elseif (!empty($chapters)) {
    $current_content = $chapters[0];
    $chapter_id = $current_content['id'];
    $content_type = 'chapter';
}

// Get completed items
$query = "SELECT section_id AS item_id, section_type AS item_type FROM user_section_progress WHERE user_id = ? AND course_id = ? AND is_completed = 1";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id'], $course_id]);
$completed_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$completed_chapters = [];
$completed_subheaders = [];
foreach ($completed_items as $item) {
    if ($item['item_type'] === 'chapter') {
        $completed_chapters[] = $item['item_id'];
    } else {
        $completed_subheaders[] = $item['item_id'];
    }
}

// Mark item as completed
if (isset($_POST['complete_item']) && $current_content) {
    $item_id = $content_type === 'subheader' ? $subheader_id : $chapter_id;
    $query = "INSERT INTO user_section_progress (user_id, course_id, section_id, section_type, is_completed, completed_at) VALUES (?, ?, ?, ?, 1, NOW()) ON DUPLICATE KEY UPDATE is_completed = 1, completed_at = NOW()";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $course_id, $item_id, $content_type]);
    
    // Calculate progress
    $total_items = count($chapters);
    foreach ($chapters as $chapter) {
        $total_items += count($subheaders[$chapter['id']]);
    }
    $completed_count = count($completed_chapters) + count($completed_subheaders) + 1;
    $progress = round(($completed_count / $total_items) * 100);
    
    $query = "UPDATE enrollments SET progress_percentage = ? WHERE user_id = ? AND course_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$progress, $_SESSION['user_id'], $course_id]);
    
    $redirect_url = $content_type === 'subheader' ? 
        "structured-course.php?id=$course_id&chapter=$chapter_id&sub=$subheader_id&completed=1" :
        "structured-course.php?id=$course_id&chapter=$chapter_id&completed=1";
    header("Location: $redirect_url");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($enrollment['title']); ?> - Structured Course</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
    body { margin: 0; font-family: Arial, sans-serif; }
    .course-layout { display: flex; height: 100vh; }
    .structure-sidebar { width: 380px; background: #2c3e50; color: white; overflow-y: auto; }
    .content-main { flex: 1; background: #f8f9fa; overflow-y: auto; padding: 2rem; }
    .chapter-section { margin-bottom: 1rem; }
    .chapter-header { padding: 1rem; background: #34495e; cursor: pointer; font-weight: bold; }
    .chapter-header.active { background: #3498db; }
    .chapter-header.completed { background: #27ae60; }
    .subheader-item { padding: 0.75rem 1.5rem; border-left: 3px solid #34495e; cursor: pointer; }
    .subheader-item:hover { background: #34495e; }
    .subheader-item.active { background: #3498db; border-left-color: white; }
    .subheader-item.completed { background: #27ae60; }
    .content-card { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); line-height: 1.8; }
    </style>
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="course-layout">
        <div class="structure-sidebar">
            <div style="padding: 2rem; border-bottom: 1px solid #34495e;">
                <h3 style="margin: 0 0 1rem 0;"><?php echo htmlspecialchars($enrollment['title']); ?></h3>
                <div style="background: #34495e; height: 8px; border-radius: 4px;">
                    <div style="background: #27ae60; height: 100%; border-radius: 4px; width: <?php echo $enrollment['progress_percentage']; ?>%;"></div>
                </div>
                <p style="margin: 0.5rem 0 0 0; font-size: 0.9rem;">Progress: <?php echo $enrollment['progress_percentage']; ?>%</p>
            </div>
            
            <?php foreach ($chapters as $chapter): ?>
            <div class="chapter-section">
                <div class="chapter-header <?php echo $chapter['id'] == $chapter_id && !$subheader_id ? 'active' : ''; ?> <?php echo in_array($chapter['id'], $completed_chapters) ? 'completed' : ''; ?>"
                     onclick="location.href='structured-course.php?id=<?php echo $course_id; ?>&chapter=<?php echo $chapter['id']; ?>'">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span>Chapter <?php echo $chapter['chapter_number']; ?>: <?php echo htmlspecialchars($chapter['title']); ?></span>
                        <?php if (in_array($chapter['id'], $completed_chapters)): ?>
                        <span>✓</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (isset($subheaders[$chapter['id']])): ?>
                <?php foreach ($subheaders[$chapter['id']] as $subheader): ?>
                <div class="subheader-item <?php echo $subheader['id'] == $subheader_id ? 'active' : ''; ?> <?php echo in_array($subheader['id'], $completed_subheaders) ? 'completed' : ''; ?>"
                     onclick="location.href='structured-course.php?id=<?php echo $course_id; ?>&chapter=<?php echo $chapter['id']; ?>&sub=<?php echo $subheader['id']; ?>'">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span><?php echo $subheader['subheader_number']; ?>. <?php echo htmlspecialchars($subheader['title']); ?></span>
                        <?php if (in_array($subheader['id'], $completed_subheaders)): ?>
                        <span>✓</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            
            <div style="padding: 1rem; border-top: 1px solid #34495e;">
                <a href="dashboard.php" style="color: #bdc3c7; text-decoration: none;">← Back to Dashboard</a>
            </div>
        </div>
        
        <div class="content-main">
            <?php if ($current_content): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <div>
                    <h1 style="color: #2c3e50; margin: 0 0 0.5rem 0;">
                        <?php if ($content_type === 'subheader'): ?>
                        <?php echo htmlspecialchars($current_content['chapter_title']); ?> - <?php echo htmlspecialchars($current_content['title']); ?>
                        <?php else: ?>
                        Chapter <?php echo $current_content['chapter_number']; ?>: <?php echo htmlspecialchars($current_content['title']); ?>
                        <?php endif; ?>
                    </h1>
                </div>
                <?php 
                $is_completed = $content_type === 'subheader' ? 
                    in_array($subheader_id, $completed_subheaders) : 
                    in_array($chapter_id, $completed_chapters);
                ?>
                <?php if (!$is_completed): ?>
                <form method="POST" style="margin: 0;">
                    <button type="submit" name="complete_item" class="btn btn-success">Mark Complete</button>
                </form>
                <?php else: ?>
                <span style="color: #27ae60; font-weight: bold; font-size: 1.1rem;">✓ Completed</span>
                <?php endif; ?>
            </div>
            
            <?php if (isset($_GET['completed'])): ?>
            <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 4px; margin-bottom: 2rem;">
                Content marked as completed!
            </div>
            <?php endif; ?>
            
            <div class="content-card">
                <?php echo nl2br(htmlspecialchars($current_content['content'])); ?>
            </div>
            <?php else: ?>
            <div class="content-card" style="text-align: center;">
                <h3>No content available</h3>
                <p>Course content is being processed.</p>
                <?php if (isset($debug_chapters)): ?>
                <div style="background: #f8f9fa; padding: 1rem; margin: 1rem 0; text-align: left;">
                    <strong>Debug Info:</strong><br>
                    Course ID: <?php echo $course_id; ?><br>
                    Chapters found: <?php echo count($debug_chapters); ?><br>
                    <?php foreach ($debug_chapters as $ch): ?>
                    - Chapter <?php echo $ch['chapter_number']; ?>: <?php echo htmlspecialchars($ch['title']); ?><br>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>