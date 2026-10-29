<?php
require_once '../includes/session.php';
require_once '../config/database.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
checkAdmin();


$database = new Database();
$conn = $database->getConnection();

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!gira_csrf_is_valid(gira_csrf_submitted_token())) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid request']);
        exit();
    }
    
    header('Content-Type: application/json');
    
    try {
        switch ($_POST['action']) {
            case 'schedule_class':
                $course_id = intval($_POST['course_id']);
                $title = trim($_POST['title']);
                $description = trim($_POST['description']);
                $zoom_link = trim($_POST['zoom_link']);
                $scheduled_date = $_POST['scheduled_date'];
                $scheduled_time = $_POST['scheduled_time'];
                $duration = intval($_POST['duration']);
                $selected_students = isset($_POST['selected_students']) ? $_POST['selected_students'] : [];
                
                $scheduled_datetime = $scheduled_date . ' ' . $scheduled_time;
                
                $query = "INSERT INTO zoom_classes (course_id, title, description, zoom_link, scheduled_datetime, duration_minutes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($query);
                $stmt->execute([$course_id, $title, $description, $zoom_link, $scheduled_datetime, $duration, $_SESSION['user_id']]);
                
                $class_id = $conn->lastInsertId();
                
                // Insert selected students
                if (!empty($selected_students)) {
                    $query = "INSERT INTO zoom_class_students (class_id, student_id) VALUES (?, ?)";
                    $stmt = $conn->prepare($query);
                    foreach ($selected_students as $student_id) {
                        $stmt->execute([$class_id, intval($student_id)]);
                    }
                }
                
                echo json_encode(['success' => true, 'message' => 'Zoom class scheduled successfully']);
                exit();
                
            case 'update_class':
                $class_id = intval($_POST['class_id']);
                $title = trim($_POST['title']);
                $description = trim($_POST['description']);
                $zoom_link = trim($_POST['zoom_link']);
                $scheduled_date = $_POST['scheduled_date'];
                $scheduled_time = $_POST['scheduled_time'];
                $duration = intval($_POST['duration']);
                $selected_students = isset($_POST['selected_students']) ? $_POST['selected_students'] : [];
                
                $scheduled_datetime = $scheduled_date . ' ' . $scheduled_time;
                
                $query = "UPDATE zoom_classes SET title = ?, description = ?, zoom_link = ?, scheduled_datetime = ?, duration_minutes = ? WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$title, $description, $zoom_link, $scheduled_datetime, $duration, $class_id]);
                
                // Update selected students
                $conn->prepare("DELETE FROM zoom_class_students WHERE class_id = ?")->execute([$class_id]);
                if (!empty($selected_students)) {
                    $query = "INSERT INTO zoom_class_students (class_id, student_id) VALUES (?, ?)";
                    $stmt = $conn->prepare($query);
                    foreach ($selected_students as $student_id) {
                        $stmt->execute([$class_id, intval($student_id)]);
                    }
                }
                
                echo json_encode(['success' => true, 'message' => 'Zoom class updated successfully']);
                exit();
                
            case 'delete_class':
                $class_id = intval($_POST['class_id']);
                
                $conn->prepare("DELETE FROM zoom_class_students WHERE class_id = ?")->execute([$class_id]);
                $query = "DELETE FROM zoom_classes WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$class_id]);
                
                echo json_encode(['success' => true, 'message' => 'Zoom class deleted successfully']);
                exit();
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit();
    }
}

