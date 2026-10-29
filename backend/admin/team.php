<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
checkAdmin();
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

$message = '';

// Handle form submissions
if ($_POST) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = $_POST['name'] ?? '';
        $position = $_POST['position'] ?? '';
        $bio = $_POST['bio'] ?? '';
        $email = $_POST['email'] ?? '';
        $linkedin_url = $_POST['linkedin_url'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $display_order = $_POST['display_order'] ?? 0;
        $is_future = isset($_POST['is_future']) ? 1 : 0;
        
        // Handle file upload
        $image_url = '';
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/team/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $file_extension = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $file_extension;
            $upload_path = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                $image_url = 'uploads/team/' . $filename;
            }
        }
        
        if ($name && $position) {
            $stmt = $conn->prepare("INSERT INTO team_members (name, position, bio, email, linkedin_url, phone, image_url, display_order, is_future, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            if ($stmt->execute([$name, $position, $bio, $email, $linkedin_url, $phone, $image_url, $display_order, $is_future])) {
                $message = 'Team member added successfully!';
            }
        }
    }
    
    if ($action === 'update') {
        $id = $_POST['id'] ?? '';
        $name = $_POST['name'] ?? '';
        $position = $_POST['position'] ?? '';
        $bio = $_POST['bio'] ?? '';
        $email = $_POST['email'] ?? '';
        $linkedin_url = $_POST['linkedin_url'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $display_order = $_POST['display_order'] ?? 0;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $is_future = isset($_POST['is_future']) ? 1 : 0;
        
        // Handle file upload
        $image_url = '';
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/team/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $file_extension = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $file_extension;
            $upload_path = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                $image_url = 'uploads/team/' . $filename;
            }
        }
        
        // If no new image uploaded, keep existing image
        if (!$image_url) {
            $stmt = $conn->prepare("SELECT image_url FROM team_members WHERE id = ?");
            $stmt->execute([$id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            $image_url = $existing['image_url'] ?? '';
        }
        
        if ($id && $name && $position) {
            $stmt = $conn->prepare("UPDATE team_members SET name = ?, position = ?, bio = ?, email = ?, linkedin_url = ?, phone = ?, image_url = ?, display_order = ?, is_active = ?, is_future = ? WHERE id = ?");
            if ($stmt->execute([$name, $position, $bio, $email, $linkedin_url, $phone, $image_url, $display_order, $is_active, $is_future, $id])) {
                $message = 'Team member updated successfully!';
            }
        }
    }
    
    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        if ($id) {
            $stmt = $conn->prepare("DELETE FROM team_members WHERE id = ?");
            if ($stmt->execute([$id])) {
                $message = 'Team member deleted successfully!';
            }
        }
    }
}

// Ensure table exists and get team members
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS team_members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        position VARCHAR(255) NOT NULL,
        bio TEXT,
        image_url VARCHAR(500),
        linkedin_url VARCHAR(500),
        email VARCHAR(255),
        phone VARCHAR(50),
        is_active TINYINT(1) DEFAULT 1,
        is_future TINYINT(1) DEFAULT 0,
        display_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $conn->exec("ALTER TABLE team_members ADD COLUMN IF NOT EXISTS is_future TINYINT(1) DEFAULT 0");
} catch (PDOException $e) {
    // Table creation failed
}

