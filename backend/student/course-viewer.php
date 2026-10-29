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
$module_id = isset($_GET['module']) ? $_GET['module'] : 1;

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

// Create course modules if they don't exist
$query = "SELECT COUNT(*) FROM course_modules WHERE course_id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$module_count = $stmt->fetchColumn();

if ($module_count == 0) {
    // Create default modules for PDF-based course
    $modules = [
        ['title' => 'Introduction', 'content' => 'Course introduction and overview'],
        ['title' => 'Module 1', 'content' => 'First learning module'],
        ['title' => 'Module 2', 'content' => 'Second learning module'],
        ['title' => 'Module 3', 'content' => 'Third learning module'],
        ['title' => 'Conclusion', 'content' => 'Course summary and conclusion']
    ];
    
    foreach ($modules as $index => $module) {
        $query = "INSERT INTO course_modules (course_id, module_number, title, description, created_at) VALUES (?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($query);
        $stmt->execute([$course_id, $index + 1, $module['title'], $module['content']]);
    }
}

// Get course modules
$query = "SELECT * FROM course_modules WHERE course_id = ? ORDER BY module_number";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$modules = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current module
$current_module = null;
foreach ($modules as $module) {
    if ($module['module_number'] == $module_id) {
        $current_module = $module;
        break;
    }
}

// Get user progress
$query = "SELECT module_id FROM user_module_progress WHERE user_id = ? AND course_id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id'], $course_id]);
$completed_modules = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Mark module as completed
if (isset($_POST['complete_module'])) {
    $query = "INSERT IGNORE INTO user_module_progress (user_id, course_id, module_id, completed_at) VALUES (?, ?, ?, NOW())";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $course_id, $current_module['id']]);
    
    // Update enrollment progress
    $progress = round((count($completed_modules) + 1) / count($modules) * 100);
    $query = "UPDATE enrollments SET progress_percentage = ? WHERE user_id = ? AND course_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$progress, $_SESSION['user_id'], $course_id]);
    
    header("Location: course-viewer.php?id=$course_id&module=$module_id&completed=1");
    exit();
}

$total_modules = count($modules);
$completed_count = count($completed_modules);
$progress_percentage = $total_modules > 0 ? round(($completed_count / $total_modules) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($enrollment['title']); ?> - GIRA E-Learning</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
    .course-layout { display: flex; min-height: 100vh; }
    .course-sidebar { width: 300px; background: #2c3e50; color: white; padding: 1rem; }
    .course-content { flex: 1; padding: 2rem; }
    .module-item { padding: 0.75rem; margin: 0.5rem 0; border-radius: 5px; cursor: pointer; }
    .module-item.active { background: #34495e; }
    .module-item.completed { background: #27ae60; }
    .pdf-viewer { width: 100%; height: 500px; border: 1px solid #ddd; border-radius: 8px; margin: 1rem 0; }
    .progress-circle { width: 60px; height: 60px; border-radius: 50%; background: conic-gradient(#27ae60 0deg, #27ae60 <?php echo $progress_percentage * 3.6; ?>deg, #ecf0f1 <?php echo $progress_percentage * 3.6; ?>deg); display: flex; align-items: center; justify-content: center; margin: 1rem auto; }
    .progress-inner { width: 45px; height: 45px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }
    </style>
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="course-layout">
        <div class="course-sidebar">
            <h3><?php echo htmlspecialchars($enrollment['title']); ?></h3>
            
            <div class="progress-circle">
                <div class="progress-inner"><?php echo $progress_percentage; ?>%</div>
            </div>
            
            <p style="text-align: center; margin-bottom: 2rem;">
                <?php echo $completed_count; ?> of <?php echo $total_modules; ?> modules completed
            </p>
            
            <div>
                <?php foreach ($modules as $module): ?>
                <div class="module-item <?php echo $module['module_number'] == $module_id ? 'active' : ''; ?> <?php echo in_array($module['id'], $completed_modules) ? 'completed' : ''; ?>"
                     onclick="location.href='course-viewer.php?id=<?php echo $course_id; ?>&module=<?php echo $module['module_number']; ?>'">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span><?php echo htmlspecialchars($module['title']); ?></span>
                        <?php if (in_array($module['id'], $completed_modules)): ?>
                        <span>✓</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid #34495e;">
                <a href="dashboard.php" style="color: #bdc3c7; text-decoration: none;">← Back to Dashboard</a>
            </div>
        </div>
        
        <div class="course-content">
            <?php if ($current_module): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <div>
                    <h1 style="color: #667eea;"><?php echo htmlspecialchars($current_module['title']); ?></h1>
                    <p style="color: #666;">Module <?php echo $current_module['module_number']; ?> of <?php echo $total_modules; ?></p>
                </div>
                <?php if (!in_array($current_module['id'], $completed_modules)): ?>
                <form method="POST">
                    <button type="submit" name="complete_module" class="btn btn-success">Mark as Complete</button>
                </form>
                <?php else: ?>
                <span style="color: #27ae60; font-weight: bold;">✓ Completed</span>
                <?php endif; ?>
            </div>
            
            <?php if (isset($_GET['completed'])): ?>
            <div class="alert alert-success">Module marked as completed!</div>
            <?php endif; ?>
            
            <?php if ($enrollment['file_path']): ?>
            <div class="card">
                <h3>Course Material</h3>
                <iframe src="../<?php echo htmlspecialchars($enrollment['file_path']); ?>" class="pdf-viewer"></iframe>
                <div style="text-align: center; margin-top: 1rem;">
                    <a href="../<?php echo htmlspecialchars($enrollment['file_path']); ?>" target="_blank" class="btn btn-secondary">Open PDF in New Tab</a>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="card">
                <h3>Module Content</h3>
                <p><?php echo nl2br(htmlspecialchars($current_module['description'])); ?></p>
            </div>
            
            <div style="display: flex; justify-content: space-between; margin-top: 2rem;">
                <?php if ($module_id > 1): ?>
                <a href="course-viewer.php?id=<?php echo $course_id; ?>&module=<?php echo $module_id - 1; ?>" class="btn btn-secondary">← Previous Module</a>
                <?php else: ?>
                <div></div>
                <?php endif; ?>
                
                <?php if ($module_id < $total_modules): ?>
                <a href="course-viewer.php?id=<?php echo $course_id; ?>&module=<?php echo $module_id + 1; ?>" class="btn">Next Module →</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>