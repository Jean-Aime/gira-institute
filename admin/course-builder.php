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

$course_id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get course
$query = "SELECT * FROM courses WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: courses.php');
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_chapter'])) {
        $title = $_POST['chapter_title'];
        $content = $_POST['chapter_content'];
        
        // Get next chapter number
        $query = "SELECT MAX(chapter_number) as max_num FROM course_chapters WHERE course_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$course_id]);
        $max_num = $stmt->fetch(PDO::FETCH_ASSOC)['max_num'] ?? 0;
        
        $query = "INSERT INTO course_chapters (course_id, chapter_number, title, content, created_at) VALUES (?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($query);
        $stmt->execute([$course_id, $max_num + 1, $title, $content]);
        
        $success_message = "Chapter added successfully!";
    }
    
    if (isset($_POST['add_lesson'])) {
        $chapter_id = $_POST['chapter_id'];
        $title = $_POST['lesson_title'];
        $content = $_POST['lesson_content'];
        $video_url = $_POST['video_url'] ?? '';
        $duration = $_POST['duration'] ?? 0;
        
        // Get next lesson number
        $query = "SELECT MAX(lesson_number) as max_num FROM course_lessons WHERE chapter_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$chapter_id]);
        $max_num = $stmt->fetch(PDO::FETCH_ASSOC)['max_num'] ?? 0;
        
        $query = "INSERT INTO course_lessons (chapter_id, lesson_number, title, content, video_url, duration, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($query);
        $stmt->execute([$chapter_id, $max_num + 1, $title, $content, $video_url, $duration]);
        
        // Update chapter lesson count
        $query = "UPDATE course_chapters SET lesson_count = (SELECT COUNT(*) FROM course_lessons WHERE chapter_id = ?) WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$chapter_id, $chapter_id]);
        
        $success_message = "Lesson added successfully!";
    }
}

// Get chapters with lessons
$query = "SELECT * FROM course_chapters WHERE course_id = ? ORDER BY chapter_number";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$chapters = $stmt->fetchAll(PDO::FETCH_ASSOC);

$lessons = [];
foreach ($chapters as $chapter) {
    $query = "SELECT * FROM course_lessons WHERE chapter_id = ? ORDER BY lesson_number";
    $stmt = $conn->prepare($query);
    $stmt->execute([$chapter['id']]);
    $lessons[$chapter['id']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Builder - <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($course['title']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
    .builder-container { display: flex; gap: 2rem; }
    .content-tree { width: 300px; background: #f8f9fa; padding: 1rem; border-radius: 8px; }
    .builder-main { flex: 1; }
    .chapter-item { margin-bottom: 1rem; padding: 1rem; background: white; border-radius: 4px; border-left: 4px solid #667eea; }
    .lesson-item { margin: 0.5rem 0 0.5rem 1rem; padding: 0.5rem; background: #f8f9fa; border-radius: 4px; font-size: 0.9rem; }
    .form-section { background: white; padding: 2rem; border-radius: 8px; margin-bottom: 2rem; }
    </style>
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <div style="display: flex; justify-content: space-between; margin-bottom: 2rem;">
                <h1 style="color: #667eea;"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($course['title']); ?></h1>
                <a href="courses.php" class="btn btn-secondary">Back to Courses</a>
            </div>
            
            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (isset($success_message)): ?>
            <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 4px; margin-bottom: 2rem;">
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $success_message; ?>
            </div>
            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
            
            <div class="builder-container">
                <div class="content-tree">
                    <h3>Course Structure</h3>
                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (empty($chapters)): ?>
                    <p style="color: #666; font-style: italic;">No chapters yet. Add your first chapter below.</p>
                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 else: ?>
                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($chapters as $chapter): ?>
                    <div class="chapter-item">
                        <strong>Chapter <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $chapter['chapter_number']; ?>: <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($chapter['title']); ?></strong>
                        <div style="font-size: 0.8rem; color: #666; margin-top: 0.25rem;">
                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $chapter['lesson_count']; ?> lessons
                        </div>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (isset($lessons[$chapter['id']])): ?>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($lessons[$chapter['id']] as $lesson): ?>
                        <div class="lesson-item">
                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $lesson['lesson_number']; ?>. <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($lesson['title']); ?>
                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if ($lesson['duration']): ?>
                            <span style="color: #666;">(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $lesson['duration']; ?>min)</span>
                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                        </div>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endforeach; ?>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                    </div>
                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endforeach; ?>
                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                </div>
                
                <div class="builder-main">
                    <!-- Add Chapter Form -->
                    <div class="form-section">
                        <h3>Add New Chapter</h3>
                        <form method="POST">
                            <div class="form-group">
                                <label>Chapter Title</label>
                                <input type="text" name="chapter_title" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Chapter Content</label>
                                <textarea name="chapter_content" class="form-control" rows="4" placeholder="Describe what this chapter covers..."></textarea>
                            </div>
                            <button type="submit" name="add_chapter" class="btn">Add Chapter</button>
                        </form>
                    </div>
                    
                    <!-- Add Lesson Form -->
                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (!empty($chapters)): ?>
                    <div class="form-section">
                        <h3>Add New Lesson</h3>
                        <form method="POST">
                            <div class="form-group">
                                <label>Select Chapter</label>
                                <select name="chapter_id" class="form-control" required>
                                    <option value="">Choose chapter...</option>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($chapters as $chapter): ?>
                                    <option value="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $chapter['id']; ?>">
                                        Chapter <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $chapter['chapter_number']; ?>: <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($chapter['title']); ?>
                                    </option>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Lesson Title</label>
                                <input type="text" name="lesson_title" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Lesson Content</label>
                                <textarea name="lesson_content" class="form-control" rows="6" placeholder="Enter the lesson content, instructions, or description..."></textarea>
                            </div>
                            <div class="form-group">
                                <label>Video URL (Optional)</label>
                                <input type="url" name="video_url" class="form-control" placeholder="https://youtube.com/watch?v=...">
                            </div>
                            <div class="form-group">
                                <label>Duration (minutes)</label>
                                <input type="number" name="duration" class="form-control" min="0" placeholder="30">
                            </div>
                            <button type="submit" name="add_lesson" class="btn">Add Lesson</button>
                        </form>
                    </div>
                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>