// Get all courses for dropdown
$query = "SELECT id, title FROM courses WHERE is_active = 1 ORDER BY title";
$stmt = $conn->prepare($query);
$stmt->execute();
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get scheduled classes with student count
$scheduled_classes = [];
try {
    $query = "SELECT zc.*, c.title as course_title, u.full_name as created_by_name,
              (SELECT COUNT(*) FROM zoom_class_students WHERE class_id = zc.id) as selected_students_count
              FROM zoom_classes zc 
              JOIN courses c ON zc.course_id = c.id 
              JOIN users u ON zc.created_by = u.id 
              ORDER BY zc.scheduled_datetime DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $scheduled_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table doesn't exist, will show empty state
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zoom Class Scheduler - GIRA Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #f5f7fa;
        color: #2d3748;
        min-height: 100vh;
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
        padding: 1rem 2rem 2rem;
    }
    
    .card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        padding: 1.5rem;
        margin-bottom: 2rem;
        overflow: hidden;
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
    
    .btn-danger { background: #f56565; color: white; }
    .btn-danger:hover { background: #e53e3e; }
    
    .btn-outline { background: transparent; border: 2px solid #e2e8f0; color: #4a5568; }
    .btn-outline:hover { border-color: #667eea; color: #667eea; }
    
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
    
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    
    .table-container {
        overflow-x: auto;
        margin-top: 1rem;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        max-height: 70vh;
        overflow-y: auto;
    }
    
    .table {
        width: 100%;
        border-collapse: collapse;
        min-width: 800px;
    }
    
    .table th, .table td {
        padding: 0.75rem;
        text-align: left;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    
    .table th {
        background: #f7fafc;
        font-weight: 600;
        color: #4a5568;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    
    .table td {
        vertical-align: top;
    }
    
    .table tr:hover {
        background: #f7fafc;
    }
    
    .status-badge {
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 500;
    }
    
    .status-upcoming { background: #bee3f8; color: #2b6cb0; }
    .status-live { background: #c6f6d5; color: #2f855a; }
    .status-completed { background: #e2e8f0; color: #4a5568; }
    
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 1000;
    }
    
    .modal-content {
        background: white;
        margin: 2% auto;
        padding: 0;
        border-radius: 12px;
        max-width: 700px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 20px 25px rgba(0,0,0,0.1);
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
    
    textarea.form-control { min-height: 100px; resize: vertical; }
    
    .class-title-cell {
        max-width: 200px;
        white-space: normal;
        word-wrap: break-word;
    }
    
    .actions-cell {
        min-width: 120px;
    }
    
    .actions-cell .btn {
        padding: 0.4rem 0.6rem;
        font-size: 0.8rem;
        margin: 0.1rem;
    }
    
    .student-count-badge {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 0.3rem 0.6rem;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 500;
        display: inline-block;
    }
    
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: #718096;
    }
    
    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1rem;
        opacity: 0.3;
    }
    
    .stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }
    
    .stat-box {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 1.5rem;
        border-radius: 12px;
        text-align: center;
    }
    
    .stat-number {
        font-size: 2rem;
        font-weight: bold;
        margin-bottom: 0.5rem;
    }
    
    .stat-label {
        opacity: 0.9;
        font-size: 0.9rem;
    }
    
    @media (max-width: 1024px) {
        .container { padding: 1rem; }
        .header { padding: 1.5rem; }
        .table th, .table td { padding: 0.5rem; font-size: 0.85rem; }
        .actions-cell .btn { padding: 0.3rem 0.5rem; }
    }
    
    @media (max-width: 768px) {
        .form-row { grid-template-columns: 1fr; }
        .header > div { flex-direction: column; gap: 1rem; text-align: center; }
        .header .btn { width: 100%; justify-content: center; }
        .stats-row { grid-template-columns: 1fr; }
        .table { min-width: 600px; }
        .modal-content { margin: 1% auto; max-width: 95%; }
    }
    
    @media (max-width: 480px) {
        .container { padding: 0.5rem; }
        .card { padding: 1rem; }
        .table th, .table td { padding: 0.4rem; font-size: 0.8rem; }
        .actions-cell { min-width: 100px; }
        .actions-cell .btn { padding: 0.25rem 0.4rem; font-size: 0.7rem; }
    }
    </style>
<?php include __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="header">
        <div style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1 style="margin-bottom: 0.5rem;">Zoom Class Scheduler</h1>
                <p style="opacity: 0.9; margin: 0;">Schedule and manage live video classes for your courses</p>
            </div>
            <div style="display: flex; gap: 1rem;">
                <a href="dashboard.php" class="btn btn-outline" style="color: white; border-color: rgba(255,255,255,0.3);">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <button class="btn btn-success" onclick="showScheduleModal()">
                    <i class="fas fa-plus"></i> Schedule Class
                </button>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Statistics Row -->
        <?php
require_once '../includes/session.php';
checkAdmin();
?>

        $total_classes = count($scheduled_classes);
        $upcoming_count = 0;
        $live_count = 0;
        $completed_count = 0;
        $total_students = 0;
        
        foreach ($scheduled_classes as $class) {
            $now = new DateTime();
            $scheduled = new DateTime($class['scheduled_datetime']);
            $end_time = clone $scheduled;
            $end_time->add(new DateInterval('PT' . $class['duration_minutes'] . 'M'));
            
            if ($now < $scheduled) {
                $upcoming_count++;
            } elseif ($now >= $scheduled && $now <= $end_time) {
                $live_count++;
            } else {
                $completed_count++;
            }
            $total_students += $class['selected_students_count'];
        }
        ?>
        
        <div class="stats-row">
            <div class="stat-box">
                <div class="stat-number"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $total_classes; ?></div>
                <div class="stat-label">Total Classes</div>
            </div>
            <div class="stat-box" style="background: linear-gradient(135deg, #48bb78, #38a169);">
                <div class="stat-number"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $upcoming_count; ?></div>
                <div class="stat-label">Upcoming</div>
            </div>
            <div class="stat-box" style="background: linear-gradient(135deg, #f56565, #e53e3e);">
                <div class="stat-number"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $live_count; ?></div>
                <div class="stat-label">Live Now</div>
            </div>
            <div class="stat-box" style="background: linear-gradient(135deg, #ed8936, #dd6b20);">
                <div class="stat-number"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $total_students; ?></div>
                <div class="stat-label">Total Students</div>
            </div>
        </div>

        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3>Scheduled Classes</h3>
                <button class="btn btn-primary" onclick="showScheduleModal()">
                    <i class="fas fa-plus"></i> Schedule New Class
                </button>
            </div>
            
            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (empty($scheduled_classes)): ?>
            <div style="text-align: center; padding: 3rem; color: #718096;">
                <i class="fas fa-video" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                <h4>No Classes Scheduled</h4>
                <p>Start by scheduling your first Zoom class</p>
                <button class="btn btn-primary" onclick="showScheduleModal()" style="margin-top: 1rem;">
                    <i class="fas fa-plus"></i> Schedule First Class
                </button>
            </div>
            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 else: ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Class Title</th>
                            <th>Scheduled Date & Time</th>
                            <th>Duration</th>
                            <th>Students</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($scheduled_classes as $class): ?>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>

                        $now = new DateTime();
                        $scheduled = new DateTime($class['scheduled_datetime']);
                        $end_time = clone $scheduled;
                        $end_time->add(new DateInterval('PT' . $class['duration_minutes'] . 'M'));
                        
                        if ($now < $scheduled) {
                            $status = 'upcoming';
                            $status_text = 'Upcoming';
                        } elseif ($now >= $scheduled && $now <= $end_time) {
                            $status = 'live';
                            $status_text = 'Live Now';
                        } else {
                            $status = 'completed';
                            $status_text = 'Completed';
                        }
                        ?>
                        <tr>
                            <td><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($class['course_title']); ?></td>
                            <td class="class-title-cell">
                                <strong><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($class['title']); ?></strong>
                                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if ($class['description']): ?>
                                <br><small style="color: #718096; line-height: 1.3;"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars(substr($class['description'], 0, 60)) . (strlen($class['description']) > 60 ? '...' : ''); ?></small>
                                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                            </td>
                            <td>
                                <div style="font-weight: 500;"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $scheduled->format('M j, Y'); ?></div>
                                <small style="color: #718096;"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $scheduled->format('g:i A'); ?></small>
                            </td>
                            <td><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $class['duration_minutes']; ?> min</td>
                            <td><span class="student-count-badge"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $class['selected_students_count']; ?> students</span></td>
                            <td><span class="status-badge status-<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $status; ?>"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $status_text; ?></span></td>
                            <td class="actions-cell">
                                <button class="btn btn-outline" onclick="editClass(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars(json_encode($class), ENT_QUOTES, 'UTF-8'); ?>)" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($class['zoom_link']); ?>" target="_blank" class="btn btn-primary" title="Join Class">
                                    <i class="fas fa-video"></i>
                                </a>
                                <button class="btn btn-danger" onclick="deleteClass(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $class['id']; ?>)" title="Delete">
                                    <i class="fas fa-trash"></i>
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
            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
        </div>
    </div>

    <!-- Schedule Class Modal -->
    <div id="scheduleModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Schedule New Class</h3>
                <button onclick="closeModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div class="modal-body">
                <form id="scheduleForm">
                    <input type="hidden" id="classId" name="class_id">
                    
                    <div class="form-group">
                        <label>Course</label>
                        <select id="courseId" name="course_id" class="form-control" required>
                            <option value="">Select a course</option>
                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($courses as $course): ?>
                            <option value="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $course['id']; ?>"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($course['title']); ?></option>
                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Class Title</label>
                        <input type="text" id="classTitle" name="title" class="form-control" placeholder="e.g., Introduction to Web Development" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description (Optional)</label>
                        <textarea id="classDescription" name="description" class="form-control" placeholder="Brief description of the class content..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Zoom Meeting Link</label>
                        <input type="url" id="zoomLink" name="zoom_link" class="form-control" placeholder="https://zoom.us/j/..." required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Date</label>
                            <input type="date" id="scheduledDate" name="scheduled_date" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Time</label>
                            <input type="time" id="scheduledTime" name="scheduled_time" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Duration (minutes)</label>
                        <select id="duration" name="duration" class="form-control" required>
                            <option value="30">30 minutes</option>
                            <option value="45">45 minutes</option>
                            <option value="60" selected>1 hour</option>
                            <option value="90">1.5 hours</option>
                            <option value="120">2 hours</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Select Students</label>
                        <div id="studentsContainer" style="max-height: 250px; overflow-y: auto; border: 2px solid #e2e8f0; border-radius: 8px; padding: 1rem; background: #f9fafb;">
                            <p style="color: #718096; font-style: italic; text-align: center; padding: 2rem;">Select a course first to see enrolled students</p>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button class="btn btn-primary" onclick="saveClass()" id="saveBtn">Schedule Class</button>
            </div>
        </div>
    </div>

    <script>
    let isEditing = false;

    function showScheduleModal() {
        isEditing = false;
        document.getElementById('modalTitle').textContent = 'Schedule New Class';
        document.getElementById('saveBtn').textContent = 'Schedule Class';
        document.getElementById('scheduleForm').reset();
        document.getElementById('classId').value = '';
        
        // Set minimum date to today
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('scheduledDate').min = today;
        
        document.getElementById('scheduleModal').style.display = 'block';
    }

    function editClass(classData) {
        isEditing = true;
        document.getElementById('modalTitle').textContent = 'Edit Class';
        document.getElementById('saveBtn').textContent = 'Update Class';
        
        const scheduledDate = new Date(classData.scheduled_datetime);
        
        document.getElementById('classId').value = classData.id;
        document.getElementById('courseId').value = classData.course_id;
        document.getElementById('classTitle').value = classData.title;
        document.getElementById('classDescription').value = classData.description || '';
        document.getElementById('zoomLink').value = classData.zoom_link;
        document.getElementById('scheduledDate').value = scheduledDate.toISOString().split('T')[0];
        document.getElementById('scheduledTime').value = scheduledDate.toTimeString().slice(0, 5);
        document.getElementById('duration').value = classData.duration_minutes;
        
        // Load students for the course
        loadStudentsForCourse(classData.course_id, classData.id);
        
        document.getElementById('scheduleModal').style.display = 'block';
    }

    function closeModal() {
        document.getElementById('scheduleModal').style.display = 'none';
    }

    function saveClass() {
        const form = document.getElementById('scheduleForm');
        const formData = new FormData(form);
        
        // Add selected students
        const selectedStudents = [];
        document.querySelectorAll('input[name="students[]"]:checked').forEach(checkbox => {
            selectedStudents.push(checkbox.value);
        });
        selectedStudents.forEach(studentId => {
            formData.append('selected_students[]', studentId);
        });
        
        const action = isEditing ? 'update_class' : 'schedule_class';
        formData.append('action', action);
        formData.append('csrf_token', '<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>');
        
        fetch('', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message, 'success');
                closeModal();
                setTimeout(() => location.reload(), 1000);
            } else {
                showNotification('Error: ' + data.error, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred', 'error');
        });
    }

    function deleteClass(classId) {
        if (!confirm('Are you sure you want to delete this scheduled class?')) return;
        
        const formData = new FormData();
        formData.append('action', 'delete_class');
        formData.append('class_id', classId);
        formData.append('csrf_token', '<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>');
        
        fetch('', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showNotification('Error: ' + data.error, 'error');
            }
        });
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

    // Load students when course is selected
    document.getElementById('courseId').addEventListener('change', function() {
        const courseId = this.value;
        if (courseId) {
            loadStudentsForCourse(courseId);
        } else {
            document.getElementById('studentsContainer').innerHTML = '<p style="color: #718096; font-style: italic;">Select a course first to see enrolled students</p>';
        }
    });
    
    function loadStudentsForCourse(courseId, classId = null) {
        fetch(`get-course-students.php?course_id=${courseId}${classId ? '&class_id=' + classId : ''}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let html = '';
                if (data.students.length === 0) {
                    html = '<div style="text-align: center; padding: 2rem; color: #718096;"><i class="fas fa-users" style="font-size: 2rem; margin-bottom: 1rem; opacity: 0.3;"></i><p>No enrolled students found for this course</p></div>';
                } else {
                    html = `
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; padding: 0.75rem; background: #667eea; color: white; border-radius: 6px;">
                            <span style="font-weight: 500;">${data.students.length} Students Available</span>
                            <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                <input type="checkbox" id="selectAll" onchange="toggleAllStudents()" style="transform: scale(1.1);">
                                <span>Select All</span>
                            </label>
                        </div>
                        <div style="max-height: 180px; overflow-y: auto;">
                    `;
                    data.students.forEach(student => {
                        const isSelected = data.selectedStudents && data.selectedStudents.includes(student.id.toString());
                        html += `
                            <label style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.5rem; padding: 0.75rem; border-radius: 6px; background: white; border: 1px solid #e2e8f0; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='#f0f4ff'; this.style.borderColor='#667eea'" onmouseout="this.style.background='white'; this.style.borderColor='#e2e8f0'">
                                <input type="checkbox" name="students[]" value="${student.id}" ${isSelected ? 'checked' : ''} style="transform: scale(1.1);">
                                <div>
                                    <div style="font-weight: 500; color: #2d3748;">${student.full_name}</div>
                                    <div style="font-size: 0.8rem; color: #718096;">${student.email}</div>
                                </div>
                            </label>
                        `;
                    });
                    html += '</div>';
                }
                document.getElementById('studentsContainer').innerHTML = html;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('studentsContainer').innerHTML = '<p style="color: #f56565;">Error loading students</p>';
        });
    }
    
    function toggleAllStudents() {
        const selectAll = document.getElementById('selectAll');
        const checkboxes = document.querySelectorAll('input[name="students[]"]');
        checkboxes.forEach(checkbox => {
            checkbox.checked = selectAll.checked;
        });
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('scheduleModal');
        if (event.target === modal) {
            closeModal();
        }
    }
    </script>
</body>
</html>