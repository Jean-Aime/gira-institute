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
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get course details
$query = "SELECT * FROM courses WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: courses.php');
    exit();
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // CSRF Protection
    if (!gira_csrf_is_valid(gira_csrf_submitted_token())) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid request']);
        exit();
    }
    
    header('Content-Type: application/json');
    
    try {
        switch ($_POST['action']) {
            case 'add_module':
                $title = trim($_POST['title']);
                $description = trim($_POST['description'] ?? '');
                
                $query = "SELECT MAX(chapter_number) as max_num FROM course_chapters WHERE course_id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$course_id]);
                $next_num = ($stmt->fetch()['max_num'] ?? 0) + 1;
                
                $query = "INSERT INTO course_chapters (course_id, chapter_number, title, description, display_order) VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($query);
                $stmt->execute([$course_id, $next_num, $title, $description, $next_num]);
                
                echo json_encode(['success' => true, 'id' => $conn->lastInsertId()]);
                exit();
                
            case 'add_lesson':
                $chapter_id = intval($_POST['chapter_id']);
                $title = trim($_POST['title']);
                $content = $_POST['content'];
                $video_url = trim($_POST['video_url'] ?? '');
                
                $query = "SELECT MAX(subheader_number) as max_num FROM course_subheaders WHERE chapter_id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$chapter_id]);
                $next_num = ($stmt->fetch()['max_num'] ?? 0) + 1;
                
                $query = "INSERT INTO course_subheaders (course_id, chapter_id, subheader_number, title, content) VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($query);
                $stmt->execute([$course_id, $chapter_id, $next_num, $title, $content]);
                
                if ($video_url) {
                    $lesson_id = $conn->lastInsertId();
                    $query = "INSERT INTO course_lessons (chapter_id, title, video_url) VALUES (?, ?, ?)";
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$lesson_id, $title, $video_url]);
                }
                
                echo json_encode(['success' => true]);
                exit();
                
            case 'update_content':
                $id = intval($_POST['id']);
                $type = $_POST['type'];
                $content = $_POST['content'];
                
                if ($type === 'module') {
                    $query = "UPDATE course_chapters SET content = ? WHERE id = ? AND course_id = ?";
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$content, $id, $course_id]);
                } else {
                    $query = "UPDATE course_subheaders SET content = ? WHERE id = ?";
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$content, $id]);
                }
                
                echo json_encode(['success' => true]);
                exit();
                
            case 'update_lesson':
                $id = intval($_POST['id']);
                $title = trim($_POST['title']);
                $video_url = trim($_POST['video_url'] ?? '');
                
                $query = "UPDATE course_subheaders SET title = ? WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$title, $id]);
                
                // Update or create video record
                $query = "SELECT id FROM course_lessons WHERE chapter_id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$id]);
                $lesson_exists = $stmt->fetch();
                
                if ($video_url) {
                    if ($lesson_exists) {
                        $query = "UPDATE course_lessons SET video_url = ? WHERE chapter_id = ?";
                        $stmt = $conn->prepare($query);
                        $stmt->execute([$video_url, $id]);
                    } else {
                        $query = "INSERT INTO course_lessons (chapter_id, title, video_url) VALUES (?, ?, ?)";
                        $stmt = $conn->prepare($query);
                        $stmt->execute([$id, $title, $video_url]);
                    }
                } elseif ($lesson_exists) {
                    $query = "DELETE FROM course_lessons WHERE chapter_id = ?";
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$id]);
                }
                
                echo json_encode(['success' => true]);
                exit();
                
            case 'delete_item':
                $id = intval($_POST['id']);
                $type = $_POST['type'];
                
                if ($type === 'module') {
                    $conn->beginTransaction();
                    $conn->prepare("DELETE FROM course_subheaders WHERE chapter_id = ?")->execute([$id]);
                    $conn->prepare("DELETE FROM course_chapters WHERE id = ? AND course_id = ?")->execute([$id, $course_id]);
                    $conn->commit();
                } else {
                    $conn->prepare("DELETE FROM course_subheaders WHERE id = ?")->execute([$id]);
                }
                
                echo json_encode(['success' => true]);
                exit();
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit();
    }
}

