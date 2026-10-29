<?php
require_once __DIR__ . '/../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
require_once '../includes/auth.php';
require_once '../config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || $auth->isAdmin()) {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_POST['action']) {
            case 'accept_class':
                $class_id = intval($_POST['class_id']);
                
                // Check if student is invited to this class
                $query = "SELECT zcs.*, zc.* FROM zoom_class_students zcs 
                         JOIN zoom_classes zc ON zcs.class_id = zc.id 
                         WHERE zcs.class_id = ? AND zcs.student_id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$class_id, $user_id]);
                $class = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($class) {
                    $stmt = $conn->prepare("UPDATE zoom_class_students SET status = 'accepted' WHERE class_id = ? AND student_id = ?");
                    $stmt->execute([$class_id, $user_id]);
                    
                    echo json_encode(['success' => true, 'message' => 'Class accepted successfully']);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Class not found']);
                }
                exit();
                
            case 'decline_class':
                $class_id = intval($_POST['class_id']);
                
                $stmt = $conn->prepare("UPDATE zoom_class_students SET status = 'declined' WHERE class_id = ? AND student_id = ?");
                $stmt->execute([$class_id, $user_id]);
                
                echo json_encode(['success' => true, 'message' => 'Class declined']);
                exit();
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit();
    }
}

