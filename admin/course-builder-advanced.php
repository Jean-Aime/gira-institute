<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
require_once '../includes/manager_permissions.php';
checkAdminOrManager();
requirePermission('manage_courses');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get course details
$course_query = "SELECT * FROM courses WHERE id = ?";
$course_stmt = $db->prepare($course_query);
$course_stmt->execute([$course_id]);
$course = $course_stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: courses.php');
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_chapter'])) {
        $title = trim($_POST['chapter_title']);
        $content = trim($_POST['chapter_content']);
        $display_order = (int)$_POST['display_order'];
        
        $insert_query = "INSERT INTO course_chapters (course_id, chapter_number, title, content, display_order) VALUES (?, ?, ?, ?, ?)";
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->execute([$course_id, $display_order, $title, $content, $display_order]);
        
        header("Location: course-builder-advanced.php?id=$course_id&success=chapter_added");
        exit();
    }
    
    if (isset($_POST['add_lesson'])) {
        $chapter_id = (int)$_POST['chapter_id'];
        $title = trim($_POST['lesson_title']);
        $content = trim($_POST['lesson_content']);
        $video_url = trim($_POST['video_url']);
        $duration = (int)$_POST['duration_minutes'];
        $lesson_number = (int)$_POST['lesson_number'];
        
        $insert_query = "INSERT INTO course_lessons (course_id, chapter_id, lesson_number, title, content, video_url, duration_minutes) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->execute([$course_id, $chapter_id, $lesson_number, $title, $content, $video_url, $duration]);
        
        header("Location: course-builder-advanced.php?id=$course_id&success=lesson_added");
        exit();
    }
}

// Get chapters and lessons
$chapters_query = "SELECT * FROM course_chapters WHERE course_id = ? ORDER BY display_order, chapter_number";
$chapters_stmt = $db->prepare($chapters_query);
$chapters_stmt->execute([$course_id]);
$chapters = $chapters_stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if course_lessons table exists, if not create empty array
$lessons = [];
try {
    $lessons_query = "SELECT cl.*, cc.title as chapter_title FROM course_lessons cl 
                      LEFT JOIN course_chapters cc ON cl.chapter_id = cc.id 
                      WHERE cl.course_id = ? ORDER BY cl.chapter_id, cl.lesson_number";
    $lessons_stmt = $db->prepare($lessons_query);
    $lessons_stmt->execute([$course_id]);
    $lessons = $lessons_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table doesn't exist yet, use empty array
    $lessons = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Course Builder - <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($course['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 bg-dark text-white p-3">
                <h5><i class="fas fa-graduation-cap"></i> Course Builder</h5>
                <hr>
                <div class="mb-3">
                    <h6><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($course['title']); ?></h6>
                    <small class="text-muted">Course ID: <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $course_id; ?></small>
                </div>
                <div class="list-group list-group-flush">
                    <a href="courses.php" class="list-group-item list-group-item-action bg-secondary text-white border-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Courses
                    </a>
                    <a href="#chapters" class="list-group-item list-group-item-action bg-dark text-white border-secondary">
                        <i class="fas fa-book"></i> Chapters
                    </a>
                    <a href="#lessons" class="list-group-item list-group-item-action bg-dark text-white border-secondary">
                        <i class="fas fa-play-circle"></i> Lessons
                    </a>
                    <a href="#progress" class="list-group-item list-group-item-action bg-dark text-white border-secondary">
                        <i class="fas fa-chart-line"></i> Progress Overview
                    </a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 p-4">
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 
                        switch($_GET['success']) {
                            case 'chapter_added': echo 'Chapter added successfully!'; break;
                            case 'lesson_added': echo 'Lesson added successfully!'; break;
                        }
                        ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>

                <!-- Chapters Section -->
                <div id="chapters" class="mb-5">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4><i class="fas fa-book"></i> Course Chapters</h4>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addChapterModal">
                            <i class="fas fa-plus"></i> Add Chapter
                        </button>
                    </div>

                    <div class="row">
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($chapters as $chapter): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card">
                                    <div class="card-header d-flex justify-content-between">
                                        <h6>Chapter <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $chapter['chapter_number']; ?></h6>
                                        <span class="badge bg-secondary">Order: <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $chapter['display_order']; ?></span>
                                    </div>
                                    <div class="card-body">
                                        <h6><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($chapter['title']); ?></h6>
                                        <p class="text-muted small"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo substr(htmlspecialchars($chapter['content']), 0, 100); ?>...</p>
                                        <button class="btn btn-sm btn-outline-primary" onclick="addLessonToChapter(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $chapter['id']; ?>, '<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($chapter['title']); ?>')">
                                            <i class="fas fa-plus"></i> Add Lesson
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endforeach; ?>
                    </div>
                </div>

                <!-- Lessons Section -->
                <div id="lessons" class="mb-5">
                    <h4><i class="fas fa-play-circle"></i> Course Lessons</h4>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Chapter</th>
                                    <th>Lesson #</th>
                                    <th>Title</th>
                                    <th>Duration</th>
                                    <th>Video</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($lessons as $lesson): ?>
                                    <tr>
                                        <td><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($lesson['chapter_title'] ?? 'No Chapter'); ?></td>
                                        <td><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $lesson['lesson_number']; ?></td>
                                        <td><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($lesson['title']); ?></td>
                                        <td><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $lesson['duration_minutes']; ?> min</td>
                                        <td>
                                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if ($lesson['video_url']): ?>
                                                <i class="fas fa-video text-success"></i>
                                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 else: ?>
                                                <i class="fas fa-video text-muted"></i>
                                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Progress Overview -->
                <div id="progress" class="mb-5">
                    <h4><i class="fas fa-chart-line"></i> Student Progress Overview</h4>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h5 class="card-title"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo count($chapters); ?></h5>
                                    <p class="card-text">Total Chapters</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h5 class="card-title"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo count($lessons); ?></h5>
                                    <p class="card-text">Total Lessons</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h5 class="card-title"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo array_sum(array_column($lessons, 'duration_minutes')); ?></h5>
                                    <p class="card-text">Total Minutes</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h5 class="card-title">0</h5>
                                    <p class="card-text">Enrolled Students</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Chapter Modal -->
    <div class="modal fade" id="addChapterModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Chapter</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Chapter Title</label>
                            <input type="text" class="form-control" name="chapter_title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Display Order</label>
                            <input type="number" class="form-control" name="display_order" value="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo count($chapters) + 1; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Chapter Content</label>
                            <textarea class="form-control" name="chapter_content" rows="4"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_chapter" class="btn btn-primary">Add Chapter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Lesson Modal -->
    <div class="modal fade" id="addLessonModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Lesson</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Chapter</label>
                                    <select class="form-control" name="chapter_id" id="lessonChapterId" required>
                                        <option value="">Select Chapter</option>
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
                                                <?php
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
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Lesson Number</label>
                                    <input type="number" class="form-control" name="lesson_number" value="1" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Lesson Title</label>
                            <input type="text" class="form-control" name="lesson_title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Video URL (Optional)</label>
                            <input type="url" class="form-control" name="video_url" placeholder="https://youtube.com/watch?v=...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Duration (Minutes)</label>
                            <input type="number" class="form-control" name="duration_minutes" value="10" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Lesson Content</label>
                            <textarea class="form-control" name="lesson_content" rows="6"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_lesson" class="btn btn-primary">Add Lesson</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function addLessonToChapter(chapterId, chapterTitle) {
            document.getElementById('lessonChapterId').value = chapterId;
            new bootstrap.Modal(document.getElementById('addLessonModal')).show();
        }
    </script>
</body>
</html>