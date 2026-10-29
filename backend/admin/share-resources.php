<?php
require_once '../includes/session.php';
require_once '../config/database.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
checkAdmin();


$database = new Database();
$db = $database->getConnection();

// Handle form submission
if ($_POST) {
    $student_id = $_POST['student_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $resource_type = $_POST['resource_type'];
    
    $file_path = null;
    $file_name = null;
    $video_url = null;
    $external_link = null;
    
    // Handle file uploads
    if ($resource_type === 'document' && isset($_FILES['document']) && $_FILES['document']['error'] === 0) {
        $upload_dir = '../uploads/shared/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $file_name = $_FILES['document']['name'];
        $file_path = $upload_dir . time() . '_' . $file_name;
        move_uploaded_file($_FILES['document']['tmp_name'], $file_path);
    } elseif ($resource_type === 'video_file' && isset($_FILES['video_file']) && $_FILES['video_file']['error'] === 0) {
        $upload_dir = '../uploads/shared/videos/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $file_name = $_FILES['video_file']['name'];
        $file_path = $upload_dir . time() . '_' . $file_name;
        move_uploaded_file($_FILES['video_file']['tmp_name'], $file_path);
    } elseif ($resource_type === 'video_url') {
        $video_url = $_POST['video_url'];
    } elseif ($resource_type === 'link') {
        $external_link = $_POST['external_link'];
    }
    
    $query = "INSERT INTO shared_resources (admin_id, student_id, title, description, resource_type, file_path, file_name, video_url, external_link) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $student_id, $title, $description, $resource_type, $file_path, $file_name, $video_url, $external_link]);
    
    $success = "Resource shared successfully!";
}

// Get students
$query = "SELECT id, full_name, email FROM users WHERE (role = 'student' OR user_type = 'client') AND is_active = 1 ORDER BY full_name";
$stmt = $db->prepare($query);
$stmt->execute();
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Share Resources - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="admin-header">
                <h1 class="admin-title">📤 Share Resources with Students</h1>
            </div>

            <div class="card">
        
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (isset($success)): ?>
                    <div class="success-message">
                        <div class="success-icon">✓</div>
                        <span><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $success; ?></span>
                    </div>
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
        
                <form method="POST" enctype="multipart/form-data" class="share-form">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">
                                <span class="label-icon">👥</span>
                                Select Student
                            </label>
                            <select name="student_id" class="form-input" required>
                                <option value="">Choose student...</option>
                                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($students as $student): ?>
                                    <option value="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $student['id']; ?>"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($student['full_name'] . ' (' . $student['email'] . ')'); ?></option>
                                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                <span class="label-icon">📝</span>
                                Title
                            </label>
                            <input type="text" name="title" class="form-input" placeholder="Enter resource title" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            <span class="label-icon">💬</span>
                            Description
                        </label>
                        <textarea name="description" class="form-input" rows="3" placeholder="Describe the resource..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            <span class="label-icon">📁</span>
                            Resource Type
                        </label>
                        <select name="resource_type" class="form-input" onchange="toggleFields()" required>
                            <option value="">Select type...</option>
                            <option value="document">📄 Document</option>
                            <option value="video_url">🎥 Video URL</option>
                            <option value="video_file">🎥 Upload Video</option>
                            <option value="link">🔗 External Link</option>
                        </select>
                    </div>
                    
                    <div id="document-field" class="form-group upload-field" style="display:none;">
                        <label class="form-label">
                            <span class="label-icon">📄</span>
                            Upload Document
                        </label>
                        <div class="file-upload">
                            <input type="file" name="document" class="file-input" accept=".pdf,.doc,.docx,.txt" id="document-input">
                            <label for="document-input" class="file-label">
                                <span class="upload-icon">⬆️</span>
                                <span class="upload-text">Choose document file</span>
                            </label>
                        </div>
                    </div>
                    
                    <div id="video-url-field" class="form-group" style="display:none;">
                        <label class="form-label">
                            <span class="label-icon">🎥</span>
                            Video URL
                        </label>
                        <input type="url" name="video_url" class="form-input" placeholder="https://youtube.com/watch?v=...">
                    </div>
                    
                    <div id="video-file-field" class="form-group upload-field" style="display:none;">
                        <label class="form-label">
                            <span class="label-icon">🎥</span>
                            Upload Video
                        </label>
                        <div class="file-upload">
                            <input type="file" name="video_file" class="file-input" accept=".mp4,.avi,.mov,.wmv,.webm" id="video-input">
                            <label for="video-input" class="file-label">
                                <span class="upload-icon">⬆️</span>
                                <span class="upload-text">Choose video file</span>
                            </label>
                        </div>
                    </div>
                    
                    <div id="link-field" class="form-group" style="display:none;">
                        <label class="form-label">
                            <span class="label-icon">🔗</span>
                            External Link
                        </label>
                        <input type="url" name="external_link" class="form-input" placeholder="https://example.com">
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-share">
                            <span class="btn-icon">📤</span>
                            Share Resource
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <script>
        function toggleFields() {
            const type = document.querySelector('[name="resource_type"]').value;
            document.getElementById('document-field').style.display = type === 'document' ? 'block' : 'none';
            document.getElementById('video-url-field').style.display = type === 'video_url' ? 'block' : 'none';
            document.getElementById('video-file-field').style.display = type === 'video_file' ? 'block' : 'none';
            document.getElementById('link-field').style.display = type === 'link' ? 'block' : 'none';
        }
        
        // File upload feedback
        document.querySelectorAll('.file-input').forEach(input => {
            input.addEventListener('change', function() {
                const label = this.nextElementSibling;
                const text = label.querySelector('.upload-text');
                if (this.files.length > 0) {
                    text.textContent = this.files[0].name;
                    label.classList.add('file-selected');
                } else {
                    text.textContent = 'Choose file';
                    label.classList.remove('file-selected');
                }
            });
        });
    </script>
    
    <style>
        .share-form {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
        }
        
        .label-icon {
            font-size: 1rem;
        }
        
        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.875rem;
            transition: all 0.2s;
            background: white;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .file-upload {
            position: relative;
        }
        
        .file-input {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 2rem 1rem;
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
        }
        
        .file-label:hover {
            border-color: #667eea;
            background: #f1f5f9;
        }
        
        .file-label.file-selected {
            border-color: #10b981;
            background: #ecfdf5;
            color: #059669;
        }
        
        .upload-icon {
            font-size: 1.5rem;
        }
        
        .upload-text {
            font-weight: 500;
        }
        
        .form-actions {
            margin-top: 2rem;
            text-align: center;
        }
        
        .btn-share {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.875rem 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        
        .btn-share:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px -3px rgba(0, 0, 0, 0.1);
        }
        
        .btn-icon {
            font-size: 1rem;
        }
        
        .success-message {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem 1.5rem;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border-radius: 8px;
            margin-bottom: 2rem;
            font-weight: 500;
        }
        
        .success-icon {
            width: 20px;
            height: 20px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
        }
    </style>
</body>
</html>