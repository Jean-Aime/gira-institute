<?php
session_start();
require_once '../config/database.php';

require_once __DIR__ . '/../includes/csrf.php';
gira_csrf_require(true);

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];
$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Check if user has access to this course (enrolled and paid)
$access_query = "SELECT e.*, c.title, c.description, c.duration 
                FROM enrollments e 
                JOIN courses c ON e.course_id = c.id 
                WHERE e.user_id = ? AND e.course_id = ? AND e.payment_status = 'completed'";
$access_stmt = $db->prepare($access_query);
$access_stmt->execute([$user_id, $course_id]);
$enrollment = $access_stmt->fetch(PDO::FETCH_ASSOC);

if (!$enrollment) {
    header('Location: my-courses.php?error=no_access');
    exit();
}

// Handle lesson completion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_complete'])) {
    $lesson_id = (int)$_POST['lesson_id'];
    
    // Mark lesson as complete
    $complete_query = "INSERT INTO user_lesson_progress (user_id, course_id, lesson_id, is_completed, completion_date) 
                      VALUES (?, ?, ?, 1, NOW()) 
                      ON DUPLICATE KEY UPDATE is_completed = 1, completion_date = NOW()";
    $complete_stmt = $db->prepare($complete_query);
    $complete_stmt->execute([$user_id, $course_id, $lesson_id]);
    
    // Update course progress
    updateCourseProgress($db, $user_id, $course_id);
    
    header("Location: course-learning-advanced.php?id=$course_id&lesson_completed=1");
    exit();
}

// Handle chapter completion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_chapter_complete'])) {
    $chapter_id = (int)$_POST['chapter_id'];
    
    // Mark chapter as complete
    $complete_query = "INSERT INTO user_chapter_progress (user_id, course_id, chapter_id, is_completed, completion_date) 
                      VALUES (?, ?, ?, 1, NOW()) 
                      ON DUPLICATE KEY UPDATE is_completed = 1, completion_date = NOW()";
    $complete_stmt = $db->prepare($complete_query);
    $complete_stmt->execute([$user_id, $course_id, $chapter_id]);
    
    header("Location: course-learning-advanced.php?id=$course_id&chapter_completed=1");
    exit();
}

// Get course chapters with progress
$chapters_query = "SELECT cc.*, 
                   CASE WHEN ucp.is_completed = 1 THEN 1 ELSE 0 END as is_completed
                   FROM course_chapters cc
                   LEFT JOIN user_chapter_progress ucp ON cc.id = ucp.chapter_id AND ucp.user_id = ?
                   WHERE cc.course_id = ? AND cc.is_active = 1
                   ORDER BY cc.display_order, cc.chapter_number";
$chapters_stmt = $db->prepare($chapters_query);
$chapters_stmt->execute([$user_id, $course_id]);
$chapters = $chapters_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get course lessons with progress
$lessons_query = "SELECT cl.*, cc.title as chapter_title,
                  CASE WHEN ulp.is_completed = 1 THEN 1 ELSE 0 END as is_completed,
                  ulp.completion_date
                  FROM course_lessons cl
                  LEFT JOIN course_chapters cc ON cl.chapter_id = cc.id
                  LEFT JOIN user_lesson_progress ulp ON cl.id = ulp.lesson_id AND ulp.user_id = ?
                  WHERE cl.course_id = ? AND cl.is_active = 1
                  ORDER BY cl.chapter_id, cl.lesson_number";
$lessons_stmt = $db->prepare($lessons_query);
$lessons_stmt->execute([$user_id, $course_id]);
$lessons = $lessons_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get overall progress
$progress_query = "SELECT * FROM user_course_progress WHERE user_id = ? AND course_id = ?";
$progress_stmt = $db->prepare($progress_query);
$progress_stmt->execute([$user_id, $course_id]);
$progress = $progress_stmt->fetch(PDO::FETCH_ASSOC);

if (!$progress) {
    // Initialize progress tracking
    $init_query = "INSERT INTO user_course_progress (user_id, course_id, started_at) VALUES (?, ?, NOW())";
    $init_stmt = $db->prepare($init_query);
    $init_stmt->execute([$user_id, $course_id]);
    updateCourseProgress($db, $user_id, $course_id);
    
    // Refresh progress data
    $progress_stmt->execute([$user_id, $course_id]);
    $progress = $progress_stmt->fetch(PDO::FETCH_ASSOC);
}

// Group lessons by chapter
$lessons_by_chapter = [];
foreach ($lessons as $lesson) {
    $chapter_id = $lesson['chapter_id'] ?? 0;
    $lessons_by_chapter[$chapter_id][] = $lesson;
}