// Get course structure
$query = "SELECT * FROM course_chapters WHERE course_id = ? AND is_active = 1 ORDER BY display_order, chapter_number";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$modules = $stmt->fetchAll(PDO::FETCH_ASSOC);

$course_structure = [];
foreach ($modules as $module) {
    $query = "SELECT cs.*, cl.video_url FROM course_subheaders cs 
              LEFT JOIN course_lessons cl ON cs.id = cl.chapter_id 
              WHERE cs.chapter_id = ? AND cs.is_active = 1 
              ORDER BY cs.display_order, cs.subheader_number";
    $stmt = $conn->prepare($query);
    $stmt->execute([$module['id']]);
    $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $course_structure[] = ['module' => $module, 'lessons' => $lessons];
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.quilljs.com/1.3.6/quill.snow.css">
    <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #f5f7fa;
        color: #2d3748;
    }
    
    .header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 2rem;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 2rem;
        display: grid;
        grid-template-columns: 350px 1fr;
        gap: 2rem;
        min-height: calc(100vh - 140px);
    }
    
    .sidebar {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        padding: 1.5rem;
        height: fit-content;
        position: sticky;
        top: 2rem;
    }
    
    .main-content {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        padding: 2rem;
        min-height: 600px;
    }
    
    .module-item {
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        margin-bottom: 1rem;
        overflow: hidden;
        transition: all 0.3s ease;
    }
    
    .module-item:hover { border-color: #667eea; }
    
    .module-header {
        background: #f7fafc;
        padding: 1rem;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .module-header.active { background: #667eea; color: white; }
    
    .lesson-list {
        display: none;
        background: white;
    }
    
    .lesson-list.show { display: block; }
    
    .lesson-item {
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: background 0.2s;
    }
    
    .lesson-item:hover { background: #f7fafc; }
    .lesson-item.active { background: #edf2f7; border-left: 4px solid #667eea; }
    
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
    
    .btn-danger { background: #f56565; color: white; }
    .btn-danger:hover { background: #e53e3e; }
    
    .btn-outline { background: transparent; border: 2px solid #e2e8f0; color: #4a5568; }
    .btn-outline:hover { border-color: #667eea; color: #667eea; }
    
    .editor-container {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        overflow: hidden;
        margin-top: 1rem;
    }
    
    .editor-toolbar {
        background: #f7fafc;
        padding: 1rem;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    #editor { min-height: 400px; }
    
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 1000;
        backdrop-filter: blur(4px);
    }
    
    .modal-content {
        background: white;
        margin: 5% auto;
        padding: 0;
        border-radius: 12px;
        max-width: 600px;
        box-shadow: 0 20px 25px rgba(0,0,0,0.1);
        animation: modalSlide 0.3s ease;
    }
    
    @keyframes modalSlide {
        from { transform: translateY(-50px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    
    .modal-header {
        padding: 1.5rem;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #f7fafc;
        border-radius: 12px 12px 0 0;
    }
    
    .modal-body { padding: 1.5rem; }
    .modal-footer { padding: 1.5rem; border-top: 1px solid #e2e8f0; text-align: right; }
    
    .form-group { margin-bottom: 1.5rem; }
    .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
    
    .form-control {
        width: 100%;
        padding: 0.75rem;
        border: 2px solid #e2e8f0;
        border-radius: 6px;
        font-size: 0.9rem;
        transition: border-color 0.2s;
    }
    
    .form-control:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    
    textarea.form-control { min-height: 100px; resize: vertical; }
    
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: #718096;
    }
    
    .empty-state i { font-size: 4rem; margin-bottom: 1rem; opacity: 0.5; }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }
    
    .stat-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 8px;
        text-align: center;
    }
    
    .stat-number { font-size: 2rem; font-weight: bold; margin-bottom: 0.5rem; }
    .stat-label { opacity: 0.9; }
    
    .progress-bar {
        background: #e2e8f0;
        height: 8px;
        border-radius: 4px;
        overflow: hidden;
        margin: 1rem 0;
    }
    
    .progress-fill {
        background: linear-gradient(90deg, #48bb78, #38a169);
        height: 100%;
        transition: width 0.3s ease;
    }
    
    @media (max-width: 1024px) {
        .container { grid-template-columns: 1fr; }
        .sidebar { position: static; }
    }
    </style>
<?php include __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="header">
        <div style="max-width: 1400px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1 style="margin-bottom: 0.5rem;">Course Builder</h1>
                <p style="opacity: 0.9; margin: 0;"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($course['title']); ?></p>
            </div>
            <div style="display: flex; gap: 1rem;">
                <a href="courses.php" class="btn btn-outline" style="color: white; border-color: rgba(255,255,255,0.3);">
                    <i class="fas fa-arrow-left"></i> Back to Courses
                </a>
                <a href="../course-learning-pro.php?id=<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $course_id; ?>" class="btn btn-success" target="_blank">
                    <i class="fas fa-eye"></i> Preview Course
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="sidebar">
            <div class="stats-grid" style="grid-template-columns: 1fr;">
                <?php
require_once '../includes/session.php';
checkAdmin();
?>

                $total_modules = count($course_structure);
                $total_lessons = 0;
                foreach ($course_structure as $structure) {
                    $total_lessons += count($structure['lessons']);
                }
                ?>
                <div class="stat-card">
                    <div class="stat-number"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $total_modules; ?></div>
                    <div class="stat-label">Modules</div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);">
                    <div class="stat-number"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $total_lessons; ?></div>
                    <div class="stat-label">Lessons</div>
                </div>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h3>Course Structure</h3>
                <button class="btn btn-primary" onclick="showAddModuleModal()">
                    <i class="fas fa-plus"></i> Module
                </button>
            </div>

            <div id="course-structure">
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (empty($course_structure)): ?>
                <div class="empty-state">
                    <i class="fas fa-book-open"></i>
                    <h4>No Content Yet</h4>
                    <p>Start by adding your first module</p>
                    <button class="btn btn-primary" onclick="showAddModuleModal()">
                        <i class="fas fa-plus"></i> Add Module
                    </button>
                </div>
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 else: ?>
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($course_structure as $structure): ?>
                <div class="module-item" data-module-id="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $structure['module']['id']; ?>">
                    <div class="module-header" onclick="toggleModule(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $structure['module']['id']; ?>)">
                        <div>
                            <strong>Module <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $structure['module']['chapter_number']; ?></strong>
                            <div style="font-size: 0.9rem; color: #718096; margin-top: 0.25rem;">
                                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($structure['module']['title']); ?>
                            </div>
                        </div>
                        <div style="display: flex; gap: 0.5rem; align-items: center;">
                            <button class="btn btn-outline" style="padding: 0.25rem 0.5rem;" onclick="event.stopPropagation(); showAddLessonModal(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $structure['module']['id']; ?>)">
                                <i class="fas fa-plus"></i>
                            </button>
                            <button class="btn btn-danger" style="padding: 0.25rem 0.5rem;" onclick="event.stopPropagation(); deleteModule(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $structure['module']['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                            <i class="fas fa-chevron-down toggle-icon"></i>
                        </div>
                    </div>
                    <div class="lesson-list" id="lessons-<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $structure['module']['id']; ?>">
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (empty($structure['lessons'])): ?>
                        <div class="lesson-item" style="color: #718096; font-style: italic;">
                            No lessons yet. Click + to add one.
                        </div>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 else: ?>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($structure['lessons'] as $lesson): ?>
                        <div class="lesson-item" onclick="loadLesson(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $lesson['id']; ?>, 'lesson')" data-lesson-id="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $lesson['id']; ?>">
                            <div>
                                <strong>Lesson <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $lesson['subheader_number']; ?></strong>
                                <div style="font-size: 0.85rem; color: #718096;">
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($lesson['title']); ?>
                                </div>
                            </div>
                            <button class="btn btn-danger" style="padding: 0.25rem 0.5rem;" onclick="event.stopPropagation(); deleteLesson(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $lesson['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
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
        </div>

        <div class="main-content">
            <div id="editor-section">
                <div class="empty-state">
                    <i class="fas fa-edit"></i>
                    <h3>Content Editor</h3>
                    <p>Select a lesson from the sidebar to start editing content</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Module Modal -->
    <div id="addModuleModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Module</h3>
                <button onclick="closeModal('addModuleModal')" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Module Title</label>
                    <input type="text" id="moduleTitle" class="form-control" placeholder="e.g., Introduction to Web Development">
                </div>
                <div class="form-group">
                    <label>Description (Optional)</label>
                    <textarea id="moduleDescription" class="form-control" placeholder="Brief description of this module..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('addModuleModal')">Cancel</button>
                <button class="btn btn-primary" onclick="addModule()">Add Module</button>
            </div>
        </div>
    </div>

    <!-- Add Lesson Modal -->
    <div id="addLessonModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Lesson</h3>
                <button onclick="closeModal('addLessonModal')" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="lessonModuleId">
                <div class="form-group">
                    <label>Lesson Title</label>
                    <input type="text" id="lessonTitle" class="form-control" placeholder="e.g., HTML Basics">
                </div>
                <div class="form-group">
                    <label>Video URL (Optional)</label>
                    <input type="url" id="lessonVideo" class="form-control" placeholder="https://youtube.com/watch?v=...">
                </div>
                <div class="form-group">
                    <label>Lesson Content</label>
                    <textarea id="lessonContent" class="form-control" rows="6" placeholder="Enter lesson content here..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('addLessonModal')">Cancel</button>
                <button class="btn btn-primary" onclick="addLesson()">Add Lesson</button>
            </div>
        </div>
    </div>

    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    <script>
    let quill = null;
    let currentEditingId = null;
    let currentEditingType = null;

    function showAddModuleModal() {
        document.getElementById('addModuleModal').style.display = 'block';
        document.getElementById('moduleTitle').focus();
    }

    function showAddLessonModal(moduleId) {
        document.getElementById('lessonModuleId').value = moduleId;
        document.getElementById('addLessonModal').style.display = 'block';
        document.getElementById('lessonTitle').focus();
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
        // Clear form fields
        document.querySelectorAll(`#${modalId} input, #${modalId} textarea`).forEach(field => field.value = '');
    }

    function toggleModule(moduleId) {
        const lessonList = document.getElementById('lessons-' + moduleId);
        const icon = event.target.closest('.module-header').querySelector('.toggle-icon');
        
        lessonList.classList.toggle('show');
        icon.style.transform = lessonList.classList.contains('show') ? 'rotate(180deg)' : 'rotate(0deg)';
    }

    function loadLesson(id, type) {
        // Remove active class from all lessons
        document.querySelectorAll('.lesson-item').forEach(item => item.classList.remove('active'));
        
        // Add active class to clicked lesson
        document.querySelector(`[data-lesson-id="${id}"]`).classList.add('active');
        
        currentEditingId = id;
        currentEditingType = type;
        
        // Initialize editor
        const editorSection = document.getElementById('editor-section');
        editorSection.innerHTML = `
            <div class="editor-toolbar">
                <h3>Editing Lesson Content</h3>
                <div style="display: flex; gap: 1rem;">
                    <button class="btn btn-outline" onclick="editLessonDetails(${id})">
                        <i class="fas fa-edit"></i> Edit Details
                    </button>
                    <button class="btn btn-success" onclick="saveContent()">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </div>
            <div class="editor-container">
                <div id="editor"></div>
            </div>
        `;
        
        quill = new Quill('#editor', {
            theme: 'snow',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    ['blockquote', 'code-block'],
                    ['link', 'image', 'video'],
                    ['clean']
                ]
            }
        });
        
        // Load existing content
        fetch('get-lesson-content.php?id=' + id + '&type=' + type)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.content) {
                    quill.root.innerHTML = data.content;
                } else {
                    quill.root.innerHTML = '<p>Start editing your lesson content here...</p>';
                }
            })
            .catch(() => {
                quill.root.innerHTML = '<p>Start editing your lesson content here...</p>';
            });
    }

    function addModule() {
        const title = document.getElementById('moduleTitle').value.trim();
        const description = document.getElementById('moduleDescription').value.trim();
        
        if (!title) {
            alert('Please enter a module title');
            return;
        }
        
        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=add_module&title=${encodeURIComponent(title)}&description=${encodeURIComponent(description)}&csrf_token=<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        });
    }

    function addLesson() {
        const moduleId = document.getElementById('lessonModuleId').value;
        const title = document.getElementById('lessonTitle').value.trim();
        const content = document.getElementById('lessonContent').value.trim();
        const videoUrl = document.getElementById('lessonVideo').value.trim();
        
        if (!title) {
            alert('Please enter a lesson title');
            return;
        }
        
        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=add_lesson&chapter_id=${moduleId}&title=${encodeURIComponent(title)}&content=${encodeURIComponent(content)}&video_url=${encodeURIComponent(videoUrl)}&csrf_token=<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        });
    }

    function saveContent() {
        if (!quill || !currentEditingId) return;
        
        const content = quill.root.innerHTML;
        
        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=update_content&id=${currentEditingId}&type=${currentEditingType}&content=${encodeURIComponent(content)}&csrf_token=<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Show success message
                const toolbar = document.querySelector('.editor-toolbar h3');
                const originalText = toolbar.textContent;
                toolbar.textContent = 'Content Saved Successfully!';
                toolbar.style.color = '#48bb78';
                setTimeout(() => {
                    toolbar.textContent = originalText;
                    toolbar.style.color = '';
                }, 2000);
            } else {
                alert('Error saving content: ' + data.error);
            }
        });
    }

    function deleteModule(id) {
        if (!confirm('Are you sure you want to delete this module and all its lessons?')) return;
        
        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=delete_item&id=${id}&type=module&csrf_token=<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        });
    }

    function deleteLesson(id) {
        if (!confirm('Are you sure you want to delete this lesson?')) return;
        
        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=delete_item&id=${id}&type=lesson&csrf_token=<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        });
    }

    function editLessonDetails(id) {
        // Fetch current lesson details
        fetch('get-lesson-content.php?id=' + id + '&type=lesson')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const modal = document.createElement('div');
                    modal.className = 'modal';
                    modal.style.display = 'block';
                    modal.innerHTML = `
                        <div class="modal-content">
                            <div class="modal-header">
                                <h3>Edit Lesson Details</h3>
                                <button onclick="this.closest('.modal').remove()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <label>Lesson Title</label>
                                    <input type="text" id="editLessonTitle" class="form-control" value="${(data.title || '').replace(/"/g, '&quot;')}">
                                </div>
                                <div class="form-group">
                                    <label>Video URL (Optional)</label>
                                    <input type="url" id="editLessonVideo" class="form-control" value="${(data.video_url || '').replace(/"/g, '&quot;')}">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button class="btn btn-outline" onclick="this.closest('.modal').remove()">Cancel</button>
                                <button class="btn btn-primary" onclick="updateLessonDetails(${id})">Update</button>
                            </div>
                        </div>
                    `;
                    document.body.appendChild(modal);
                } else {
                    alert('Error loading lesson details: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error loading lesson details');
            });
    }
    
    function updateLessonDetails(id) {
        const title = document.getElementById('editLessonTitle').value.trim();
        const videoUrl = document.getElementById('editLessonVideo').value.trim();
        
        if (!title) {
            alert('Please enter a lesson title');
            return;
        }
        
        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=update_lesson&id=${id}&title=${encodeURIComponent(title)}&video_url=${encodeURIComponent(videoUrl)}&csrf_token=<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.querySelector('.modal').remove();
                location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        });
    }

    // Close modals when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    }
    </script>
</body>
</html>