$stmt = $conn->prepare("SELECT * FROM team_members ORDER BY is_future, display_order, name");
$stmt->execute();
$team_members = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Team Management - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
    .dashboard {
        display: flex;
        min-height: 100vh;
    }
    .main-content {
        flex: 1;
        margin-left: 280px;
        padding: 2rem;
        background: #f8fafc;
    }
    .card {
        background: white;
        padding: 2rem;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }
    .form-control {
        width: 100%;
        padding: 0.75rem;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-size: 1rem;
    }
    .btn {
        padding: 0.5rem 1rem;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    .btn-primary {
        background: var(--gradient-primary);
        color: white;
    }
    .btn-secondary {
        background: #6b7280;
        color: white;
    }
    .btn-danger {
        background: #dc2626;
        color: white;
    }
    @media (max-width: 768px) {
        .main-content {
            margin-left: 0;
            padding: 1rem;
        }
    }
    </style>
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <h1 style="color: #1e40af; margin-bottom: 2rem;">Team Management</h1>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <!-- Add Team Member Form -->
            <div class="card" style="margin-bottom: 2rem;">
                <h2>Add New Team Member</h2>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem;">
                        <div class="form-group">
                            <label for="name">Name *</label>
                            <input type="text" id="name" name="name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="position">Position *</label>
                            <input type="text" id="position" name="position" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="text" id="phone" name="phone" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="linkedin_url">LinkedIn URL</label>
                            <input type="url" id="linkedin_url" name="linkedin_url" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="display_order">Display Order</label>
                            <input type="number" id="display_order" name="display_order" class="form-control" value="0">
                        </div>
                        <div class="form-group">
                            <label for="profile_image">Profile Picture</label>
                            <input type="file" id="profile_image" name="profile_image" class="form-control" accept="image/*">
                        </div>
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="is_future"> Future Team Member
                            </label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="bio">Bio</label>
                        <textarea id="bio" name="bio" class="form-control" rows="3"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Add Team Member</button>
                </form>
            </div>

            <!-- Team Members List -->
            <div class="card">
                <h2>Team Members</h2>
                <?php if (empty($team_members)): ?>
                    <p>No team members found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Profile</th>
                                    <th>Name</th>
                                    <th>Position</th>
                                    <th>Email</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Order</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($team_members as $member): ?>
                                <tr>
                                    <td>
                                        <?php if ($member['image_url']): ?>
                                        <img src="../<?php echo htmlspecialchars($member['image_url']); ?>" alt="<?php echo htmlspecialchars($member['name']); ?>" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                        <?php else: ?>
                                        <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #1e40af 0%, #059669 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                            <?php echo strtoupper(substr($member['name'], 0, 2)); ?>
                                        </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($member['name']); ?></td>
                                    <td><?php echo htmlspecialchars($member['position']); ?></td>
                                    <td><?php echo htmlspecialchars($member['email'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo ($member['is_future'] ?? 0) ? 'status-pending' : 'status-completed'; ?>">
                                            <?php echo ($member['is_future'] ?? 0) ? 'Future' : 'Current'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $member['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                            <?php echo $member['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $member['display_order']; ?></td>
                                    <td>
                                        <button onclick="editMember(<?php echo htmlspecialchars(json_encode($member)); ?>)" class="btn btn-secondary" style="margin-right: 0.5rem;">Edit</button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $member['id']; ?>">
                                            <button type="submit" class="btn btn-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 2rem; border-radius: 12px; width: 90%; max-width: 600px; max-height: 90%; overflow-y: auto;">
            <h3>Edit Team Member</h3>
            <form method="POST" id="editForm" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                    <div class="form-group">
                        <label for="edit_name">Name *</label>
                        <input type="text" id="edit_name" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_position">Position *</label>
                        <input type="text" id="edit_position" name="position" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_email">Email</label>
                        <input type="email" id="edit_email" name="email" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit_phone">Phone</label>
                        <input type="text" id="edit_phone" name="phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit_linkedin_url">LinkedIn URL</label>
                        <input type="url" id="edit_linkedin_url" name="linkedin_url" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit_display_order">Display Order</label>
                        <input type="number" id="edit_display_order" name="display_order" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit_profile_image">Profile Picture</label>
                        <input type="file" id="edit_profile_image" name="profile_image" class="form-control" accept="image/*">
                        <small style="color: #666;">Leave empty to keep current image</small>
                    </div>
                </div>
                <div class="form-group">
                    <label for="edit_bio">Bio</label>
                    <textarea id="edit_bio" name="bio" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" id="edit_is_active" name="is_active"> Active
                    </label>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" id="edit_is_future" name="is_future"> Future Team Member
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
        function editMember(member) {
            document.getElementById('edit_id').value = member.id;
            document.getElementById('edit_name').value = member.name;
            document.getElementById('edit_position').value = member.position;
            document.getElementById('edit_email').value = member.email || '';
            document.getElementById('edit_phone').value = member.phone || '';
            document.getElementById('edit_linkedin_url').value = member.linkedin_url || '';
            document.getElementById('edit_display_order').value = member.display_order;
            document.getElementById('edit_bio').value = member.bio || '';
            document.getElementById('edit_is_active').checked = member.is_active == 1;
            document.getElementById('edit_is_future').checked = (member.is_future || 0) == 1;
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