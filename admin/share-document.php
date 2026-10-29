<?php
require_once '../includes/session.php';
require_once '../config/database.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
checkAdmin();


$database = new Database();
$db = $database->getConnection();

$message = '';

// Get all students
$stmt = $db->prepare("SELECT id, full_name, email FROM users WHERE role = 'student' AND is_active = 1 ORDER BY full_name");
$stmt->execute();
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all courses
$stmt = $db->prepare("SELECT id, title FROM courses WHERE is_active = 1 ORDER BY title");
$stmt->execute();
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_POST) {
    $student_id = $_POST['student_id'];
    $course_id = $_POST['course_id'] ?: null;
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    
    if ($student_id && $title && isset($_FILES['document']) && $_FILES['document']['error'] == 0) {
        $file = $_FILES['document'];
        $allowed_types = ['pdf', 'doc', 'docx', 'mp4', 'avi', 'mov', 'jpg', 'jpeg', 'png'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed_types)) {
            $upload_dir = '../uploads/shared_documents/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_name = 'shared_' . time() . '_' . uniqid() . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($file['tmp_name'], $file_path)) {
                $stmt = $db->prepare("
                    INSERT INTO shared_documents (admin_id, student_id, course_id, title, description, file_path, file_name, file_type, file_size) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $_SESSION['user_id'], 
                    $student_id, 
                    $course_id, 
                    $title, 
                    $description, 
                    $file_path, 
                    $file['name'], 
                    $file_ext, 
                    $file['size']
                ]);
                
                // Send notification message
                $stmt = $db->prepare("
                    INSERT INTO chat_messages (sender_id, receiver_id, message, message_type, file_path, file_name) 
                    VALUES (?, ?, ?, 'document', ?, ?)
                ");
                $stmt->execute([
                    $_SESSION['user_id'], 
                    $student_id, 
                    "📎 Document shared: " . $title, 
                    $file_path, 
                    $file['name']
                ]);
                
                $message = '<div class="alert alert-success">Document shared successfully!</div>';
            } else {
                $message = '<div class="alert alert-danger">Failed to upload file.</div>';
            }
        } else {
            $message = '<div class="alert alert-danger">Invalid file type. Allowed: PDF, DOC, DOCX, MP4, AVI, MOV, JPG, PNG</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">Please fill all required fields and select a file.</div>';
    }
}

// Get shared documents
$stmt = $db->prepare("
    SELECT sd.*, u.full_name as student_name, c.title as course_title 
    FROM shared_documents sd
    JOIN users u ON sd.student_id = u.id
    LEFT JOIN courses c ON sd.course_id = c.id
    ORDER BY sd.created_at DESC
");
$stmt->execute();
$shared_docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Share Documents - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="main-content">
            <div class="admin-header">
                <h1>Share Documents & Videos</h1>
            </div>
            
            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $message; ?>
            
            <div class="card">
                <div class="card-content-large">
                    <h2>Share New Document/Video</h2>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="student_id">Select Student *</label>
                            <select id="student_id" name="student_id" class="form-control" required>
                                <option value="">Choose a student</option>
                                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($students as $student): ?>
                                    <option value="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $student['id']; ?>">
                                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($student['full_name'] . ' (' . $student['email'] . ')'); ?>
                                    </option>
                                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="course_id">Related Course (Optional)</label>
                            <select id="course_id" name="course_id" class="form-control">
                                <option value="">No specific course</option>
                                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($courses as $course): ?>
                                    <option value="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $course['id']; ?>">
                                        <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($course['title']); ?>
                                    </option>
                                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="title">Document Title *</label>
                            <input type="text" id="title" name="title" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="document">Select File *</label>
                            <input type="file" id="document" name="document" class="form-control" 
                                   accept=".pdf,.doc,.docx,.mp4,.avi,.mov,.jpg,.jpeg,.png" required>
                            <small>Allowed: PDF, DOC, DOCX, MP4, AVI, MOV, JPG, PNG (Max 50MB)</small>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Share Document</button>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-content-large">
                    <h2>Shared Documents History</h2>
                    <div class="admin-table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Student</th>
                                    <th>Course</th>
                                    <th>File Type</th>
                                    <th>Shared Date</th>
                                    <th>Downloaded</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($shared_docs as $doc): ?>
                                    <tr>
                                        <td><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($doc['title']); ?></td>
                                        <td><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($doc['student_name']); ?></td>
                                        <td><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $doc['course_title'] ? htmlspecialchars($doc['course_title']) : 'General'; ?></td>
                                        <td><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo strtoupper($doc['file_type']); ?></td>
                                        <td><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo date('M j, Y', strtotime($doc['created_at'])); ?></td>
                                        <td>
                                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if ($doc['is_downloaded']): ?>
                                                <span class="status-badge status-completed">Yes</span>
                                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 else: ?>
                                                <span class="status-badge status-pending">No</span>
                                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                                        </td>
                                        <td>
                                            <a href="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $doc['file_path']; ?>" target="_blank" class="btn btn-sm btn-outline">View</a>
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
            </div>
        </div>
    </div>
</body>
</html>