<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
require_once '../includes/manager_permissions.php';
checkAdminOrManager();
requirePermission('manage_banners');
require_once '../config/database.php';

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
            case 'add_banner':
                $title = trim($_POST['title']);
                $subtitle = trim($_POST['subtitle']);
                $link_url = trim($_POST['link_url']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Handle image upload
                $image_path = '';
                if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] === 0) {
                    $upload_dir = '../uploads/banners/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $file_extension = pathinfo($_FILES['banner_image']['name'], PATHINFO_EXTENSION);
                    $filename = 'banner_' . time() . '_' . uniqid() . '.' . $file_extension;
                    $image_path = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['banner_image']['tmp_name'], $image_path)) {
                        $image_path = 'uploads/banners/' . $filename;
                    } else {
                        echo json_encode(['success' => false, 'error' => 'Failed to upload image']);
                        exit();
                    }
                }
                
                $query = "INSERT INTO advertisement_banners (title, subtitle, image_path, link_url, is_active) VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($query);
                $stmt->execute([$title, $subtitle, $image_path, $link_url, $is_active]);
                
                echo json_encode(['success' => true, 'message' => 'Banner added successfully']);
                exit();
                
            case 'update_banner':
                $id = intval($_POST['banner_id']);
                $title = trim($_POST['title']);
                $subtitle = trim($_POST['subtitle']);
                $link_url = trim($_POST['link_url']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Handle image upload
                $image_update = '';
                if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] === 0) {
                    $upload_dir = '../uploads/banners/';
                    $file_extension = pathinfo($_FILES['banner_image']['name'], PATHINFO_EXTENSION);
                    $filename = 'banner_' . time() . '_' . uniqid() . '.' . $file_extension;
                    $image_path = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['banner_image']['tmp_name'], $image_path)) {
                        $image_update = ', image_path = ?';
                        $image_path = 'uploads/banners/' . $filename;
                    }
                }
                
                if ($image_update) {
                    $query = "UPDATE advertisement_banners SET title = ?, subtitle = ?, link_url = ?, is_active = ?" . $image_update . " WHERE id = ?";
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$title, $subtitle, $link_url, $is_active, $image_path, $id]);
                } else {
                    $query = "UPDATE advertisement_banners SET title = ?, subtitle = ?, link_url = ?, is_active = ? WHERE id = ?";
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$title, $subtitle, $link_url, $is_active, $id]);
                }
                
                echo json_encode(['success' => true, 'message' => 'Banner updated successfully']);
                exit();
                
            case 'delete_banner':
                $id = intval($_POST['banner_id']);
                
                $query = "DELETE FROM advertisement_banners WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$id]);
                
                echo json_encode(['success' => true, 'message' => 'Banner deleted successfully']);
                exit();
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit();
    }
}

// Create advertisement_banners table if it doesn't exist
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS advertisement_banners (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        subtitle TEXT,
        image_path VARCHAR(500),
        link_url VARCHAR(500),
        is_active TINYINT(1) DEFAULT 1,
        display_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    // Table creation failed
}