// Get student's Zoom classes
$zoom_classes = [];
try {
    $query = "SELECT zc.*, c.title as course_title, zcs.status as student_status,
              CASE 
                WHEN zc.scheduled_datetime > NOW() THEN 'upcoming'
                WHEN zc.scheduled_datetime <= NOW() AND DATE_ADD(zc.scheduled_datetime, INTERVAL zc.duration_minutes MINUTE) > NOW() THEN 'live'
                ELSE 'completed'
              END as class_status
              FROM zoom_classes zc
              JOIN zoom_class_students zcs ON zc.id = zcs.class_id
              JOIN courses c ON zc.course_id = c.id
              WHERE zcs.student_id = ?
              ORDER BY zc.scheduled_datetime ASC";
    $stmt = $conn->prepare($query);
    $stmt->execute([$user_id]);
    $zoom_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Handle error
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Zoom Classes - GIRA Learning</title>
    <link rel="stylesheet" href="../assets/css/style.css">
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
    
    .classes-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
        gap: 1.5rem;
        margin-top: 2rem;
    }
    
    .class-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        overflow: hidden;
        transition: transform 0.2s;
    }
    
    .class-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    
    .class-header {
        padding: 1.5rem;
        border-bottom: 1px solid #e2e8f0;
    }
    
    .class-title {
        font-size: 1.2rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: #2d3748;
    }
    
    .class-course {
        color: #667eea;
        font-weight: 500;
        margin-bottom: 1rem;
    }
    
    .class-datetime {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #4a5568;
        margin-bottom: 0.5rem;
    }
    
    .class-duration {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #4a5568;
    }
    
    .class-body {
        padding: 1.5rem;
    }
    
    .class-description {
        color: #718096;
        line-height: 1.6;
        margin-bottom: 1.5rem;
    }
    
    .class-status {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.9rem;
        font-weight: 500;
        margin-bottom: 1rem;
    }
    
    .status-upcoming {
        background: #bee3f8;
        color: #2b6cb0;
    }
    
    .status-live {
        background: #c6f6d5;
        color: #2f855a;
        animation: pulse 2s infinite;
    }
    
    .status-completed {
        background: #e2e8f0;
        color: #4a5568;
    }
    
    .status-pending {
        background: #fef5e7;
        color: #d69e2e;
    }
    
    .status-accepted {
        background: #c6f6d5;
        color: #2f855a;
    }
    
    .status-declined {
        background: #fed7d7;
        color: #c53030;
    }
    
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.7; }
    }
    
    .class-actions {
        display: flex;
        gap: 0.75rem;
        flex-wrap: wrap;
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
        font-size: 0.9rem;
    }
    
    .btn-primary { background: #667eea; color: white; }
    .btn-success { background: #48bb78; color: white; }
    .btn-danger { background: #f56565; color: white; }
    .btn-outline { background: transparent; border: 2px solid #e2e8f0; color: #4a5568; }
    
    .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: #718096;
    }
    
    .back-button {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        color: white;
        text-decoration: none;
        font-weight: 500;
        opacity: 0.9;
        transition: opacity 0.2s;
    }
    
    .back-button:hover {
        opacity: 1;
    }
    
    @media (max-width: 768px) {
        .container { padding: 1rem; }
        .header { padding: 1rem; }
        .classes-grid { grid-template-columns: 1fr; }
        .class-actions { flex-direction: column; }
        .btn { justify-content: center; }
    }
    </style>
<?php include __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="header">
        <div style="max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1 style="margin-bottom: 0.5rem;">My Zoom Classes</h1>
                <p style="opacity: 0.9; margin: 0;">View and manage your scheduled video classes</p>
            </div>
            <a href="dashboard-pro.php" class="back-button">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <div class="container">
        <?php if (empty($zoom_classes)): ?>
        <div class="empty-state">
            <i class="fas fa-video" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.3;"></i>
            <h3>No Zoom Classes Scheduled</h3>
            <p>You don't have any Zoom classes scheduled at the moment.</p>
            <p>Check back later or contact your instructor for more information.</p>
        </div>
        <?php else: ?>
        <div class="classes-grid">
            <?php foreach ($zoom_classes as $class): ?>
            <div class="class-card">
                <div class="class-header">
                    <div class="class-title"><?php echo htmlspecialchars($class['title']); ?></div>
                    <div class="class-course">
                        <i class="fas fa-book"></i> <?php echo htmlspecialchars($class['course_title']); ?>
                    </div>
                    <div class="class-datetime">
                        <i class="fas fa-calendar"></i>
                        <?php echo date('M j, Y \a\t g:i A', strtotime($class['scheduled_datetime'])); ?>
                    </div>
                    <div class="class-duration">
                        <i class="fas fa-clock"></i>
                        <?php echo $class['duration_minutes']; ?> minutes
                    </div>
                </div>
                
                <div class="class-body">
                    <?php if ($class['description']): ?>
                    <div class="class-description">
                        <?php echo nl2br(htmlspecialchars($class['description'])); ?>
                    </div>
                    <?php endif; ?>
                    
                    <div style="display: flex; gap: 1rem; margin-bottom: 1rem; flex-wrap: wrap;">
                        <!-- Class Status -->
                        <span class="class-status status-<?php echo $class['class_status']; ?>">
                            <?php if ($class['class_status'] === 'live'): ?>
                                <i class="fas fa-circle"></i> Live Now
                            <?php elseif ($class['class_status'] === 'upcoming'): ?>
                                <i class="fas fa-clock"></i> Upcoming
                            <?php else: ?>
                                <i class="fas fa-check"></i> Completed
                            <?php endif; ?>
                        </span>
                        
                        <!-- Student Status -->
                        <span class="class-status status-<?php echo $class['student_status']; ?>">
                            <?php if ($class['student_status'] === 'pending'): ?>
                                <i class="fas fa-hourglass-half"></i> Pending Response
                            <?php elseif ($class['student_status'] === 'accepted'): ?>
                                <i class="fas fa-check"></i> Accepted
                            <?php else: ?>
                                <i class="fas fa-times"></i> Declined
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <div class="class-actions">
                        <?php if ($class['student_status'] === 'pending'): ?>
                            <button class="btn btn-success" onclick="acceptClass(<?php echo $class['id']; ?>)">
                                <i class="fas fa-check"></i> Accept
                            </button>
                            <button class="btn btn-danger" onclick="declineClass(<?php echo $class['id']; ?>)">
                                <i class="fas fa-times"></i> Decline
                            </button>
                        <?php elseif ($class['student_status'] === 'accepted'): ?>
                            <?php if ($class['class_status'] === 'live' || $class['class_status'] === 'upcoming'): ?>
                                <a href="<?php echo htmlspecialchars($class['zoom_link']); ?>" target="_blank" class="btn btn-primary">
                                    <i class="fas fa-video"></i> Join Class
                                </a>
                            <?php endif; ?>
                            <?php if ($class['class_status'] === 'upcoming'): ?>
                                <button class="btn btn-outline" onclick="declineClass(<?php echo $class['id']; ?>)">
                                    <i class="fas fa-times"></i> Cancel
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color: #718096; font-style: italic;">
                                <i class="fas fa-info-circle"></i> You declined this class
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <script>
    function acceptClass(classId) {
        if (!confirm('Are you sure you want to accept this Zoom class?')) return;
        
        const formData = new FormData();
        formData.append('action', 'accept_class');
        formData.append('class_id', classId);
        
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
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred', 'error');
        });
    }

    function declineClass(classId) {
        if (!confirm('Are you sure you want to decline this Zoom class?')) return;
        
        const formData = new FormData();
        formData.append('action', 'decline_class');
        formData.append('class_id', classId);
        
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
    </script>
</body>
</html>