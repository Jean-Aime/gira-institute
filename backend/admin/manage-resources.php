<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
checkAdmin();
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Handle delete action.
// A GET delete needs its own token: gira_csrf_require() only inspects mutating
// methods, and this legacy screen links to ?delete=ID.
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    if (!gira_csrf_is_valid(isset($_GET['_csrf']) && is_string($_GET['_csrf']) ? $_GET['_csrf'] : null)) {
        http_response_code(403);
        echo 'Request blocked: reload the page and try again.';
        exit();
    }
    $query = "DELETE FROM shared_resources WHERE id = ? AND admin_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$_GET['delete'], $_SESSION['user_id']]);
    $success = "Resource deleted successfully!";
}

// Get shared resources by this admin
$query = "SELECT sr.*, u.full_name as student_name, u.email as student_email 
          FROM shared_resources sr 
          JOIN users u ON sr.student_id = u.id 
          WHERE sr.admin_id = ? 
          ORDER BY sr.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$resources = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Shared Resources - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="admin-header">
                <h1 class="admin-title">📋 Manage Shared Resources</h1>
            </div>

            <div class="card">
                <?php if (isset($success)): ?>
                    <div class="success-message">
                        <div class="success-icon">✓</div>
                        <span><?php echo $success; ?></span>
                    </div>
                <?php endif; ?>

                <?php if (empty($resources)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📁</div>
                        <h3>No Resources Shared</h3>
                        <p>You haven't shared any resources yet.</p>
                        <a href="share-resources.php" class="btn">Share First Resource</a>
                    </div>
                <?php else: ?>
                    <div class="resources-table">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Student</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Shared Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($resources as $resource): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($resource['title']); ?></strong>
                                            <?php if ($resource['description']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($resource['description'], 0, 50)) . '...'; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($resource['student_name']); ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($resource['student_email']); ?></small>
                                        </td>
                                        <td>
                                            <span class="resource-type-badge <?php echo $resource['resource_type']; ?>">
                                                <?php $types = [
                                                    'document' => '📄 Document',
                                                    'video_url' => '🎥 Video URL',
                                                    'video_file' => '🎥 Video File',
                                                    'link' => '🔗 Link'
                                                ];
                                                echo $types[$resource['resource_type']] ?? $resource['resource_type'];
                                                ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($resource['is_read']): ?>
                                                <span class="status-badge read">✓ Read</span>
                                            <?php else: ?>
                                                <span class="status-badge unread">● Unread</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($resource['created_at'])); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <?php if ($resource['resource_type'] === 'document' || $resource['resource_type'] === 'video_file'): ?>
                                                    <a href="<?php echo $resource['file_path']; ?>" class="btn-action view" target="_blank" title="View">👁️</a>
                                                <?php elseif ($resource['resource_type'] === 'video_url'): ?>
                                                    <a href="<?php echo $resource['video_url']; ?>" class="btn-action view" target="_blank" title="View">👁️</a>
                                                <?php elseif ($resource['resource_type'] === 'link'): ?>
                                                    <a href="<?php echo $resource['external_link']; ?>" class="btn-action view" target="_blank" title="View">👁️</a>
                                                <?php endif; ?>
                                                <button class="btn-action delete" onclick="deleteResource(<?php echo $resource['id']; ?>)" title="Delete">🗑️</button>
                                            </div>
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

    <script>
        function deleteResource(id) {
            if (confirm('Are you sure you want to delete this resource?')) {
                window.location.href = '?delete=' + encodeURIComponent(id) + '&_csrf=' + encodeURIComponent('<?php echo $_SESSION['csrf_token']; ?>');
            }
        }
    </script>

    <style>
        .resources-table {
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        
        .table th,
        .table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .table th {
            background: #f8fafc;
            font-weight: 600;
            color: #1e293b;
        }
        
        .resource-type-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .resource-type-badge.document {
            background: #dbeafe;
            color: #1d4ed8;
        }
        
        .resource-type-badge.video_url,
        .resource-type-badge.video_file {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .resource-type-badge.link {
            background: #d1fae5;
            color: #059669;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .status-badge.read {
            background: #d1fae5;
            color: #059669;
        }
        
        .status-badge.unread {
            background: #fef3c7;
            color: #d97706;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-action {
            width: 32px;
            height: 32px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 0.875rem;
            transition: all 0.2s;
        }
        
        .btn-action.view {
            background: #f1f5f9;
            color: #475569;
        }
        
        .btn-action.delete {
            background: #fef2f2;
            color: #dc2626;
        }
        
        .btn-action:hover {
            transform: scale(1.1);
        }
        
        .success-message {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem 1.5rem;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border-radius: 8px;
            margin-bottom: 2rem;
            font-weight: 500;
        }
        
        .success-icon {
            width: 20px;
            height: 20px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #64748b;
        }
        
        .empty-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
    </style>
</body>
</html>