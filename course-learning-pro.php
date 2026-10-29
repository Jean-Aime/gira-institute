<?php
require_once __DIR__ . '/includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

// Verify enrollment
$query = "SELECT e.*, c.title, c.description, c.image_url, c.duration 
          FROM enrollments e
          JOIN courses c ON e.course_id = c.id
          WHERE e.user_id = ? AND e.course_id = ? AND e.access_granted = 1";
$stmt = $conn->prepare($query);
$stmt->execute([$user_id, $course_id]);
$enrollment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$enrollment) {
    header('Location: dashboard.php');
    exit();
}

// Handle progress updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid request']);
        exit();
    }
    
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'mark_complete') {
        $lesson_id = intval($_POST['lesson_id']);
        
        // Check if already completed
        $query = "SELECT id FROM user_section_progress WHERE user_id = ? AND section_id = ? AND section_type = 'subheader'";
        $stmt = $conn->prepare($query);
        $stmt->execute([$user_id, $lesson_id]);
        
        if (!$stmt->fetch()) {
            $query = "INSERT INTO user_section_progress (user_id, course_id, section_id, section_type, is_completed, completed_at) VALUES (?, ?, ?, 'subheader', 1, NOW())";
            $stmt = $conn->prepare($query);
            $stmt->execute([$user_id, $course_id, $lesson_id]);
        }
        
        // Update enrollment progress
        $query = "SELECT COUNT(*) as total FROM course_subheaders WHERE course_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$course_id]);
        $total = $stmt->fetch()['total'];
        
        $query = "SELECT COUNT(*) as completed FROM user_section_progress WHERE user_id = ? AND course_id = ? AND is_completed = 1";
        $stmt = $conn->prepare($query);
        $stmt->execute([$user_id, $course_id]);
        $completed = $stmt->fetch()['completed'];
        
        $progress = $total > 0 ? round(($completed / $total) * 100) : 0;
        
        $query = "UPDATE enrollments SET progress_percentage = ?, last_accessed = NOW() WHERE user_id = ? AND course_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$progress, $user_id, $course_id]);
        
        echo json_encode(['success' => true, 'progress' => $progress]);
        exit();
    }
}

// Get scheduled Zoom classes for this course (only for selected students)
$upcoming_classes = [];
try {
    $query = "SELECT zc.* FROM zoom_classes zc 
              JOIN zoom_class_students zcs ON zc.id = zcs.class_id
              WHERE zc.course_id = ? AND zcs.student_id = ? AND zc.is_active = 1 
              AND zc.scheduled_datetime >= NOW() 
              ORDER BY zc.scheduled_datetime ASC";
    $stmt = $conn->prepare($query);
    $stmt->execute([$course_id, $user_id]);
    $upcoming_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Zoom classes table doesn't exist yet
}

// Get course structure
$query = "SELECT * FROM course_chapters WHERE course_id = ? AND is_active = 1 ORDER BY display_order, chapter_number";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$modules = $stmt->fetchAll(PDO::FETCH_ASSOC);

$course_structure = [];
$total_lessons = 0;
$completed_lessons = 0;

foreach ($modules as $module) {
    $query = "SELECT cs.*, 
              (SELECT COUNT(*) FROM user_section_progress WHERE section_id = cs.id AND section_type = 'subheader' AND user_id = ? AND is_completed = 1) as is_completed,
              (SELECT video_url FROM course_lessons WHERE chapter_id = cs.id LIMIT 1) as video_url
              FROM course_subheaders cs 
              WHERE cs.chapter_id = ? AND cs.is_active = 1 ORDER BY cs.display_order, cs.subheader_number";
    $stmt = $conn->prepare($query);
    $stmt->execute([$user_id, $module['id']]);
    $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($lessons as $lesson) {
        $total_lessons++;
        if ($lesson['is_completed']) $completed_lessons++;
    }
    
    $course_structure[] = ['module' => $module, 'lessons' => $lessons];
}

