<?php
require_once '../includes/session.php';
require_once '../config/database.php';
require_once '../includes/manager_permissions.php';

checkAdminOrManager();

$database = new Database();
$conn = $database->getConnection();

// Get current user info
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$username = $_SESSION['username'] ?? 'Unknown';

// Get manager permissions if manager
$permissions = [];
if ($role === 'manager') {
    $query = "SELECT permissions FROM managers WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        $permissions = json_decode($result['permissions'], true);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Permissions - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .permission-check {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            max-width: 800px;
            margin: 2rem auto;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .info-label {
            font-weight: bold;
            color: #4a5568;
        }
        .info-value {
            color: #2d3748;
        }
        .permission-list {
            margin-top: 1rem;
        }
        .permission-item {
            padding: 0.5rem 1rem;
            margin: 0.5rem 0;
            background: #e6fffa;
            border-left: 4px solid #38b2ac;
            border-radius: 4px;
        }
        .no-permissions {
            padding: 1rem;
            background: #fed7d7;
            border-left: 4px solid #f56565;
            border-radius: 4px;
            color: #742a2a;
        }
        .test-section {
            margin-top: 2rem;
            padding: 1rem;
            background: #f7fafc;
            border-radius: 8px;
        }
        .test-result {
            padding: 0.5rem 1rem;
            margin: 0.5rem 0;
            border-radius: 4px;
        }
        .test-pass {
            background: #c6f6d5;
            border-left: 4px solid #38a169;
            color: #22543d;
        }
        .test-fail {
            background: #fed7d7;
            border-left: 4px solid #e53e3e;
            color: #742a2a;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <h1>Permission Check</h1>
            
            <div class="permission-check">
                <h2>Current User Information</h2>
                
                <div class="info-row">
                    <span class="info-label">User ID:</span>
                    <span class="info-value"><?php echo htmlspecialchars($user_id); ?></span>
                </div>
                
                <div class="info-row">
                    <span class="info-label">Username:</span>
                    <span class="info-value"><?php echo htmlspecialchars($username); ?></span>
                </div>
                
                <div class="info-row">
                    <span class="info-label">Role:</span>
                    <span class="info-value"><?php echo htmlspecialchars($role); ?></span>
                </div>
                
                <h3 style="margin-top: 2rem;">Assigned Permissions</h3>
                
                <?php if ($role === 'admin'): ?>
                    <div class="permission-item">
                        <strong>🔑 Administrator</strong> - Full access to all features
                    </div>
                <?php elseif (empty($permissions)): ?>
                    <div class="no-permissions">
                        ⚠️ No permissions assigned to this manager account
                    </div>
                <?php else: ?>
                    <div class="permission-list">
                        <?php foreach ($permissions as $perm): ?>
                            <div class="permission-item">
                                ✅ <?php echo htmlspecialchars($perm); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <div class="test-section">
                    <h3>Permission Tests</h3>
                    
                    <?php
                    $test_permissions = [
                        'manage_courses' => 'Manage Courses',
                        'manage_services' => 'Manage Services',
                        'manage_categories' => 'Manage Categories',
                        'manage_videos' => 'Manage Videos',
                        'manage_banners' => 'Manage Banners',
                        'manage_orders' => 'Manage Orders',
                        'manage_publications' => 'Manage Publications'
                    ];
                    
                    foreach ($test_permissions as $perm => $label):
                        $has_perm = hasPermission($perm);
                    ?>
                        <div class="test-result <?php echo $has_perm ? 'test-pass' : 'test-fail'; ?>">
                            <?php echo $has_perm ? '✅' : '❌'; ?> 
                            <?php echo htmlspecialchars($label); ?>
                            (<?php echo htmlspecialchars($perm); ?>)
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div style="margin-top: 2rem;">
                    <a href="dashboard.php" class="btn">← Back to Dashboard</a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
