<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
require_once '../includes/manager_permissions.php';
checkAdminOrManager();
requirePermission('manage_videos');
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

$message = '';

// Handle form submissions
if ($_POST) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $title = $_POST['title'] ?? '';
        $youtube_url = $_POST['youtube_url'] ?? '';
        $description = $_POST['description'] ?? '';
        $display_order = $_POST['display_order'] ?? 0;
        
        if ($title && $youtube_url) {
            $stmt = $conn->prepare("INSERT INTO hero_videos (title, youtube_url, description, display_order, created_at) VALUES (?, ?, ?, ?, NOW())");
            if ($stmt->execute([$title, $youtube_url, $description, $display_order])) {
                $message = 'Video added successfully!';
            }
        }
    }
    
    if ($action === 'update') {
        $id = $_POST['id'] ?? '';
        $title = $_POST['title'] ?? '';
        $youtube_url = $_POST['youtube_url'] ?? '';
        $description = $_POST['description'] ?? '';
        $display_order = $_POST['display_order'] ?? 0;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        if ($id && $title && $youtube_url) {
            $stmt = $conn->prepare("UPDATE hero_videos SET title = ?, youtube_url = ?, description = ?, display_order = ?, is_active = ? WHERE id = ?");
            if ($stmt->execute([$title, $youtube_url, $description, $display_order, $is_active, $id])) {
                $message = 'Video updated successfully!';
            }
        }
    }
    
    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        if ($id) {
            $stmt = $conn->prepare("DELETE FROM hero_videos WHERE id = ?");
            if ($stmt->execute([$id])) {
                $message = 'Video deleted successfully!';
            }
        }
    }
}

// Ensure table exists and get videos
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS hero_videos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        youtube_url VARCHAR(500) NOT NULL,
        description TEXT,
        is_active TINYINT(1) DEFAULT 1,
        display_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    // Table creation failed
}

$stmt = $conn->prepare("SELECT * FROM hero_videos ORDER BY display_order, title");
$stmt->execute();
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hero Videos Management - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <h1>Hero Videos Management</h1>
            
            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if ($message): ?>
                <div class="alert alert-success"><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($message); ?></div>
            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 endif; ?>

            <!-- Add Video Form -->
            <div class="card" style="margin-bottom: 2rem;">
                <h2>Add New Hero Video</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem;">
                        <div class="form-group">
                            <label for="title">Title *</label>
                            <input type="text" id="title" name="title" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="display_order">Display Order</label>
                            <input type="number" id="display_order" name="display_order" class="form-control" value="0">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="youtube_url">YouTube URL *</label>
                        <input type="url" id="youtube_url" name="youtube_url" class="form-control" placeholder="https://www.youtube.com/watch?v=..." required>
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Add Video</button>
                </form>
            </div>

            <!-- Videos List -->
            <div class="card">
                <h2>Hero Videos</h2>
                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 if (empty($videos)): ?>
                    <p>No videos found.</p>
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
                                    <th>YouTube URL</th>
                                    <th>Status</th>
                                    <th>Order</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
require_once '../includes/session.php';
checkAdmin();
?>
 foreach ($videos as $video): ?>
                                <tr>
                                    <td><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($video['title']); ?></td>
                                    <td>
                                        <a href="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars($video['youtube_url']); ?>" target="_blank" style="color: var(--primary-blue);">
                                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars(substr($video['youtube_url'], 0, 50)) . '...'; ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $video['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                            <?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $video['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td><?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $video['display_order']; ?></td>
                                    <td>
                                        <button onclick="editVideo(<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo htmlspecialchars(json_encode($video)); ?>)" class="btn btn-secondary" style="margin-right: 0.5rem;">Edit</button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php
require_once '../includes/session.php';
checkAdmin();
?>
 echo $video['id']; ?>">
                                            <button type="submit" class="btn btn-danger">Delete</button>
                                        </form>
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
        </main>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 2rem; border-radius: 12px; width: 90%; max-width: 600px; max-height: 90%; overflow-y: auto;">
            <h3>Edit Hero Video</h3>
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                    <div class="form-group">
                        <label for="edit_title">Title *</label>
                        <input type="text" id="edit_title" name="title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_display_order">Display Order</label>
                        <input type="number" id="edit_display_order" name="display_order" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit_youtube_url">YouTube URL *</label>
                    <input type="url" id="edit_youtube_url" name="youtube_url" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" id="edit_is_active" name="is_active"> Active
                    </label>
                </div>
                <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                    <button type="button" onclick="closeModal()" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editVideo(video) {
            document.getElementById('edit_id').value = video.id;
            document.getElementById('edit_title').value = video.title;
            document.getElementById('edit_youtube_url').value = video.youtube_url;
            document.getElementById('edit_description').value = video.description || '';
            document.getElementById('edit_display_order').value = video.display_order;
            document.getElementById('edit_is_active').checked = video.is_active == 1;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        // Close modal when clicking outside
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>