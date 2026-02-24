<?php
session_start();
require_once '../includes/auth.php';
require_once '../config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || $_SESSION['role'] !== 'manager') {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Get manager permissions
$permissions = [];
try {
    $stmt = $conn->prepare("SELECT permissions FROM managers WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $manager = $stmt->fetch(PDO::FETCH_ASSOC);
    $permissions = json_decode($manager['permissions'] ?? '[]', true) ?? [];
} catch (PDOException $e) {
    // Handle error
}

function hasPermission($permission, $permissions) {
    return in_array($permission, $permissions);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard - GIRA</title>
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
    
    .permissions-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
        margin-top: 2rem;
    }
    
    .permission-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        padding: 2rem;
        text-align: center;
        transition: transform 0.2s;
        text-decoration: none;
        color: inherit;
    }
    
    .permission-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        text-decoration: none;
        color: inherit;
    }
    
    .permission-card.disabled {
        opacity: 0.5;
        cursor: not-allowed;
        pointer-events: none;
    }
    
    .permission-icon {
        font-size: 3rem;
        margin-bottom: 1rem;
        color: #667eea;
    }
    
    .permission-title {
        font-size: 1.25rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: #2d3748;
    }
    
    .permission-description {
        color: #718096;
        font-size: 0.9rem;
    }
    
    .no-permissions {
        text-align: center;
        padding: 4rem 2rem;
        color: #718096;
    }
    
    @media (max-width: 768px) {
        .container { padding: 1rem; }
        .header { padding: 1rem; }
        .permissions-grid { grid-template-columns: 1fr; }
    }
    </style>
</head>
<body>
    <div class="header">
        <div style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1 style="margin-bottom: 0.5rem;">Manager Dashboard</h1>
                <p style="opacity: 0.9; margin: 0;">Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Manager'); ?></p>
            </div>
            <a href="../logout.php" style="color: white; text-decoration: none; opacity: 0.9;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <div class="container">
        <?php if (empty($permissions)): ?>
        <div class="no-permissions">
            <i class="fas fa-lock" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.3;"></i>
            <h3>No Permissions Assigned</h3>
            <p>Contact your administrator to get permissions assigned to your account.</p>
        </div>
        <?php else: ?>
        <div class="permissions-grid">
            <a href="../admin/services.php" class="permission-card <?php echo !hasPermission('services', $permissions) ? 'disabled' : ''; ?>">
                <div class="permission-icon"><i class="fas fa-cogs"></i></div>
                <div class="permission-title">Services Management</div>
                <div class="permission-description">Manage services and service requests</div>
            </a>
            
            <a href="../admin/courses.php" class="permission-card <?php echo !hasPermission('courses', $permissions) ? 'disabled' : ''; ?>">
                <div class="permission-icon"><i class="fas fa-book"></i></div>
                <div class="permission-title">Courses Management</div>
                <div class="permission-description">Create and manage courses</div>
            </a>
            
            <a href="../admin/publications.php" class="permission-card <?php echo !hasPermission('publications', $permissions) ? 'disabled' : ''; ?>">
                <div class="permission-icon"><i class="fas fa-newspaper"></i></div>
                <div class="permission-title">Publications Management</div>
                <div class="permission-description">Manage news, events, and blog posts</div>
            </a>
            
            <a href="../admin/banners.php" class="permission-card <?php echo !hasPermission('banners', $permissions) ? 'disabled' : ''; ?>">
                <div class="permission-icon"><i class="fas fa-images"></i></div>
                <div class="permission-title">Banners Management</div>
                <div class="permission-description">Manage advertisement banners</div>
            </a>
            
            <a href="../admin/manage-resources.php" class="permission-card <?php echo !hasPermission('resources', $permissions) ? 'disabled' : ''; ?>">
                <div class="permission-icon"><i class="fas fa-folder"></i></div>
                <div class="permission-title">Resource Management</div>
                <div class="permission-description">Manage shared resources and files</div>
            </a>
            
            <a href="../admin/videos.php" class="permission-card <?php echo !hasPermission('videos', $permissions) ? 'disabled' : ''; ?>">
                <div class="permission-icon"><i class="fas fa-video"></i></div>
                <div class="permission-title">Videos Management</div>
                <div class="permission-description">Manage video content and uploads</div>
            </a>
            
            <a href="../admin/categories.php" class="permission-card <?php echo !hasPermission('categories', $permissions) ? 'disabled' : ''; ?>">
                <div class="permission-icon"><i class="fas fa-tags"></i></div>
                <div class="permission-title">Categories Management</div>
                <div class="permission-description">Manage service and course categories</div>
            </a>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>