function updateCourseProgress($db, $user_id, $course_id) {
    // Count total and completed lessons
    $total_query = "SELECT COUNT(*) as total FROM course_lessons WHERE course_id = ? AND is_active = 1";
    $total_stmt = $db->prepare($total_query);
    $total_stmt->execute([$course_id]);
    $total = $total_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $completed_query = "SELECT COUNT(*) as completed FROM user_lesson_progress ulp
                       JOIN course_lessons cl ON ulp.lesson_id = cl.id
                       WHERE ulp.user_id = ? AND cl.course_id = ? AND ulp.is_completed = 1";
    $completed_stmt = $db->prepare($completed_query);
    $completed_stmt->execute([$user_id, $course_id]);
    $completed = $completed_stmt->fetch(PDO::FETCH_ASSOC)['completed'];
    
    $percentage = $total > 0 ? round(($completed / $total) * 100, 2) : 0;
    
    // Update progress
    $update_query = "UPDATE user_course_progress 
                    SET progress_percentage = ?, total_lessons = ?, completed_lessons = ?, last_accessed = NOW()
                    WHERE user_id = ? AND course_id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute([$percentage, $total, $completed, $user_id, $course_id]);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($enrollment['title']); ?> - Learning</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            height: 100vh;
            overflow-y: auto;
            background: #f8f9fa;
            border-right: 1px solid #dee2e6;
        }
        .lesson-item {
            cursor: pointer;
            transition: all 0.3s;
        }
        .lesson-item:hover {
            background-color: #e9ecef;
        }
        .lesson-completed {
            background-color: #d4edda;
            border-left: 4px solid #28a745;
        }
        .chapter-completed {
            background-color: #d1ecf1;
            border-left: 4px solid #17a2b8;
        }
        .progress-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }
        .content-area {
            height: 100vh;
            overflow-y: auto;
        }
    </style>
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <!-- Sidebar -->
            <div class="col-md-4 col-lg-3 sidebar">
                <div class="p-3">
                    <!-- Course Header -->
                    <div class="mb-4">
                        <h5 class="mb-1"><?php echo htmlspecialchars($enrollment['title']); ?></h5>
                        <div class="d-flex align-items-center mb-2">
                            <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: <?php echo $progress['progress_percentage']; ?>%"></div>
                            </div>
                            <small class="text-muted"><?php echo $progress['progress_percentage']; ?>%</small>
                        </div>
                        <small class="text-muted">
                            <?php echo $progress['completed_lessons']; ?> of <?php echo $progress['total_lessons']; ?> lessons completed
                        </small>
                    </div>

                    <!-- Chapters and Lessons -->
                    <?php foreach ($chapters as $chapter): ?>
                        <div class="mb-3">
                            <div class="card">
                                <div class="card-header py-2 <?php echo $chapter['is_completed'] ? 'chapter-completed' : ''; ?>">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0">
                                            <i class="fas fa-book me-2"></i>
                                            <?php echo htmlspecialchars($chapter['title']); ?>
                                        </h6>
                                        <div class="d-flex align-items-center">
                                            <?php if ($chapter['is_completed']): ?>
                                                <i class="fas fa-check-circle text-success"></i>
                                            <?php else: ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="chapter_id" value="<?php echo $chapter['id']; ?>">
                                                    <button type="submit" name="mark_chapter_complete" class="btn btn-sm btn-outline-primary" title="Mark chapter complete">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body p-0">
                                    <?php if (isset($lessons_by_chapter[$chapter['id']])): ?>
                                        <?php foreach ($lessons_by_chapter[$chapter['id']] as $lesson): ?>
                                            <div class="lesson-item p-3 border-bottom <?php echo $lesson['is_completed'] ? 'lesson-completed' : ''; ?>" 
                                                 onclick="loadLesson(<?php echo $lesson['id']; ?>)">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($lesson['title']); ?></div>
                                                        <small class="text-muted">
                                                            <i class="fas fa-clock me-1"></i>
                                                            <?php echo $lesson['duration_minutes']; ?> min
                                                            <?php if ($lesson['video_url']): ?>
                                                                <i class="fas fa-video ms-2"></i>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                    <div>
                                                        <?php if ($lesson['is_completed']): ?>
                                                            <i class="fas fa-check-circle text-success"></i>
                                                        <?php else: ?>
                                                            <div class="progress-circle bg-light text-muted">
                                                                <?php echo $lesson['lesson_number']; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-8 col-lg-9 content-area">
                <div class="p-4">
                    <?php if (isset($_GET['lesson_completed'])): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i>
                            Lesson completed successfully!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_GET['chapter_completed'])): ?>
                        <div class="alert alert-info alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i>
                            Chapter marked as complete!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div id="lesson-content">
                        <div class="text-center py-5">
                            <i class="fas fa-play-circle fa-4x text-muted mb-3"></i>
                            <h4>Select a lesson to start learning</h4>
                            <p class="text-muted">Choose a lesson from the sidebar to begin your learning journey.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function loadLesson(lessonId) {
            fetch(`get-lesson-content.php?lesson_id=${lessonId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('lesson-content').innerHTML = `
                            <div class="mb-4">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h3>${data.lesson.title}</h3>
                                        <p class="text-muted">
                                            <i class="fas fa-book me-2"></i>${data.lesson.chapter_title}
                                            <i class="fas fa-clock ms-3 me-1"></i>${data.lesson.duration_minutes} minutes
                                        </p>
                                    </div>
                                    ${!data.lesson.is_completed ? `
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="lesson_id" value="${lessonId}">
                                            <button type="submit" name="mark_complete" class="btn btn-success">
                                                <i class="fas fa-check me-2"></i>Mark Complete
                                            </button>
                                        </form>
                                    ` : `
                                        <span class="badge bg-success fs-6">
                                            <i class="fas fa-check me-2"></i>Completed
                                        </span>
                                    `}
                                </div>
                                
                                ${data.lesson.video_url ? `
                                    <div class="mb-4">
                                        <div class="ratio ratio-16x9">
                                            <iframe src="${getEmbedUrl(data.lesson.video_url)}" allowfullscreen></iframe>
                                        </div>
                                    </div>
                                ` : ''}
                                
                                <div class="lesson-content">
                                    ${data.lesson.content || '<p class="text-muted">No content available for this lesson.</p>'}
                                </div>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error loading lesson:', error);
                });
        }

        function getEmbedUrl(url) {
            if (url.includes('youtube.com/watch?v=')) {
                const videoId = url.split('v=')[1].split('&')[0];
                return `https://www.youtube.com/embed/${videoId}`;
            } else if (url.includes('youtu.be/')) {
                const videoId = url.split('youtu.be/')[1].split('?')[0];
                return `https://www.youtube.com/embed/${videoId}`;
            }
            return url;
        }
    </script>
</body>
</html>