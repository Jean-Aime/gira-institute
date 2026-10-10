<?php
require_once '../includes/session.php';
checkAdmin();
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Get all service resources with service and user details
$query = "SELECT sr.*, sres.*, u.full_name as client_name, u.email as client_email,
                 s.name as service_name, assigned_user.full_name as assigned_to_name
          FROM service_resources sres
          JOIN service_requests sr ON sres.service_request_id = sr.id
          JOIN users u ON sr.user_id = u.id
          LEFT JOIN services s ON sr.service_id = s.id
          LEFT JOIN users assigned_user ON sr.assigned_to = assigned_user.id
          ORDER BY sres.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$resources = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group resources by service request
$grouped_resources = [];
foreach ($resources as $resource) {
    $service_id = $resource['service_request_id'];
    if (!isset($grouped_resources[$service_id])) {
        $grouped_resources[$service_id] = [
            'service_info' => $resource,
            'resources' => []
        ];
    }
    $grouped_resources[$service_id]['resources'][] = $resource;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Resources - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <h1>Service Resources Management</h1>
                <p>View and manage all files shared by students for their service requests</p>
            </div>

            <?php if (empty($grouped_resources)): ?>
            <div class="empty-state">
                <div class="empty-icon">📁</div>
                <h3>No Resources Shared Yet</h3>
                <p>Student-shared files will appear here when they upload resources for their services</p>
            </div>
            <?php else: ?>

            <div class="resources-section">
                <?php foreach ($grouped_resources as $service_id => $group): ?>
                <?php $service = $group['service_info']; ?>
                <div class="service-resource-card">
                    <div class="service-header">
                        <div class="service-info">
                            <h3><?php echo htmlspecialchars($service['service_name'] ?? $service['title']); ?></h3>
                            <div class="service-meta">
                                <span class="client-info">👤 <?php echo htmlspecialchars($service['client_name']); ?></span>
                                <span class="service-status status-<?php echo $service['status']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $service['status'])); ?>
                                </span>
                                <?php if ($service['assigned_to_name']): ?>
                                <span class="assigned-to">👨‍💼 <?php echo htmlspecialchars($service['assigned_to_name']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="resource-count">
                            <span class="count-badge"><?php echo count($group['resources']); ?> Files</span>
                        </div>
                    </div>

                    <div class="resources-list">
                        <?php foreach ($group['resources'] as $resource): ?>
                        <div class="resource-item">
                            <div class="resource-info">
                                <div class="resource-header">
                                    <h4><?php echo htmlspecialchars($resource['title']); ?></h4>
                                    <span class="shared-by-badge <?php echo $resource['shared_by_role']; ?>">
                                        <?php echo $resource['shared_by_role'] === 'student' ? '👤 Student' : '👨‍💼 Admin'; ?>
                                    </span>
                                </div>
                                <?php if ($resource['description']): ?>
                                <p class="resource-description"><?php echo htmlspecialchars($resource['description']); ?></p>
                                <?php endif; ?>
                                <div class="resource-meta">
                                    <span>📅 <?php echo date('M j, Y g:i A', strtotime($resource['created_at'])); ?></span>
                                    <?php if ($resource['file_type']): ?>
                                    <span class="file-type"><?php echo strtoupper($resource['file_type']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="resource-actions">
                                <?php if ($resource['file_path']): ?>
                                <a href="../<?php echo htmlspecialchars($resource['file_path']); ?>" 
                                   class="btn btn-sm btn-primary" target="_blank">
                                    📥 Download
                                </a>
                                <a href="../<?php echo htmlspecialchars($resource['file_path']); ?>" 
                                   class="btn btn-sm btn-outline" target="_blank">
                                    👁️ View
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="service-actions">
                        <a href="service-requests.php" class="btn btn-outline">View Service Details</a>
                        <button class="btn btn-success" onclick="shareAdminResource(<?php echo $service_id; ?>)">
                            📤 Share Resource Back
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <style>
    .resources-section {
        display: flex;
        flex-direction: column;
        gap: 2rem;
    }

    .service-resource-card {
        background: var(--bg-primary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-md);
    }

    .service-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        padding: 1.5rem;
        background: var(--bg-secondary);
        border-bottom: 1px solid var(--border-light);
    }

    .service-info h3 {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 0.75rem;
    }

    .service-meta {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        font-size: 0.875rem;
    }

    .client-info, .assigned-to {
        color: var(--text-secondary);
    }

    .service-status {
        padding: 0.25rem 0.75rem;
        border-radius: var(--radius-sm);
        font-weight: 600;
        font-size: 0.75rem;
    }

    .count-badge {
        background: var(--primary-color);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: var(--radius-md);
        font-weight: 600;
        font-size: 0.875rem;
    }

    .resources-list {
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .resource-item {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        padding: 1rem;
        background: var(--bg-secondary);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-md);
        gap: 1rem;
    }

    .resource-info {
        flex: 1;
    }

    .resource-header {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 0.5rem;
    }

    .resource-header h4 {
        font-size: 1rem;
        font-weight: 600;
        color: var(--text-primary);
        margin: 0;
    }

    .shared-by-badge {
        padding: 0.25rem 0.5rem;
        border-radius: 12px;
        font-size: 0.7rem;
        font-weight: 600;
    }

    .shared-by-badge.student {
        background: #28a745;
        color: white;
    }

    .shared-by-badge.admin {
        background: #007bff;
        color: white;
    }

    .resource-description {
        color: var(--text-secondary);
        font-size: 0.875rem;
        margin-bottom: 0.5rem;
        line-height: 1.4;
    }

    .resource-meta {
        display: flex;
        gap: 1rem;
        font-size: 0.75rem;
        color: var(--text-secondary);
    }

    .file-type {
        background: var(--bg-tertiary);
        padding: 0.125rem 0.5rem;
        border-radius: 4px;
        font-weight: 600;
    }

    .resource-actions {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .service-actions {
        padding: 1.5rem;
        background: var(--bg-secondary);
        border-top: 1px solid var(--border-light);
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
    }

    @media (max-width: 768px) {
        .service-header {
            flex-direction: column;
            gap: 1rem;
        }

        .resource-item {
            flex-direction: column;
        }

        .resource-actions {
            flex-direction: row;
            justify-content: flex-start;
        }

        .service-actions {
            flex-direction: column;
        }
    }
    </style>

    <script>
    function shareAdminResource(serviceRequestId) {
        // Redirect to service requests page with share modal
        window.location.href = `service-requests.php#share-${serviceRequestId}`;
    }
    </script>
</body>
</html>