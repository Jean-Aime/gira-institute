<?php
session_start();
require_once '../includes/auth.php';
require_once '../config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Create table if not exists
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS service_resources (
        id INT AUTO_INCREMENT PRIMARY KEY,
        service_request_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        file_path VARCHAR(500),
        file_type VARCHAR(50),
        shared_by INT NOT NULL,
        shared_by_role ENUM('admin','student') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    // Table creation failed
}

// Get service resources for user's completed services
$query = "SELECT sres.*, u.full_name as shared_by_name, sreq.title as service_title
          FROM service_requests sreq
          LEFT JOIN service_resources sres ON sreq.id = sres.service_request_id
          LEFT JOIN users u ON sres.shared_by = u.id
          WHERE sreq.user_id = ? AND sreq.status = 'completed' AND sres.id IS NOT NULL
          ORDER BY sres.created_at DESC";
try {
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $resources = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $resources = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Resources - GIRA Student</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard">
        <div class="sidebar">
            <div class="sidebar-header">
                <h3>GIRA Student</h3>
                <p><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard-pro.php">📊 Dashboard</a></li>
                <li><a href="my-courses-pro.php">📚 My Courses</a></li>
                <li><a href="my-services-pro.php">🛠️ My Services</a></li>
                <li><a href="certificates-pro.php">🏆 Certificates</a></li>
                <li><a href="orders-pro.php">📋 Orders</a></li>
                <li><a href="service-resources.php" class="active">📁 Service Resources</a></li>
                <li><a href="profile-pro.php">👤 Profile</a></li>
                <li><a href="../logout.php">🚪 Logout</a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="page-header">
                <h1>Service Resources</h1>
                <p>Files and documents shared for your completed services</p>
            </div>

            <div class="card">
                <?php if (empty($resources)): ?>
                <div class="empty-state">
                    <i class="fas fa-folder-open empty-icon"></i>
                    <h3>No Service Resources</h3>
                    <p>Resources will appear here when services are completed and files are shared</p>
                    <a href="my-services-pro.php" class="btn btn-primary">View My Services</a>
                </div>
                <?php else: ?>
                <div class="resources-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 1.5rem;">
                    <?php foreach ($resources as $resource): ?>
                    <div class="resource-card" style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.5rem; background: white; transition: all 0.3s ease;">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                            <h4 style="margin: 0; color: var(--text-primary);"><?php echo htmlspecialchars($resource['title']); ?></h4>
                            <?php if ($resource['file_type']): ?>
                            <span class="status-badge status-info"><?php echo strtoupper($resource['file_type']); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div style="margin-bottom: 1rem;">
                            <small style="color: var(--text-secondary); font-weight: 600;">Service: <?php echo htmlspecialchars($resource['service_title']); ?></small>
                        </div>
                        
                        <?php if ($resource['description']): ?>
                        <p style="color: var(--text-secondary); margin-bottom: 1rem; line-height: 1.5;"><?php echo htmlspecialchars($resource['description']); ?></p>
                        <?php endif; ?>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; padding-top: 1rem; border-top: 1px solid #f0f0f0;">
                            <div>
                                <small style="color: var(--text-light); display: block;">Shared by</small>
                                <strong style="color: var(--text-primary);"><?php echo htmlspecialchars($resource['shared_by_name']); ?></strong>
                                <small style="color: var(--text-secondary);">(<?php echo ucfirst($resource['shared_by_role']); ?>)</small>
                            </div>
                            <small style="color: var(--text-light);"><?php echo date('M j, Y', strtotime($resource['created_at'])); ?></small>
                        </div>
                        
                        <?php if ($resource['file_path']): ?>
                        <a href="../<?php echo htmlspecialchars($resource['file_path']); ?>" class="btn btn-primary" target="_blank" style="width: 100%; text-align: center;">
                            <i class="fas fa-download"></i> Download Resource
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>