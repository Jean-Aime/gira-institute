<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
checkAdminOrManager();
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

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
            case 'add_publication':
                $title = trim($_POST['title']);
                $content = trim($_POST['content']);
                $excerpt = trim($_POST['excerpt']);
                $category = $_POST['category'];
                $author = trim($_POST['author']) ?: 'GIRA Team';
                $is_published = isset($_POST['is_published']) ? 1 : 0;
                $is_featured = isset($_POST['is_featured']) ? 1 : 0;
                
                $featured_image = '';
                if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === 0) {
                    $upload_dir = '../uploads/publications/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $file_extension = pathinfo($_FILES['featured_image']['name'], PATHINFO_EXTENSION);
                    $filename = 'pub_' . time() . '_' . uniqid() . '.' . $file_extension;
                    $featured_image = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $featured_image)) {
                        $featured_image = 'uploads/publications/' . $filename;
                    } else {
                        echo json_encode(['success' => false, 'error' => 'Failed to upload image']);
                        exit();
                    }
                }
                
                // Handle document attachment
                $attachment_path = '';
                if (isset($_FILES['document_attachment']) && $_FILES['document_attachment']['error'] === 0) {
                    $upload_dir = '../uploads/publications/documents/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $file_extension = pathinfo($_FILES['document_attachment']['name'], PATHINFO_EXTENSION);
                    $filename = 'doc_' . time() . '_' . uniqid() . '.' . $file_extension;
                    $attachment_path = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['document_attachment']['tmp_name'], $attachment_path)) {
                        $attachment_path = 'uploads/publications/documents/' . $filename;
                    }
                }
                
                $query = "INSERT INTO publications (title, content, excerpt, featured_image, attachment_path, category, author, is_published, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($query);
                $stmt->execute([$title, $content, $excerpt, $featured_image, $attachment_path, $category, $author, $is_published, $is_featured]);
                
                $publication_id = $conn->lastInsertId();
                
                // Handle additional images
                if (isset($_FILES['additional_images'])) {
                    $images_dir = '../uploads/publications/images/';
                    if (!is_dir($images_dir)) {
                        mkdir($images_dir, 0755, true);
                    }
                    
                    foreach ($_FILES['additional_images']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['additional_images']['error'][$key] === 0) {
                            $file_extension = pathinfo($_FILES['additional_images']['name'][$key], PATHINFO_EXTENSION);
                            $filename = 'img_' . time() . '_' . uniqid() . '.' . $file_extension;
                            $image_path = $images_dir . $filename;
                            
                            if (move_uploaded_file($tmp_name, $image_path)) {
                                $image_path = 'uploads/publications/images/' . $filename;
                                $stmt = $conn->prepare("INSERT INTO publication_images (publication_id, image_path, display_order) VALUES (?, ?, ?)");
                                $stmt->execute([$publication_id, $image_path, $key]);
                            }
                        }
                    }
                }
                
                echo json_encode(['success' => true, 'message' => 'Publication added successfully']);
                exit();
                
            case 'update_publication':
                $id = intval($_POST['publication_id']);
                $title = trim($_POST['title']);
                $content = trim($_POST['content']);
                $excerpt = trim($_POST['excerpt']);
                $category = $_POST['category'];
                $author = trim($_POST['author']) ?: 'GIRA Team';
                $is_published = isset($_POST['is_published']) ? 1 : 0;
                $is_featured = isset($_POST['is_featured']) ? 1 : 0;
                
                $image_update = '';
                if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === 0) {
                    $upload_dir = '../uploads/publications/';
                    $file_extension = pathinfo($_FILES['featured_image']['name'], PATHINFO_EXTENSION);
                    $filename = 'pub_' . time() . '_' . uniqid() . '.' . $file_extension;
                    $featured_image = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $featured_image)) {
                        $image_update = ', featured_image = ?';
                        $featured_image = 'uploads/publications/' . $filename;
                    }
                }
                
                if ($image_update) {
                    $query = "UPDATE publications SET title = ?, content = ?, excerpt = ?, category = ?, author = ?, is_published = ?, is_featured = ?" . $image_update . " WHERE id = ?";
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$title, $content, $excerpt, $category, $author, $is_published, $is_featured, $featured_image, $id]);
                } else {
                    $query = "UPDATE publications SET title = ?, content = ?, excerpt = ?, category = ?, author = ?, is_published = ?, is_featured = ? WHERE id = ?";
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$title, $content, $excerpt, $category, $author, $is_published, $is_featured, $id]);
                }
                
                echo json_encode(['success' => true, 'message' => 'Publication updated successfully']);
                exit();
                
            case 'delete_publication':
                $id = intval($_POST['publication_id']);
                
                $query = "DELETE FROM publications WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$id]);
                
                echo json_encode(['success' => true, 'message' => 'Publication deleted successfully']);
                exit();
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit();
    }
}

