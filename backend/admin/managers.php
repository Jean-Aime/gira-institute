<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
require_once '../config/database.php';

checkAdmin();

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
            case 'add_manager':
                $full_name = trim($_POST['full_name']);
                $email = trim($_POST['email']);
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $permissions = json_encode($_POST['permissions'] ?? []);
                
                // Check if email already exists
                $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    echo json_encode(['success' => false, 'error' => 'Email already exists']);
                    exit();
                }
                
                // Create user account with username
                $username = strtolower(str_replace(' ', '', $full_name)) . rand(100, 999);
                $stmt = $conn->prepare("INSERT INTO users (full_name, email, username, password, role, is_active, email_verified) VALUES (?, ?, ?, ?, 'manager', 1, 1)");
                $stmt->execute([$full_name, $email, $username, $password]);
                $user_id = $conn->lastInsertId();
                
                // Save permissions in managers table
                $stmt = $conn->prepare("INSERT INTO managers (user_id, permissions, created_by) VALUES (?, ?, ?)");
                $stmt->execute([$user_id, $permissions, $_SESSION['user_id']]);
                
                echo json_encode(['success' => true, 'message' => 'Manager added successfully']);
                exit();
                
            case 'update_permissions':
                $user_id = intval($_POST['user_id']);
                $permissions = json_encode($_POST['permissions'] ?? []);
                
                // Update permissions in managers table
                $stmt = $conn->prepare("UPDATE managers SET permissions = ?, updated_at = NOW() WHERE user_id = ?");
                $stmt->execute([$permissions, $user_id]);
                
                echo json_encode(['success' => true, 'message' => 'Permissions updated successfully']);
                exit();
                
            case 'delete_manager':
                $user_id = intval($_POST['user_id']);
                
                // Delete from managers table
                $stmt = $conn->prepare("DELETE FROM managers WHERE user_id = ?");
                $stmt->execute([$user_id]);
                
                // Update user role back to student
                $stmt = $conn->prepare("UPDATE users SET role = 'student' WHERE id = ?");
                $stmt->execute([$user_id]);
                
                echo json_encode(['success' => true, 'message' => 'Manager removed successfully']);
                exit();
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit();
    }
}

