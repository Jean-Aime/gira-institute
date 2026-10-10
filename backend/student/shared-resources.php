<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Mark resource as read if clicked
if (isset($_GET['read']) && is_numeric($_GET['read'])) {
    $query = "UPDATE shared_resources SET is_read = 1 WHERE id = ? AND student_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$_GET['read'], $_SESSION['user_id']]);
}

// Get shared resources for this student
$query = "SELECT sr.*, u.full_name as admin_name 
          FROM shared_resources sr 
          JOIN users u ON sr.admin_id = u.id 
          WHERE sr.student_id = ? 
          ORDER BY sr.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$resources = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Shared Resources - GIRA Student</title>
    <link rel="stylesheet" href="../assets/css/student-portal-pro.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3>Student Portal</h3>
                <p><?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Student'); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard-pro.php">📊 Dashboard</a></li>
                <li><a href="my-courses-pro.php">📚 My Courses</a></li>
                <li><a href="my-services-pro.php">🛠️ My Services</a></li>
                <li><a href="certificates-pro.php">🏆 Certificates</a></li>
                <li><a href="orders-pro.php">📋 Orders</a></li>
                <li><a href="shared-resources.php" class="active">📁 Shared Resources</a></li>
                <li><a href="chat.php">💬 Chat with Admin</a></li>
                <li><a href="profile-pro.php">👤 Profile</a></li>
                <li><a href="../courses.php">🔍 Browse Courses</a></li>
                <li><a href="../logout.php">🚪 Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="welcome-hero">
                <div class="welcome-content">
                    <h1>📁 Shared Resources</h1>
                    <p>Access documents, videos, and links shared by your instructors</p>
                </div>
            </div>
        
            <?php if (empty($resources)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📁</div>
                    <h3>No Resources Shared Yet</h3>
                    <p>Your instructors haven't shared any resources with you yet. Check back later!</p>
                </div>
            <?php else: ?>
                <div class="resources-grid">
                    <?php foreach ($resources as $resource): ?>
                        <div class="resource-card <?php echo !$resource['is_read'] ? 'unread' : ''; ?>">
                            <div class="resource-header">
                                <h3 class="resource-title">
                                    <?php echo htmlspecialchars($resource['title']); ?>
                                    <?php if (!$resource['is_read']): ?>
                                        <span class="new-badge">New</span>
                                    <?php endif; ?>
                                </h3>
                                <div class="resource-type-icon">
                                    <?php 
                                    echo $resource['resource_type'] === 'document' ? '📄' : 
                                         (in_array($resource['resource_type'], ['video_url', 'video_file']) ? '🎥' : '🔗');
                                    ?>
                                </div>
                            </div>
                            
                            <p class="resource-description"><?php echo htmlspecialchars($resource['description']); ?></p>
                            
                            <div class="resource-meta">
                                <span class="shared-by">Shared by: <?php echo htmlspecialchars($resource['admin_name']); ?></span>
                                <span class="shared-date"><?php echo date('M j, Y', strtotime($resource['created_at'])); ?></span>
                            </div>
                            
                            <div class="resource-actions">
                                <?php if ($resource['resource_type'] === 'video_file'): ?>
                                    <button class="btn resource-btn video" onclick="openVideoModal('<?php echo $resource['id']; ?>', '<?php echo htmlspecialchars($resource['title']); ?>')">
                                        🎥 Watch Video
                                    </button>
                                <?php else: ?>
                                    <a href="view-resource.php?id=<?php echo $resource['id']; ?>" 
                                       class="btn resource-btn <?php echo $resource['resource_type'] === 'document' ? 'document' : ($resource['resource_type'] === 'link' ? 'link' : 'video'); ?>" 
                                       target="_blank">
                                        <?php 
                                        if ($resource['resource_type'] === 'document') {
                                            echo '📄 Open Document';
                                        } elseif ($resource['resource_type'] === 'video_url') {
                                            echo '🎥 Watch Video';
                                        } else {
                                            echo '🔗 Open Link';
                                        }
                                        ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script>
        // Check if there's an error parameter
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('error')) {
            alert('Error accessing resource. Please try again or contact admin.');
        }
    </script>

    <style>
        .resources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        .resource-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }
        
        .resource-card.unread {
            border-color: #667eea;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.15);
        }
        
        .resource-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        
        .resource-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #1e293b;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .new-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-size: 0.75rem;
            padding: 2px 8px;
            border-radius: 12px;
            font-weight: 500;
        }
        
        .resource-type-icon {
            font-size: 1.5rem;
        }
        
        .resource-description {
            color: #64748b;
            margin-bottom: 1rem;
            line-height: 1.5;
        }
        
        .resource-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            color: #64748b;
        }
        
        .resource-actions {
            display: flex;
            gap: 0.75rem;
        }
        
        .resource-btn {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.875rem;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
        }
        
        .resource-btn.document {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
        }
        
        .resource-btn.video {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }
        
        .resource-btn.link {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .resource-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            color: white;
            text-decoration: none;
        }
        

        
        .video-modal {
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            display: none;
            align-items: center;
            justify-content: center;
        }
        
        .video-modal-content {
            background: white;
            border-radius: 12px;
            width: 90%;
            max-width: 800px;
            overflow: hidden;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }
        
        .video-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.5rem;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .video-header h3 {
            margin: 0;
            color: #1e293b;
            font-size: 1.125rem;
        }
        
        .video-close {
            color: #64748b;
            font-size: 24px;
            font-weight: bold;
            cursor: pointer;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            transition: all 0.2s;
        }
        
        .video-close:hover {
            background: #e2e8f0;
            color: #1e293b;
        }
        
        #videoPlayer {
            width: 100%;
            height: 400px;
            background: black;
        }
    </style>
</body>
</html>