$progress = $total_lessons > 0 ? round(($completed_lessons / $total_lessons) * 100) : 0;

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Update last accessed
$query = "UPDATE enrollments SET last_accessed = NOW() WHERE user_id = ? AND course_id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$user_id, $course_id]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($enrollment['title']); ?> - Learn</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://vjs.zencdn.net/8.0.4/video-js.css">
    <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #f8fafc;
        color: #2d3748;
        line-height: 1.6;
    }
    
    .learning-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 1rem 0;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        position: sticky;
        top: 0;
        z-index: 100;
    }
    
    .header-content {
        max-width: 1400px;
        margin: 0 auto;
        padding: 0 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .course-info h1 {
        font-size: 1.5rem;
        margin-bottom: 0.25rem;
    }
    
    .course-meta {
        opacity: 0.9;
        font-size: 0.9rem;
        display: flex;
        gap: 1rem;
        align-items: center;
    }
    
    .progress-circle {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: conic-gradient(#48bb78 0deg, #48bb78 <?php echo $progress * 3.6; ?>deg, rgba(255,255,255,0.2) <?php echo $progress * 3.6; ?>deg);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 0.9rem;
    }
    
    .learning-container {
        max-width: 1400px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: 350px 1fr;
        gap: 0;
        min-height: calc(100vh - 80px);
    }
    
    .sidebar {
        background: white;
        border-right: 1px solid #e2e8f0;
        overflow-y: auto;
        max-height: calc(100vh - 80px);
    }
    
    .sidebar-header {
        padding: 1.5rem;
        border-bottom: 1px solid #e2e8f0;
        background: #f7fafc;
    }
    
    .progress-stats {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        margin-top: 1rem;
    }
    
    .stat-item {
        text-align: center;
        padding: 1rem;
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .stat-number {
        font-size: 1.5rem;
        font-weight: bold;
        color: #667eea;
    }
    
    .stat-label {
        font-size: 0.8rem;
        color: #718096;
        margin-top: 0.25rem;
    }
    
    .module-list {
        padding: 1rem;
    }
    
    .module-item {
        margin-bottom: 1rem;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        overflow: hidden;
        background: white;
    }
    
    .module-header {
        padding: 1rem;
        background: #f7fafc;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid #e2e8f0;
        transition: background 0.2s;
    }
    
    .module-header:hover { background: #edf2f7; }
    .module-header.active { background: #667eea; color: white; }
    
    .lesson-list {
        display: none;
        background: white;
    }
    
    .lesson-list.show { display: block; }
    
    .lesson-item {
        padding: 1rem;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.2s;
        position: relative;
    }
    
    .lesson-item:hover { background: #f7fafc; }
    .lesson-item.active { background: #edf2f7; border-left: 4px solid #667eea; }
    .lesson-item.completed { background: #f0fff4; border-left: 4px solid #48bb78; }
    
    .lesson-content {
        flex: 1;
    }
    
    .lesson-title {
        font-weight: 500;
        margin-bottom: 0.25rem;
    }
    
    .lesson-meta {
        font-size: 0.8rem;
        color: #718096;
        display: flex;
        gap: 1rem;
        align-items: center;
    }
    
    .lesson-status {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
    }
    
    .lesson-status.completed {
        background: #48bb78;
        color: white;
    }
    
    .lesson-status.current {
        background: #667eea;
        color: white;
    }
    
    .lesson-status.pending {
        background: #e2e8f0;
        color: #718096;
    }
    
    .main-content {
        background: white;
        overflow-y: auto;
        max-height: calc(100vh - 80px);
    }
    
    .content-header {
        padding: 2rem;
        border-bottom: 1px solid #e2e8f0;
        background: white;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    
    .content-title {
        font-size: 1.8rem;
        margin-bottom: 0.5rem;
        color: #2d3748;
    }
    
    .content-meta {
        display: flex;
        gap: 2rem;
        align-items: center;
        color: #718096;
        font-size: 0.9rem;
    }
    
    .video-container {
        position: relative;
        width: 100%;
        height: 400px;
        background: #000;
        margin-bottom: 2rem;
    }
    
    .video-js {
        width: 100%;
        height: 100%;
    }
    
    .content-body {
        padding: 2rem;
        max-width: 800px;
    }
    
    .content-body h1, .content-body h2, .content-body h3 {
        margin-top: 2rem;
        margin-bottom: 1rem;
        color: #2d3748;
    }
    
    .content-body h1 {
        font-size: 2rem;
        border-bottom: 3px solid #667eea;
        padding-bottom: 0.5rem;
    }
    
    .content-body h2 {
        font-size: 1.5rem;
        color: #667eea;
    }
    
    .content-body h3 {
        font-size: 1.25rem;
        color: #4a5568;
    }
    
    .content-body p {
        margin-bottom: 1.5rem;
        text-align: justify;
    }
    
    .content-body ul, .content-body ol {
        margin-bottom: 1.5rem;
        padding-left: 2rem;
    }
    
    .content-body li {
        margin-bottom: 0.5rem;
    }
    
    .content-body blockquote {
        border-left: 4px solid #667eea;
        padding: 1rem 1.5rem;
        margin: 1.5rem 0;
        background: #f7fafc;
        border-radius: 0 8px 8px 0;
    }
    
    .lesson-navigation {
        padding: 2rem;
        border-top: 1px solid #e2e8f0;
        background: #f7fafc;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .btn {
        padding: 0.75rem 1.5rem;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 500;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        text-decoration: none;
    }
    
    .btn-primary { background: #667eea; color: white; }
    .btn-primary:hover { background: #5a67d8; transform: translateY(-1px); }
    
    .btn-success { background: #48bb78; color: white; }
    .btn-success:hover { background: #38a169; }
    
    .btn-outline { background: transparent; border: 2px solid #e2e8f0; color: #4a5568; }
    .btn-outline:hover { border-color: #667eea; color: #667eea; }
    
    .btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
        transform: none !important;
    }
    
    .completion-badge {
        background: linear-gradient(135deg, #48bb78, #38a169);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.9rem;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .welcome-screen {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        text-align: center;
        padding: 4rem 2rem;
    }
    
    .welcome-icon {
        font-size: 4rem;
        color: #667eea;
        margin-bottom: 2rem;
    }
    
    .welcome-title {
        font-size: 2rem;
        margin-bottom: 1rem;
        color: #2d3748;
    }
    
    .welcome-text {
        font-size: 1.1rem;
        color: #718096;
        margin-bottom: 2rem;
        max-width: 500px;
    }
    
    @media (max-width: 1024px) {
        .learning-container {
            grid-template-columns: 1fr;
        }
        
        .sidebar {
            max-height: 300px;
            border-right: none;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .header-content {
            flex-direction: column;
            gap: 1rem;
            text-align: center;
        }
        
        .course-meta {
            justify-content: center;
        }
    }
    </style>
<?php include __DIR__ . '/includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="learning-header">
        <div class="header-content">
            <div class="course-info">
                <h1><?php echo htmlspecialchars($enrollment['title']); ?></h1>
                <div class="course-meta">
                    <span><i class="fas fa-clock"></i> <?php echo htmlspecialchars($enrollment['duration'] ?? 'Self-paced'); ?></span>
                    <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                    <span><i class="fas fa-calendar"></i> Last accessed: <?php echo date('M j, Y'); ?></span>
                </div>
            </div>
            <div class="progress-circle">
                <?php echo $progress; ?>%
            </div>
        </div>
    </div>

    <div class="learning-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h3>Course Progress</h3>
                <div class="progress-stats">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $completed_lessons; ?></div>
                        <div class="stat-label">Completed</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $total_lessons; ?></div>
                        <div class="stat-label">Total Lessons</div>
                    </div>
                </div>
            </div>

            <!-- Upcoming Zoom Classes Section -->
            <?php if (!empty($upcoming_classes)): ?>
            <div style="margin-bottom: 1.5rem; padding: 1rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 8px; color: white;">
                <h4 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-video"></i> Upcoming Live Classes
                </h4>
                <?php foreach ($upcoming_classes as $class): ?>
                <?php
                $scheduled = new DateTime($class['scheduled_datetime']);
                $now = new DateTime();
                $is_live = $now >= $scheduled && $now <= (clone $scheduled)->add(new DateInterval('PT' . $class['duration_minutes'] . 'M'));
                ?>
                <div style="background: rgba(255,255,255,0.1); padding: 1rem; border-radius: 6px; margin-bottom: 0.5rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <strong><?php echo htmlspecialchars($class['title']); ?></strong>
                            <div style="font-size: 0.9rem; opacity: 0.9; margin-top: 0.25rem;">
                                <i class="fas fa-calendar"></i> <?php echo $scheduled->format('M j, Y \a\t g:i A'); ?>
                                <span style="margin-left: 1rem;"><i class="fas fa-clock"></i> <?php echo $class['duration_minutes']; ?> min</span>
                            </div>
                            <?php if ($class['description']): ?>
                            <div style="font-size: 0.85rem; opacity: 0.8; margin-top: 0.5rem;">
                                <?php echo htmlspecialchars($class['description']); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div>
                            <?php if ($is_live): ?>
                            <a href="<?php echo htmlspecialchars($class['zoom_link']); ?>" target="_blank" class="btn btn-success" style="background: #48bb78; padding: 0.5rem 1rem; border-radius: 4px; text-decoration: none; font-size: 0.9rem;">
                                <i class="fas fa-video"></i> Join Live
                            </a>
                            <?php else: ?>
                            <a href="<?php echo htmlspecialchars($class['zoom_link']); ?>" target="_blank" class="btn btn-outline" style="background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3); color: white; padding: 0.5rem 1rem; border-radius: 4px; text-decoration: none; font-size: 0.9rem;">
                                <i class="fas fa-video"></i> Join Class
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="module-list">
                <?php if (empty($course_structure)): ?>
                <div style="text-align: center; padding: 2rem; color: #718096;">
                    <i class="fas fa-book-open" style="font-size: 2rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                    <p>No content available yet.</p>
                </div>
                <?php else: ?>
                <?php foreach ($course_structure as $index => $structure): ?>
                <div class="module-item">
                    <div class="module-header" onclick="toggleModule(<?php echo $structure['module']['id']; ?>)">
                        <div>
                            <strong>Module <?php echo $structure['module']['chapter_number']; ?></strong>
                            <div style="font-size: 0.9rem; opacity: 0.8; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($structure['module']['title']); ?>
                            </div>
                        </div>
                        <i class="fas fa-chevron-down toggle-icon" style="transition: transform 0.2s;"></i>
                    </div>
                    <div class="lesson-list" id="lessons-<?php echo $structure['module']['id']; ?>" <?php echo $index === 0 ? 'style="display: block;"' : ''; ?>>
                        <?php if (empty($structure['lessons'])): ?>
                        <div class="lesson-item" style="color: #718096; font-style: italic;">
                            No lessons available in this module.
                        </div>
                        <?php else: ?>
                        <?php foreach ($structure['lessons'] as $lesson): ?>
                        <div class="lesson-item <?php echo $lesson['is_completed'] ? 'completed' : ''; ?>" 
                             onclick="loadLesson(<?php echo intval($lesson['id']); ?>, <?php echo htmlspecialchars(json_encode($lesson['title']), ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars(json_encode($lesson['content'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars(json_encode($lesson['video_url'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>, <?php echo $lesson['is_completed'] ? 'true' : 'false'; ?>)"
                             data-lesson-id="<?php echo intval($lesson['id']); ?>">
                            <div class="lesson-content">
                                <div class="lesson-title">Lesson <?php echo $lesson['subheader_number']; ?>: <?php echo htmlspecialchars($lesson['title']); ?></div>
                                <div class="lesson-meta">
                                    <?php if ($lesson['video_url']): ?>
                                    <span><i class="fas fa-play-circle"></i> Video</span>
                                    <?php endif; ?>
                                    <span><i class="fas fa-file-text"></i> Reading</span>
                                    <?php if ($lesson['is_completed']): ?>
                                    <span style="color: #48bb78;"><i class="fas fa-check-circle"></i> Completed</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="lesson-status <?php echo $lesson['is_completed'] ? 'completed' : 'pending'; ?>">
                                <?php if ($lesson['is_completed']): ?>
                                <i class="fas fa-check"></i>
                                <?php else: ?>
                                <?php echo $lesson['subheader_number']; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="main-content">
            <div id="lesson-content">
                <div class="welcome-screen">
                    <div class="welcome-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h2 class="welcome-title">Welcome to Your Learning Journey</h2>
                    <p class="welcome-text">
                        Select a lesson from the sidebar to begin your learning experience. 
                        Track your progress as you complete each module.
                    </p>
                    <?php if (!empty($course_structure) && !empty($course_structure[0]['lessons'])): ?>
                    <button class="btn btn-primary" onclick="startFirstLesson()" style="padding: 1rem 2rem; font-size: 1.1rem;">
                        <i class="fas fa-play"></i> Start Learning
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://vjs.zencdn.net/8.0.4/video.min.js"></script>
    <script>
    let currentLessonId = null;
    let currentLessonCompleted = false;

    function toggleModule(moduleId) {
        const lessonList = document.getElementById('lessons-' + moduleId);
        const icon = event.target.closest('.module-header').querySelector('.toggle-icon');
        
        lessonList.classList.toggle('show');
        lessonList.style.display = lessonList.classList.contains('show') ? 'block' : 'none';
        icon.style.transform = lessonList.classList.contains('show') ? 'rotate(180deg)' : 'rotate(0deg)';
    }

    function loadLesson(id, title, content, videoUrl, isCompleted) {
        currentLessonId = id;
        currentLessonCompleted = isCompleted;
        
        // Update active states
        document.querySelectorAll('.lesson-item').forEach(item => {
            item.classList.remove('active');
        });
        document.querySelector(`[data-lesson-id="${id}"]`).classList.add('active');
        
        // Build lesson content
        let lessonHtml = `
            <div class="content-header">
                <h1 class="content-title">${title}</h1>
                <div class="content-meta">
                    <span><i class="fas fa-book-open"></i> Lesson Content</span>
                    ${videoUrl ? '<span><i class="fas fa-play-circle"></i> Video Available</span>' : ''}
                    ${isCompleted ? '<span class="completion-badge"><i class="fas fa-check"></i> Completed</span>' : ''}
                </div>
            </div>
        `;
        
        if (videoUrl && videoUrl.trim()) {
            // Handle different video URL formats
            let embedUrl = videoUrl;
            if (videoUrl.includes('youtube.com/watch?v=')) {
                const videoId = videoUrl.split('v=')[1].split('&')[0];
                embedUrl = `https://www.youtube.com/embed/${videoId}`;
                lessonHtml += `
                    <div class="video-container">
                        <iframe src="${embedUrl}" width="100%" height="400" frameborder="0" allowfullscreen></iframe>
                    </div>
                `;
            } else if (videoUrl.includes('youtu.be/')) {
                const videoId = videoUrl.split('youtu.be/')[1].split('?')[0];
                embedUrl = `https://www.youtube.com/embed/${videoId}`;
                lessonHtml += `
                    <div class="video-container">
                        <iframe src="${embedUrl}" width="100%" height="400" frameborder="0" allowfullscreen></iframe>
                    </div>
                `;
            } else if (videoUrl.includes('vimeo.com/')) {
                const videoId = videoUrl.split('vimeo.com/')[1];
                embedUrl = `https://player.vimeo.com/video/${videoId}`;
                lessonHtml += `
                    <div class="video-container">
                        <iframe src="${embedUrl}" width="100%" height="400" frameborder="0" allowfullscreen></iframe>
                    </div>
                `;
            } else {
                // Direct video file
                lessonHtml += `
                    <div class="video-container">
                        <video controls width="100%" height="400">
                            <source src="${videoUrl}" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                    </div>
                `;
            }
        }
        
        lessonHtml += `
            <div class="content-body">
                ${content && content.trim() ? content : '<p>No content available for this lesson.</p>'}
            </div>
            
            <div class="lesson-navigation">
                <button class="btn btn-outline" onclick="previousLesson()" id="prev-btn">
                    <i class="fas fa-arrow-left"></i> Previous Lesson
                </button>
                
                <div style="display: flex; gap: 1rem; align-items: center;">
                    ${!isCompleted ? `
                        <button class="btn btn-success" onclick="markComplete()">
                            <i class="fas fa-check"></i> Mark as Complete
                        </button>
                    ` : `
                        <span class="completion-badge">
                            <i class="fas fa-check"></i> Lesson Completed
                        </span>
                    `}
                </div>
                
                <button class="btn btn-primary" onclick="nextLesson()" id="next-btn">
                    Next Lesson <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        `;
        
        document.getElementById('lesson-content').innerHTML = lessonHtml;
        
        // Initialize video player if video exists
        if (videoUrl && window.videojs) {
            setTimeout(() => {
                const player = videojs('lesson-video', {
                    responsive: true,
                    fluid: true,
                    playbackRates: [0.5, 1, 1.25, 1.5, 2]
                });
                
                // Auto-mark as complete when video ends
                player.on('ended', function() {
                    if (!currentLessonCompleted) {
                        markComplete();
                    }
                });
            }, 100);
        }
        
        updateNavigationButtons();
        
        // Scroll to top
        document.querySelector('.main-content').scrollTop = 0;
    }

    function markComplete() {
        if (!currentLessonId) return;
        
        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=mark_complete&lesson_id=${currentLessonId}&csrf_token=<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                currentLessonCompleted = true;
                
                // Update lesson item in sidebar
                const lessonItem = document.querySelector(`[data-lesson-id="${currentLessonId}"]`);
                lessonItem.classList.add('completed');
                
                // Update lesson status
                const statusElement = lessonItem.querySelector('.lesson-status');
                statusElement.className = 'lesson-status completed';
                statusElement.innerHTML = '<i class="fas fa-check"></i>';
                
                // Update lesson meta
                const metaElement = lessonItem.querySelector('.lesson-meta');
                if (!metaElement.innerHTML.includes('Completed')) {
                    metaElement.innerHTML += '<span style="color: #48bb78;"><i class="fas fa-check-circle"></i> Completed</span>';
                }
                
                // Update progress circle
                document.querySelector('.progress-circle').textContent = data.progress + '%';
                
                // Update completion badge in content
                const navSection = document.querySelector('.lesson-navigation > div');
                navSection.innerHTML = `
                    <span class="completion-badge">
                        <i class="fas fa-check"></i> Lesson Completed
                    </span>
                `;
                
                // Show success message
                showNotification('Lesson marked as complete! 🎉', 'success');
                
                // Auto-advance to next lesson after 2 seconds
                setTimeout(() => {
                    nextLesson();
                }, 2000);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error marking lesson as complete', 'error');
        });
    }

    function previousLesson() {
        const allLessons = document.querySelectorAll('.lesson-item[data-lesson-id]');
        const currentIndex = Array.from(allLessons).findIndex(item => 
            item.getAttribute('data-lesson-id') == currentLessonId
        );
        
        if (currentIndex > 0) {
            allLessons[currentIndex - 1].click();
        }
    }

    function nextLesson() {
        const allLessons = document.querySelectorAll('.lesson-item[data-lesson-id]');
        const currentIndex = Array.from(allLessons).findIndex(item => 
            item.getAttribute('data-lesson-id') == currentLessonId
        );
        
        if (currentIndex < allLessons.length - 1) {
            allLessons[currentIndex + 1].click();
        } else {
            showNotification('Congratulations! You have completed all lessons! 🎊', 'success');
        }
    }

    function updateNavigationButtons() {
        const allLessons = document.querySelectorAll('.lesson-item[data-lesson-id]');
        const currentIndex = Array.from(allLessons).findIndex(item => 
            item.getAttribute('data-lesson-id') == currentLessonId
        );
        
        const prevBtn = document.getElementById('prev-btn');
        const nextBtn = document.getElementById('next-btn');
        
        if (prevBtn) {
            prevBtn.disabled = currentIndex <= 0;
        }
        
        if (nextBtn) {
            nextBtn.disabled = currentIndex >= allLessons.length - 1;
        }
    }

    function startFirstLesson() {
        const firstLesson = document.querySelector('.lesson-item[data-lesson-id]');
        if (firstLesson) {
            firstLesson.click();
        }
    }

    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transform: translateX(400px);
            transition: transform 0.3s ease;
            max-width: 300px;
        `;
        
        const colors = {
            success: '#48bb78',
            error: '#f56565',
            info: '#667eea'
        };
        
        notification.style.background = colors[type] || colors.info;
        notification.textContent = message;
        
        document.body.appendChild(notification);
        
        setTimeout(() => notification.style.transform = 'translateX(0)', 100);
        setTimeout(() => {
            notification.style.transform = 'translateX(400px)';
            setTimeout(() => notification.remove(), 300);
        }, 4000);
    }

    // Initialize first module as expanded
    document.addEventListener('DOMContentLoaded', function() {
        const firstModule = document.querySelector('.module-header');
        if (firstModule) {
            const moduleId = firstModule.getAttribute('onclick').match(/\d+/)[0];
            const icon = firstModule.querySelector('.toggle-icon');
            if (icon) {
                icon.style.transform = 'rotate(180deg)';
            }
        }
    });
    </script>
</body>
</html>