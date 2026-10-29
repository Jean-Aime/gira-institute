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
            case 'add_resource':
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
                    $filename = 'resource_' . time() . '_' . uniqid() . '.' . $file_extension;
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
                $query = "INSERT INTO shared_resources (admin_id, title, description, resource_type, file_path, file_name) VALUES (?, ?, ?, 'document', ?, ?)";
                $stmt = $conn->prepare($query);
                $stmt->execute([$_SESSION['user_id'], $title, $description, $file_path, $original_name]);
                
                echo json_encode(['success' => true, 'message' => 'Resource shared successfully']);
                exit();
                
            case 'approve_resource':
                // The live table has no approval column: a shared resource is
                // available as soon as it is stored.
                echo json_encode(['success' => true, 'message' => 'Resources are available immediately; no approval needed.']);
                exit();
                
            case 'delete_resource':
                $id = intval($_POST['resource_id']);
                $query = "DELETE FROM shared_resources WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$id]);
                
                echo json_encode(['success' => true, 'message' => 'Resource deleted']);
                exit();
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit();
    }
}

// Get all resources against the columns `shared_resources` actually has.
$query = "SELECT sr.*, COALESCE(u.full_name, 'GIRA') AS shared_by_name
          FROM shared_resources sr
          LEFT JOIN users u ON u.id = sr.admin_id
          ORDER BY sr.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$resources = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($resources as &$resource) {
    $resource['shared_by'] = $resource['admin_id'] ?? $resource['student_id'];
    $resource['shared_by_role'] = $resource['admin_id'] ? 'admin' : 'student';
    $resource['file_type'] = $resource['file_name'] ? strtoupper(pathinfo($resource['file_name'], PATHINFO_EXTENSION)) : '';
    $resource['is_approved'] = 1; // no approval step in the live schema
}
unset($resource);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shared Resources - GIRA Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
<?php include __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <div class="sidebar">
            <div class="sidebar-header">
                <h3>GIRA Admin</h3>
                <p>Resource Management</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="resources.php" class="active"><i class="fas fa-share"></i> Shared Resources</a></li>
                <li><a href="courses.php"><i class="fas fa-book"></i> Courses</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="page-header">
                <h1>Shared Resources</h1>
                <button class="btn btn-primary" onclick="showAddModal()">
                    <i class="fas fa-plus"></i> Share Resource
                </button>
            </div>

            <div class="card">
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (empty($resources)): ?>
                <div class="empty-state">
                    <i class="fas fa-share-alt empty-icon"></i>
                    <h3>No Resources Shared</h3>
                    <p>Share your first resource with students</p>
                    <button class="btn btn-primary" onclick="showAddModal()">
                        <i class="fas fa-plus"></i> Share First Resource
                    </button>
                </div>
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Shared By</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($resources as $resource): ?>
                            <tr>
                                <td>
                                    <strong><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($resource['title']); ?></strong>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if ($resource['description']): ?>
                                    <br><small class="text-secondary"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars(substr($resource['description'], 0, 100)); ?>...</small>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                                </td>
                                <td>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($resource['shared_by_name']); ?>
                                    <br><small class="text-secondary"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo ucfirst($resource['shared_by_role']); ?></small>
                                </td>
                                <td>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if ($resource['file_type']): ?>
                                    <span class="status-badge status-info"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo strtoupper($resource['file_type']); ?></span>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 else: ?>
                                    <span class="text-secondary">No file</span>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                                </td>
                                <td>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if ($resource['is_approved']): ?>
                                    <span class="status-badge status-active">Approved</span>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 else: ?>
                                    <span class="status-badge status-pending">Pending</span>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                                </td>
                                <td><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo date('M j, Y', strtotime($resource['created_at'])); ?></td>
                                <td>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if ($resource['file_path']): ?>
                                    <a href="../<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($resource['file_path']); ?>" class="btn btn-sm btn-outline" target="_blank">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (!$resource['is_approved'] && $resource['shared_by_role'] === 'student'): ?>
                                    <button class="btn btn-sm btn-success" onclick="approveResource(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $resource['id']; ?>)">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>
                                    <button class="btn btn-sm btn-danger" onclick="deleteResource(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $resource['id']; ?>)">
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
    </div>

    <!-- Add Resource Modal -->
    <div id="resourceModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Share New Resource</h3>
                <button onclick="closeModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div class="modal-body">
                <form id="resourceForm" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Resource Title</label>
                        <input type="text" id="resourceTitle" name="title" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea id="resourceDescription" name="description" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Resource File</label>
                        <input type="file" id="resourceFile" name="resource_file" class="form-control">
                        <small class="text-secondary">Upload PDF, DOC, PPT, or other educational materials</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button class="btn btn-primary" onclick="saveResource()">Share Resource</button>
            </div>
        </div>
    </div>

    <script>
    function showAddModal() {
        document.getElementById('resourceForm').reset();
        document.getElementById('resourceModal').style.display = 'block';
    }

    function closeModal() {
        document.getElementById('resourceModal').style.display = 'none';
    }

    function saveResource() {
        const form = document.getElementById('resourceForm');
        const formData = new FormData(form);
        
        formData.append('action', 'add_resource');
        formData.append('csrf_token', '<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $_SESSION['csrf_token']; ?>');
        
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

    function approveResource(id) {
        if (!confirm('Approve this resource?')) return;
        
        const formData = new FormData();
        formData.append('action', 'approve_resource');
        formData.append('resource_id', id);
        formData.append('csrf_token', '<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $_SESSION['csrf_token']; ?>');
        
        fetch('', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        });
    }

    function deleteResource(id) {
        if (!confirm('Delete this resource?')) return;
        
        const formData = new FormData();
        formData.append('action', 'delete_resource');
        formData.append('resource_id', id);
        formData.append('csrf_token', '<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $_SESSION['csrf_token']; ?>');
        
        fetch('', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        });
    }

    window.onclick = function(event) {
        const modal = document.getElementById('resourceModal');
        if (event.target === modal) {
            closeModal();
        }
    }
    </script>
</body>
</html>