// Get all managers with their permissions
$managers = [];
try {
    $query = "SELECT u.*, m.permissions, m.created_at as manager_since 
              FROM users u 
              LEFT JOIN managers m ON u.id = m.user_id 
              WHERE u.role = 'manager' 
              ORDER BY u.created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $managers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Handle error
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Management - GIRA Admin</title>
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
    
    .managers-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 1.5rem;
        margin-top: 2rem;
    }
    
    .manager-card {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 1.5rem;
        transition: transform 0.2s;
    }
    
    .manager-card:hover { transform: translateY(-2px); }
    
    .manager-name {
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: #2d3748;
    }
    
    .manager-email {
        color: #718096;
        margin-bottom: 1rem;
    }
    
    .manager-actions {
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
    
    .permission-checkbox input:checked + span {
        font-weight: 600;
        color: #667eea;
    }
    
    .permission-checkbox:has(input:checked) {
        border-color: #667eea;
        background: #f7fafc;
    }
    
    @media (max-width: 768px) {
        .container { padding: 1rem; }
        .header { padding: 1rem; }
        .managers-grid { grid-template-columns: 1fr; }
    }
    </style>
<?php include __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="header">
        <div style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1 style="margin-bottom: 0.5rem;">Manager Management</h1>
                <p style="opacity: 0.9; margin: 0;">Manage system managers and their permissions</p>
            </div>
            <div style="display: flex; gap: 1rem;">
                <a href="dashboard.php" class="btn btn-outline" style="color: white; border-color: rgba(255,255,255,0.3);">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <button class="btn btn-success" onclick="showAddModal()">
                    <i class="fas fa-plus"></i> Add Manager
                </button>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <?php if (empty($managers)): ?>
            <div style="text-align: center; padding: 3rem; color: #718096;">
                <i class="fas fa-users-cog" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                <h4>No Managers Added</h4>
                <p>Add managers to help you manage different aspects of the system</p>
                <button class="btn btn-primary" onclick="showAddModal()" style="margin-top: 1rem;">
                    <i class="fas fa-plus"></i> Add First Manager
                </button>
            </div>
            <?php else: ?>
            <div class="managers-grid">
                <?php foreach ($managers as $manager): 
                    $permissions = json_decode($manager['permissions'] ?? '[]', true);
                ?>
                <div class="manager-card">
                    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                        <div style="width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 1.2rem;">
                            <?php echo strtoupper(substr($manager['full_name'], 0, 1)); ?>
                        </div>
                        <div style="flex: 1;">
                            <div class="manager-name"><?php echo htmlspecialchars($manager['full_name']); ?></div>
                            <div class="manager-email"><?php echo htmlspecialchars($manager['email']); ?></div>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 1rem;">
                        <strong style="font-size: 0.85rem; color: #4a5568;">Permissions:</strong>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.5rem;">
                            <?php if (empty($permissions)): ?>
                                <span style="color: #718096; font-size: 0.85rem;">No permissions assigned</span>
                            <?php else: 
                                $permissionLabels = [
                                    'manage_services' => '🛠️ Services',
                                    'manage_courses' => '📚 Courses',
                                    'manage_categories' => '📁 Categories',
                                    'manage_videos' => '🎥 Videos',
                                    'manage_banners' => '🖼️ Banners',
                                    'manage_orders' => '💰 Orders',
                                    'manage_publications' => '📰 Publications'
                                ];
                                foreach ($permissions as $perm): 
                                    if (isset($permissionLabels[$perm])):
                            ?>
                                <span style="background: #e6fffa; color: #234e52; padding: 0.25rem 0.75rem; border-radius: 12px; font-size: 0.75rem; font-weight: 500;">
                                    <?php echo $permissionLabels[$perm]; ?>
                                </span>
                            <?php 
                                    endif;
                                endforeach; 
                            endif; ?>
                        </div>
                    </div>
                    
                    <div class="manager-actions">
                        <button class="btn btn-primary" onclick="editPermissions(<?php echo $manager['id']; ?>, '<?php echo htmlspecialchars($manager['full_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($manager['permissions'] ?? '[]', ENT_QUOTES); ?>')" style="padding: 0.5rem;">
                            <i class="fas fa-edit"></i> Edit Permissions
                        </button>
                        <button class="btn btn-danger" onclick="deleteManager(<?php echo $manager['id']; ?>)" style="padding: 0.5rem;">
                            <i class="fas fa-trash"></i> Remove
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Edit Permissions Modal -->
    <div id="editPermissionsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Manager Permissions</h3>
                <button onclick="closeEditModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div class="modal-body">
                <div style="margin-bottom: 1.5rem; padding: 1rem; background: #f7fafc; border-radius: 6px;">
                    <strong id="editManagerName" style="color: #2d3748;"></strong>
                    <p style="color: #718096; font-size: 0.875rem; margin-top: 0.25rem;">Update the permissions for this manager</p>
                </div>
                
                <form id="editPermissionsForm">
                    <input type="hidden" id="editManagerId" name="user_id">
                    
                    <div class="form-group">
                        <label style="margin-bottom: 1rem;">Select Permissions</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px; cursor: pointer; transition: all 0.2s;" class="permission-checkbox">
                                <input type="checkbox" name="edit_permissions[]" value="manage_services" style="width: 18px; height: 18px;">
                                <span>🛠️ Manage Services</span>
                            </label>
                            
                            <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px; cursor: pointer; transition: all 0.2s;" class="permission-checkbox">
                                <input type="checkbox" name="edit_permissions[]" value="manage_courses" style="width: 18px; height: 18px;">
                                <span>📚 Manage Courses</span>
                            </label>
                            
                            <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px; cursor: pointer; transition: all 0.2s;" class="permission-checkbox">
                                <input type="checkbox" name="edit_permissions[]" value="manage_categories" style="width: 18px; height: 18px;">
                                <span>📁 Manage Categories</span>
                            </label>
                            
                            <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px; cursor: pointer; transition: all 0.2s;" class="permission-checkbox">
                                <input type="checkbox" name="edit_permissions[]" value="manage_videos" style="width: 18px; height: 18px;">
                                <span>🎥 Manage Videos</span>
                            </label>
                            
                            <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px; cursor: pointer; transition: all 0.2s;" class="permission-checkbox">
                                <input type="checkbox" name="edit_permissions[]" value="manage_banners" style="width: 18px; height: 18px;">
                                <span>🖼️ Manage Banners</span>
                            </label>
                            
                            <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px; cursor: pointer; transition: all 0.2s;" class="permission-checkbox">
                                <input type="checkbox" name="edit_permissions[]" value="manage_orders" style="width: 18px; height: 18px;">
                                <span>💰 Manage Orders</span>
                            </label>
                            
                            <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px; cursor: pointer; transition: all 0.2s;" class="permission-checkbox">
                                <input type="checkbox" name="edit_permissions[]" value="manage_publications" style="width: 18px; height: 18px;">
                                <span>📰 Manage Publications</span>
                            </label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeEditModal()">Cancel</button>
                <button class="btn btn-primary" onclick="updatePermissions()">Update Permissions</button>
            </div>
        </div>
    </div>

    <!-- Add Manager Modal -->
    <div id="managerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Manager</h3>
                <button onclick="closeModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div class="modal-body">
                <form id="managerForm">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" id="managerName" name="full_name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="managerEmail" name="email" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" id="managerPassword" name="password" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label style="margin-bottom: 1rem;">Permissions</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px; cursor: pointer; transition: all 0.2s;" class="permission-checkbox">
                                <input type="checkbox" name="permissions[]" value="manage_services" style="width: 18px; height: 18px;">
                                <span>🛠️ Manage Services</span>
                            </label>
                            
                            <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px; cursor: pointer; transition: all 0.2s;" class="permission-checkbox">
                                <input type="checkbox" name="permissions[]" value="manage_courses" style="width: 18px; height: 18px;">
                                <span>📚 Manage Courses</span>
                            </label>
                            
                            <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px; cursor: pointer; transition: all 0.2s;" class="permission-checkbox">
                                <input type="checkbox" name="permissions[]" value="manage_categories" style="width: 18px; height: 18px;">
                                <span>📁 Manage Categories</span>
                            </label>
                            
                            <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px; cursor: pointer; transition: all 0.2s;" class="permission-checkbox">
                                <input type="checkbox" name="permissions[]" value="manage_videos" style="width: 18px; height: 18px;">
                                <span>🎥 Manage Videos</span>
                            </label>
                            
                            <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px; cursor: pointer; transition: all 0.2s;" class="permission-checkbox">
                                <input type="checkbox" name="permissions[]" value="manage_banners" style="width: 18px; height: 18px;">
                                <span>🖼️ Manage Banners</span>
                            </label>
                            
                            <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px; cursor: pointer; transition: all 0.2s;" class="permission-checkbox">
                                <input type="checkbox" name="permissions[]" value="manage_orders" style="width: 18px; height: 18px;">
                                <span>💰 Manage Orders</span>
                            </label>
                            
                            <label style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px; cursor: pointer; transition: all 0.2s;" class="permission-checkbox">
                                <input type="checkbox" name="permissions[]" value="manage_publications" style="width: 18px; height: 18px;">
                                <span>📰 Manage Publications</span>
                            </label>
                        </div>
                        <small style="color: #718096; margin-top: 0.5rem; display: block;">Select which areas this manager can access</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button class="btn btn-primary" onclick="saveManager()">Add Manager</button>
            </div>
        </div>
    </div>

    <script>
    function showAddModal() {
        document.getElementById('managerForm').reset();
        document.getElementById('managerModal').style.display = 'block';
    }

    function closeModal() {
        document.getElementById('managerModal').style.display = 'none';
    }

    function saveManager() {
        const form = document.getElementById('managerForm');
        const formData = new FormData(form);
        
        // Collect selected permissions
        const permissions = [];
        document.querySelectorAll('input[name="permissions[]"]:checked').forEach(checkbox => {
            permissions.push(checkbox.value);
        });
        
        // Remove default FormData permissions and add as array
        formData.delete('permissions[]');
        permissions.forEach(perm => {
            formData.append('permissions[]', perm);
        });
        
        formData.append('action', 'add_manager');
        formData.append('csrf_token', '<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>');
        
        // Validation
        if (!formData.get('full_name') || !formData.get('email') || !formData.get('password')) {
            alert('Please fill in all required fields');
            return;
        }
        
        if (permissions.length === 0) {
            if (!confirm('No permissions selected. This manager will have limited access. Continue?')) {
                return;
            }
        }
        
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
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred');
        });
    }

    function deleteManager(id) {
        if (!confirm('Are you sure you want to remove this manager?')) return;
        
        const formData = new FormData();
        formData.append('action', 'delete_manager');
        formData.append('user_id', id);
        formData.append('csrf_token', '<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>');
        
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

    function editPermissions(userId, managerName, permissionsJson) {
        // Parse permissions
        let permissions = [];
        try {
            permissions = JSON.parse(permissionsJson);
        } catch (e) {
            permissions = [];
        }
        
        // Set manager info
        document.getElementById('editManagerId').value = userId;
        document.getElementById('editManagerName').textContent = managerName;
        
        // Uncheck all checkboxes first
        document.querySelectorAll('input[name="edit_permissions[]"]').forEach(checkbox => {
            checkbox.checked = false;
        });
        
        // Check the permissions this manager has
        permissions.forEach(perm => {
            const checkbox = document.querySelector(`input[name="edit_permissions[]"][value="${perm}"]`);
            if (checkbox) {
                checkbox.checked = true;
            }
        });
        
        // Show modal
        document.getElementById('editPermissionsModal').style.display = 'block';
    }
    
    function closeEditModal() {
        document.getElementById('editPermissionsModal').style.display = 'none';
    }
    
    function updatePermissions() {
        const form = document.getElementById('editPermissionsForm');
        const formData = new FormData(form);
        
        // Collect selected permissions
        const permissions = [];
        document.querySelectorAll('input[name="edit_permissions[]"]:checked').forEach(checkbox => {
            permissions.push(checkbox.value);
        });
        
        // Remove default FormData permissions and add as array
        formData.delete('edit_permissions[]');
        permissions.forEach(perm => {
            formData.append('permissions[]', perm);
        });
        
        formData.append('action', 'update_permissions');
        formData.append('csrf_token', '<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>');
        
        fetch('', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                closeEditModal();
                location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred');
        });
    }

    window.onclick = function(event) {
        const managerModal = document.getElementById('managerModal');
        const editModal = document.getElementById('editPermissionsModal');
        
        if (event.target === managerModal) {
            closeModal();
        }
        if (event.target === editModal) {
            closeEditModal();
        }
    }
    </script>
</body>
</html>