// Get all publications
$publications = [];
try {
    $query = "SELECT * FROM publications ORDER BY created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $publications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table doesn't exist
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publications Management - GIRA Admin</title>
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
    
    .publications-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 1.5rem;
        margin-top: 2rem;
    }
    
    .publication-card {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        overflow: hidden;
        transition: transform 0.2s;
    }
    
    .publication-card:hover { transform: translateY(-2px); }
    
    .publication-image {
        width: 100%;
        height: 150px;
        object-fit: cover;
        background: #f7fafc;
    }
    
    .publication-content {
        padding: 1rem;
    }
    
    .publication-title {
        font-weight: 600;
        margin-bottom: 0.5rem;
    }
    
    .publication-excerpt {
        color: #718096;
        font-size: 0.9rem;
        margin-bottom: 1rem;
    }
    
    .publication-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        font-size: 0.8rem;
        color: #718096;
    }
    
    .publication-actions {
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
        margin: 2% auto;
        padding: 0;
        border-radius: 12px;
        max-width: 800px;
        max-height: 95vh;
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
    
    textarea.form-control {
        min-height: 120px;
        resize: vertical;
    }
    
    .status-badge {
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 500;
    }
    
    .status-published { background: #c6f6d5; color: #2f855a; }
    .status-draft { background: #fed7d7; color: #c53030; }
    .status-featured { background: #bee3f8; color: #2b6cb0; }
    
    @media (max-width: 768px) {
        .container { padding: 1rem; }
        .header { padding: 1rem; }
        .publications-grid { grid-template-columns: 1fr; }
        .modal-content { margin: 2vh auto; width: 95%; }
        .modal-body { padding: 1rem; }
    }
    </style>
<?php include __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="header">
        <div style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1 style="margin-bottom: 0.5rem;">Publications Management</h1>
                <p style="opacity: 0.9; margin: 0;">Manage news, events, research and blog posts</p>
            </div>
            <div style="display: flex; gap: 1rem;">
                <a href="dashboard.php" class="btn btn-outline" style="color: white; border-color: rgba(255,255,255,0.3);">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <button class="btn btn-success" onclick="showAddModal()">
                    <i class="fas fa-plus"></i> Add Publication
                </button>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <?php if (empty($publications)): ?>
            <div style="text-align: center; padding: 3rem; color: #718096;">
                <i class="fas fa-newspaper" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                <h4>No Publications Created</h4>
                <p>Create your first publication to share news, events, or research</p>
                <button class="btn btn-primary" onclick="showAddModal()" style="margin-top: 1rem;">
                    <i class="fas fa-plus"></i> Create First Publication
                </button>
            </div>
            <?php else: ?>
            <div class="publications-grid">
                <?php foreach ($publications as $pub): ?>
                <div class="publication-card">
                    <?php if ($pub['featured_image']): ?>
                    <img src="../<?php echo htmlspecialchars($pub['featured_image']); ?>" alt="Publication" class="publication-image">
                    <?php else: ?>
                    <div class="publication-image" style="display: flex; align-items: center; justify-content: center; background: #f7fafc;">
                        <i class="fas fa-newspaper" style="font-size: 2rem; color: #cbd5e0;"></i>
                    </div>
                    <?php endif; ?>
                    
                    <div class="publication-content">
                        <div class="publication-meta">
                            <span><?php echo ucfirst($pub['category']); ?></span>
                            <span><?php echo date('M j, Y', strtotime($pub['created_at'])); ?></span>
                        </div>
                        
                        <div class="publication-title"><?php echo htmlspecialchars($pub['title']); ?></div>
                        <div class="publication-excerpt"><?php echo htmlspecialchars(substr($pub['excerpt'] ?: $pub['content'], 0, 100)) . '...'; ?></div>
                        
                        <div style="margin-bottom: 1rem;">
                            <span class="status-badge <?php echo $pub['is_published'] ? 'status-published' : 'status-draft'; ?>">
                                <?php echo $pub['is_published'] ? 'Published' : 'Draft'; ?>
                            </span>
                            <?php if ($pub['is_featured']): ?>
                            <span class="status-badge status-featured">Featured</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="publication-actions">
                            <button class="btn btn-outline" onclick="editPublication(<?php echo htmlspecialchars(json_encode($pub), ENT_QUOTES, 'UTF-8'); ?>)" style="padding: 0.5rem;">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-danger" onclick="deletePublication(<?php echo $pub['id']; ?>)" style="padding: 0.5rem;">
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

    <!-- Add/Edit Publication Modal -->
    <div id="publicationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Add New Publication</h3>
                <button onclick="closeModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div class="modal-body">
                <form id="publicationForm" enctype="multipart/form-data">
                    <input type="hidden" id="publicationId" name="publication_id">
                    
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" id="publicationTitle" name="title" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Category</label>
                        <select id="publicationCategory" name="category" class="form-control" required>
                            <option value="blog">Blog Post</option>
                            <option value="news">News</option>
                            <option value="events">Events</option>
                            <option value="research">Research</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Author</label>
                        <input type="text" id="publicationAuthor" name="author" class="form-control" placeholder="GIRA Team">
                    </div>
                    
                    <div class="form-group">
                        <label>Excerpt (Optional)</label>
                        <textarea id="publicationExcerpt" name="excerpt" class="form-control" placeholder="Brief summary..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Content</label>
                        <textarea id="publicationContent" name="content" class="form-control" style="min-height: 200px;" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Featured Image</label>
                        <input type="file" id="publicationImage" name="featured_image" class="form-control" accept="image/*">
                    </div>
                    
                    <div class="form-group">
                        <label>Additional Images</label>
                        <input type="file" id="additionalImages" name="additional_images[]" class="form-control" accept="image/*" multiple>
                        <small style="color: #718096;">Select multiple images to add to the publication</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Document Attachment</label>
                        <input type="file" id="documentAttachment" name="document_attachment" class="form-control" accept=".pdf,.doc,.docx,.txt,.ppt,.pptx,.xls,.xlsx">
                        <small style="color: #718096;">Attach a document (PDF, Word, PowerPoint, Excel, etc.)</small>
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="checkbox" id="publicationPublished" name="is_published" checked>
                            <span>Published (visible to public)</span>
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="checkbox" id="publicationFeatured" name="is_featured">
                            <span>Featured (highlight on homepage)</span>
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer" style="display: flex; gap: 1rem; justify-content: flex-end;">
                <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button class="btn btn-primary" onclick="savePublication()" id="saveBtn">Add Publication</button>
            </div>
        </div>
    </div>

    <script>
    let isEditing = false;

    function showAddModal() {
        isEditing = false;
        document.getElementById('modalTitle').textContent = 'Add New Publication';
        document.getElementById('saveBtn').textContent = 'Add Publication';
        document.getElementById('publicationForm').reset();
        document.getElementById('publicationId').value = '';
        document.getElementById('publicationPublished').checked = true;
        document.getElementById('publicationModal').style.display = 'block';
    }

    function editPublication(pub) {
        isEditing = true;
        document.getElementById('modalTitle').textContent = 'Edit Publication';
        document.getElementById('saveBtn').textContent = 'Update Publication';
        
        document.getElementById('publicationId').value = pub.id;
        document.getElementById('publicationTitle').value = pub.title;
        document.getElementById('publicationCategory').value = pub.category;
        document.getElementById('publicationAuthor').value = pub.author || '';
        document.getElementById('publicationExcerpt').value = pub.excerpt || '';
        document.getElementById('publicationContent').value = pub.content;
        document.getElementById('publicationPublished').checked = pub.is_published == 1;
        document.getElementById('publicationFeatured').checked = pub.is_featured == 1;
        
        document.getElementById('publicationModal').style.display = 'block';
    }

    function closeModal() {
        document.getElementById('publicationModal').style.display = 'none';
    }

    function savePublication() {
        const form = document.getElementById('publicationForm');
        const formData = new FormData(form);
        
        const action = isEditing ? 'update_publication' : 'add_publication';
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

    function deletePublication(id) {
        if (!confirm('Are you sure you want to delete this publication?')) return;
        
        const formData = new FormData();
        formData.append('action', 'delete_publication');
        formData.append('publication_id', id);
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
        const modal = document.getElementById('publicationModal');
        if (event.target === modal) {
            closeModal();
        }
    }
    </script>
</body>
</html>