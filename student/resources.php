<?php
require_once __DIR__ . '/../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
require_once '../includes/auth.php';
require_once '../config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


// Handle resource sharing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!gira_csrf_is_valid(gira_csrf_submitted_token())) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Invalid request']);
        exit();
    }
    
    header('Content-Type: application/json');
    
    try {
        if ($_POST['action'] === 'share_resource') {
            $title = trim($_POST['title']);
            $description = trim($_POST['description']);
            
            // Handle file upload
            $file_path = '';
            $file_type = '';
            if (isset($_FILES['resource_file']) && $_FILES['resource_file']['error'] === 0) {
                $upload_dir = '../uploads/resources/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = pathinfo($_FILES['resource_file']['name'], PATHINFO_EXTENSION);
                $filename = 'student_resource_' . time() . '_' . uniqid() . '.' . $file_extension;
                $file_path = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['resource_file']['tmp_name'], $file_path)) {
                    $file_path = 'uploads/resources/' . $filename;
                    $file_type = $file_extension;
                } else {
                    echo json_encode(['success' => false, 'error' => 'Failed to upload file']);
                    exit();
                }
            }
            
            $original_name = basename((string)($_FILES['resource_file']['name'] ?? ''));
            $query = "INSERT INTO shared_resources (student_id, title, description, resource_type, file_path, file_name) VALUES (?, ?, ?, 'document', ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->execute([$_SESSION['user_id'], $title, $description, $file_path, $original_name]);

            echo json_encode(['success' => true, 'message' => 'Resource shared with the institute.']);
            exit();
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit();
    }
}

// Admin-delivered resources plus the student's own uploads.
// The columns are the ones `shared_resources` actually has (see
// backend/migrations/000_baseline.sql); the earlier shape this page was written
// against (shared_by / is_approved / file_type) never shipped.
$query = "SELECT sr.*, COALESCE(u.full_name, 'GIRA') AS shared_by_name
          FROM shared_resources sr
          LEFT JOIN users u ON u.id = sr.admin_id
          WHERE sr.admin_id IS NOT NULL OR sr.student_id = ?
          ORDER BY sr.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$resources = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($resources as &$resource) {
    $resource['shared_by'] = $resource['admin_id'] ?? $resource['student_id'];
    $resource['shared_by_role'] = $resource['admin_id'] ? 'admin' : 'student';
    $resource['file_type'] = $resource['file_name'] ? strtoupper(pathinfo($resource['file_name'], PATHINFO_EXTENSION)) : '';
    // Admin-delivered files are available; a student's own upload is theirs to see.
    $resource['is_approved'] = $resource['admin_id'] ? 1 : 0;
    if (!$resource['file_path'] && !empty($resource['external_link'])) {
        $resource['file_path'] = $resource['external_link'];
        $resource['is_approved'] = 1;
    }
}
unset($resource);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shared Resources - GIRA Student</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
<?php include __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <div class="sidebar">
            <div class="sidebar-header">
                <h3>GIRA Student</h3>
                <p>Learning Resources</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard-pro.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="my-courses-pro.php"><i class="fas fa-book"></i> My Courses</a></li>
                <li><a href="resources.php" class="active"><i class="fas fa-share"></i> Resources</a></li>
                <li><a href="profile-pro.php"><i class="fas fa-user"></i> Profile</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="page-header">
                <h1>Shared Resources</h1>
                <button class="btn btn-primary" onclick="showShareModal()">
                    <i class="fas fa-share"></i> Share Resource
                </button>
            </div>

            <div class="card">
                <h3>Available Resources</h3>
                <?php if (empty($resources)): ?>
                <div class="empty-state">
                    <i class="fas fa-share-alt empty-icon"></i>
                    <h3>No Resources Available</h3>
                    <p>Be the first to share a resource with the community</p>
                    <button class="btn btn-primary" onclick="showShareModal()">
                        <i class="fas fa-share"></i> Share Resource
                    </button>
                </div>
                <?php else: ?>
                <div class="resources-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.5rem; margin-top: 1.5rem;">
                    <?php foreach ($resources as $resource): ?>
                    <div class="resource-card" style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.5rem; background: white;">
                        <div style="display: flex; justify-content: between; align-items: start; margin-bottom: 1rem;">
                            <h4 style="margin: 0; color: var(--text-primary);"><?php echo htmlspecialchars($resource['title']); ?></h4>
                            <?php if ($resource['shared_by'] == $_SESSION['user_id'] && !$resource['is_approved']): ?>
                            <span class="status-badge status-pending" style="margin-left: auto;">Pending</span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($resource['description']): ?>
                        <p style="color: var(--text-secondary); margin-bottom: 1rem;"><?php echo htmlspecialchars($resource['description']); ?></p>
                        <?php endif; ?>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                            <small style="color: var(--text-light);">
                                Shared by <?php echo htmlspecialchars($resource['shared_by_name']); ?> 
                                (<?php echo ucfirst($resource['shared_by_role']); ?>)
                            </small>
                            <?php if ($resource['file_type']): ?>
                            <span class="status-badge status-info"><?php echo strtoupper($resource['file_type']); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div style="display: flex; gap: 0.5rem;">
                            <?php if ($resource['file_path'] && $resource['is_approved']): ?>
                            <a href="../<?php echo htmlspecialchars($resource['file_path']); ?>" class="btn btn-sm btn-primary" target="_blank">
                                <i class="fas fa-download"></i> Download
                            </a>
                            <?php endif; ?>
                            <small style="color: var(--text-light); align-self: center;">
                                <?php echo date('M j, Y', strtotime($resource['created_at'])); ?>
                            </small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Share Resource Modal -->
    <div id="shareModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Share Resource with Community</h3>
                <button onclick="closeModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div class="modal-body">
                <form id="shareForm" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Resource Title</label>
                        <input type="text" id="shareTitle" name="title" class="form-control" placeholder="e.g., Python Programming Guide" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea id="shareDescription" name="description" class="form-control" rows="3" placeholder="Describe what this resource contains..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Resource File</label>
                        <input type="file" id="shareFile" name="resource_file" class="form-control">
                        <small class="text-secondary">Upload PDF, DOC, PPT, or other educational materials</small>
                    </div>
                    
                    <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px; margin-top: 1rem;">
                        <small style="color: #6c757d;">
                            <i class="fas fa-info-circle"></i> 
                            Your upload stays visible to you and to the institute's team.
                        </small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button class="btn btn-primary" onclick="shareResource()">Share Resource</button>
            </div>
        </div>
    </div>

    <script>
    function showShareModal() {
        document.getElementById('shareForm').reset();
        document.getElementById('shareModal').style.display = 'block';
    }

    function closeModal() {
        document.getElementById('shareModal').style.display = 'none';
    }

    function shareResource() {
        const form = document.getElementById('shareForm');
        const formData = new FormData(form);
        
        formData.append('action', 'share_resource');
        formData.append('csrf_token', '<?php echo $_SESSION['csrf_token']; ?>');
        
        fetch('', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                closeModal();
                location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        });
    }

    window.onclick = function(event) {
        const modal = document.getElementById('shareModal');
        if (event.target === modal) {
            closeModal();
        }
    }
    </script>
</body>
</html>