// Get all banners
$banners = [];
try {
    $query = "SELECT * FROM advertisement_banners ORDER BY created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Query failed
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advertisement Banners - GIRA Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
        max-width: 1200px;
        margin: 0 auto;
        padding: 2rem;
    }
    
    .card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        padding: 2rem;
        margin-bottom: 2rem;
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
    .btn-success { background: #48bb78; color: white; }
    .btn-danger { background: #f56565; color: white; }
    .btn-outline { background: transparent; border: 2px solid #e2e8f0; color: #4a5568; }
    
    .banner-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-top: 2rem;
    }
    
    .banner-card {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        overflow: hidden;
        transition: transform 0.2s;
    }
    
    .banner-card:hover { transform: translateY(-2px); }
    
    .banner-image {
        width: 100%;
        height: 80px;
        object-fit: cover;
        background: #f7fafc;
    }
    
    .banner-content {
        padding: 1rem;
    }
    
    .banner-title {
        font-weight: 600;
        margin-bottom: 0.5rem;
    }
    
    .banner-subtitle {
        color: #718096;
        font-size: 0.9rem;
        margin-bottom: 1rem;
    }
    
    .banner-actions {
        display: flex;
        gap: 0.5rem;
    }
    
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
        margin: 5% auto;
        padding: 0;
        border-radius: 12px;
        max-width: 600px;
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
    }
    
    .modal-body { 
        padding: 1.5rem;
        max-height: 60vh;
        overflow-y: auto;
    }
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
    
    .status-badge {
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 500;
    }
    
    .status-active { background: #c6f6d5; color: #2f855a; }
    .status-inactive { background: #fed7d7; color: #c53030; }
    
    @media (max-width: 768px) {
        .container { padding: 1rem; }
        .header { padding: 1rem; }
        .header > div { 
            flex-direction: column; 
            gap: 1rem; 
            text-align: center;
        }
        .header h1 { font-size: 1.2rem; }
        .header p { font-size: 0.8rem; }
        .banner-grid { 
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        .modal-content { 
            margin: 2vh auto; 
            width: 95%; 
            max-height: 95vh;
            overflow-y: auto;
        }
        .modal-body { 
            padding: 1rem;
            max-height: 70vh;
            overflow-y: auto;
        }
        .form-control { 
            font-size: 16px;
            padding: 0.875rem;
        }
        .btn { 
            padding: 0.75rem 1rem; 
            font-size: 0.9rem;
            white-space: nowrap;
        }
        .modal-footer {
            display: flex !important;
            flex-direction: column;
            gap: 0.75rem;
            position: relative;
            z-index: 100;
        }
        .modal-footer .btn {
            width: 100% !important;
            min-height: 44px;
        }
        .banner-actions {
            flex-direction: row;
            justify-content: center;
        }
        .banner-actions .btn {
            flex: 1;
            max-width: 80px;
        }
    }
    
    @media (max-width: 480px) {
        body { font-size: 14px; }
        .header h1 { font-size: 1rem; }
        .header p { font-size: 0.7rem; }
        .card { 
            padding: 1rem;
            margin-bottom: 1rem;
        }
        .banner-card {
            margin-bottom: 1rem;
        }
        .banner-content {
            padding: 0.75rem;
        }
        .banner-title {
            font-size: 0.9rem;
        }
        .banner-subtitle {
            font-size: 0.8rem;
        }
        .modal-header { 
            padding: 1rem;
            text-align: center;
        }
        .modal-header h3 {
            font-size: 1rem;
        }
        .modal-footer { padding: 1rem; }
        .form-group {
            margin-bottom: 1rem;
        }
        .form-control {
            padding: 1rem;
            font-size: 16px;
        }
        .btn {
            padding: 0.875rem 1rem;
            font-size: 0.9rem;
        }
    }
    </style>
<?php include __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="header">
        <div style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1 style="margin-bottom: 0.5rem;">Advertisement Banners</h1>
                <p style="opacity: 0.9; margin: 0;">Manage wide-format sliding banners for the homepage (6:1 aspect ratio)</p>
            </div>
            <div style="display: flex; gap: 1rem;">
                <a href="dashboard.php" class="btn btn-outline" style="color: white; border-color: rgba(255,255,255,0.3);">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <button class="btn btn-success" onclick="showAddModal()">
                    <i class="fas fa-plus"></i> Add Banner
                </button>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <?php if (empty($banners)): ?>
            <div style="text-align: center; padding: 3rem; color: #718096;">
                <i class="fas fa-images" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                <h4>No Banners Created</h4>
                <p>Create your first advertisement banner to display on the homepage</p>
                <button class="btn btn-primary" onclick="showAddModal()" style="margin-top: 1rem;">
                    <i class="fas fa-plus"></i> Create First Banner
                </button>
            </div>
            <?php else: ?>
            <div class="banner-grid">
                <?php foreach ($banners as $banner): ?>
                <div class="banner-card">
                    <?php if ($banner['image_path']): ?>
                    <img src="../<?php echo htmlspecialchars($banner['image_path']); ?>" alt="Banner" class="banner-image">
                    <?php else: ?>
                    <div class="banner-image" style="display: flex; align-items: center; justify-content: center; background: #f7fafc;">
                        <i class="fas fa-image" style="font-size: 2rem; color: #cbd5e0;"></i>
                    </div>
                    <?php endif; ?>
                    
                    <div class="banner-content">
                        <div class="banner-title"><?php echo htmlspecialchars($banner['title']); ?></div>
                        <div class="banner-subtitle"><?php echo htmlspecialchars($banner['subtitle']); ?></div>
                        
                        <div style="margin-bottom: 1rem;">
                            <span class="status-badge <?php echo $banner['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                <?php echo $banner['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </div>
                        
                        <div class="banner-actions">
                            <button class="btn btn-outline" onclick="editBanner(<?php echo htmlspecialchars(json_encode($banner), ENT_QUOTES, 'UTF-8'); ?>)" style="padding: 0.5rem;">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-danger" onclick="deleteBanner(<?php echo $banner['id']; ?>)" style="padding: 0.5rem;">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add/Edit Banner Modal -->
    <div id="bannerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Add New Banner</h3>
                <button onclick="closeModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div class="modal-body">
                <form id="bannerForm" enctype="multipart/form-data">
                    <input type="hidden" id="bannerId" name="banner_id">
                    
                    <div class="form-group">
                        <label>Banner Title</label>
                        <input type="text" id="bannerTitle" name="title" class="form-control" placeholder="e.g., Special Offer - 50% Off" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Subtitle</label>
                        <input type="text" id="bannerSubtitle" name="subtitle" class="form-control" placeholder="e.g., Limited time offer">
                    </div>
                    
                    <div class="form-group">
                        <label>Banner Image</label>
                        <input type="file" id="bannerImage" name="banner_image" class="form-control" accept="image/*">
                        <small style="color: #718096; display: block; margin-top: 0.5rem;">Recommended size: 1200x200px (6:1 aspect ratio)</small>
                        <small style="color: #718096; display: block;">Wide banner format similar to your CallAfrica example</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Link URL (Optional)</label>
                        <input type="url" id="bannerLink" name="link_url" class="form-control" placeholder="https://example.com">
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="checkbox" id="bannerActive" name="is_active" checked>
                            <span>Active (show on homepage)</span>
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer" style="display: flex; gap: 1rem; justify-content: flex-end; position: relative; z-index: 10;">
                <button class="btn btn-outline" onclick="closeModal()" style="min-width: 80px;">Cancel</button>
                <button class="btn btn-primary" onclick="saveBanner()" id="saveBtn" style="min-width: 100px;">Add Banner</button>
            </div>
        </div>
    </div>

    <script>
    let isEditing = false;

    function showAddModal() {
        isEditing = false;
        document.getElementById('modalTitle').textContent = 'Add New Banner';
        document.getElementById('saveBtn').textContent = 'Add Banner';
        document.getElementById('bannerForm').reset();
        document.getElementById('bannerId').value = '';
        document.getElementById('bannerActive').checked = true;
        document.getElementById('bannerModal').style.display = 'block';
    }

    function editBanner(banner) {
        isEditing = true;
        document.getElementById('modalTitle').textContent = 'Edit Banner';
        document.getElementById('saveBtn').textContent = 'Update Banner';
        
        document.getElementById('bannerId').value = banner.id;
        document.getElementById('bannerTitle').value = banner.title;
        document.getElementById('bannerSubtitle').value = banner.subtitle || '';
        document.getElementById('bannerLink').value = banner.link_url || '';
        document.getElementById('bannerActive').checked = banner.is_active == 1;
        
        document.getElementById('bannerModal').style.display = 'block';
    }

    function closeModal() {
        document.getElementById('bannerModal').style.display = 'none';
    }

    function saveBanner() {
        const form = document.getElementById('bannerForm');
        const formData = new FormData(form);
        
        const action = isEditing ? 'update_banner' : 'add_banner';
        formData.append('action', action);
        formData.append('csrf_token', '<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>');
        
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

    function deleteBanner(id) {
        if (!confirm('Are you sure you want to delete this banner?')) return;
        
        const formData = new FormData();
        formData.append('action', 'delete_banner');
        formData.append('banner_id', id);
        formData.append('csrf_token', '<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>');
        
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

    window.onclick = function(event) {
        const modal = document.getElementById('bannerModal');
        if (event.target === modal) {
            closeModal();
        }
    }
    </script>
</body>
</html>