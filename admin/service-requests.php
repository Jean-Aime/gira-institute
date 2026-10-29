<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
checkAdminOrManager();
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Update service_requests table to add payment columns
try {
    $conn->exec("ALTER TABLE service_requests 
                 ADD COLUMN IF NOT EXISTS payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
                 ADD COLUMN IF NOT EXISTS payment_date TIMESTAMP NULL,
                 ADD COLUMN IF NOT EXISTS base_price DECIMAL(10,2) DEFAULT 0");
    
    // Update existing records without payment_status to have 'pending' status
    $conn->exec("UPDATE service_requests SET payment_status = 'pending' WHERE payment_status IS NULL");
} catch (PDOException $e) {
    // Columns might already exist
}

// Handle status updates and admin notes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $request_id = $_POST['request_id'];
    $action = $_POST['action'];
    
    if ($action === 'update_status') {
        $status = $_POST['status'];
        $admin_notes = $_POST['admin_notes'] ?? '';
        
        // Check if admin_notes column exists
        try {
            $query = "UPDATE service_requests SET status = ?, updated_at = NOW() WHERE id = ?";
            $stmt = $conn->prepare($query);
            $stmt->execute([$status, $request_id]);
            
            // If completed, update completion date
            if ($status === 'completed') {
                $query = "UPDATE service_requests SET completed_at = NOW() WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$request_id]);
            }
        } catch (PDOException $e) {
            error_log("Service request update error: " . $e->getMessage());
        }
    }
}

// Get service request statistics including payments (if columns exist)
try {
    $conn->query("SELECT payment_status FROM service_requests LIMIT 1");
    $stats_query = "SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_requests,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_requests,
        SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid_requests,
        SUM(CASE WHEN payment_status = 'paid' THEN base_price ELSE 0 END) as total_revenue
        FROM service_requests";
} catch (PDOException $e) {
    $stats_query = "SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_requests,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_requests,
        0 as paid_requests,
        0 as total_revenue
        FROM service_requests";
}
$stmt = $conn->prepare($stats_query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get service requests with filters
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Ensure we have the payment_status column data
try {
    $query = "SELECT sr.*, s.name as service_name, 
                     COALESCE(s.base_price, sr.base_price, 0) as base_price, 
                     sc.name as category_name, 
                     u.full_name as user_name, u.email as user_email, u.phone as user_phone,
                     COALESCE(sr.payment_status, 'pending') as payment_status,
                     sr.payment_date
              FROM service_requests sr
              LEFT JOIN services s ON sr.service_id = s.id
              LEFT JOIN service_categories sc ON s.category_id = sc.id
              LEFT JOIN users u ON sr.user_id = u.id
              WHERE 1=1";
    $params = [];

    if ($status_filter) {
        $query .= " AND sr.status = ?";
        $params[] = $status_filter;
    }

    if ($search) {
        $query .= " AND (sr.title LIKE ? OR sr.description LIKE ? OR u.full_name LIKE ? OR s.name LIKE ?)";
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }

    // Payment filter
    $payment_filter = $_GET['payment'] ?? '';
    if ($payment_filter && in_array($payment_filter, ['paid', 'pending'])) {
        $query .= " AND COALESCE(sr.payment_status, 'pending') = ?";
        $params[] = $payment_filter;
    }
} catch (PDOException $e) {
    // Fallback query without payment_status
    $query = "SELECT sr.*, s.name as service_name, s.base_price, sc.name as category_name, 
                     u.full_name as user_name, u.email as user_email, u.phone as user_phone
              FROM service_requests sr
              LEFT JOIN services s ON sr.service_id = s.id
              LEFT JOIN service_categories sc ON s.category_id = sc.id
              LEFT JOIN users u ON sr.user_id = u.id
              WHERE 1=1";
    $params = [];

    if ($status_filter) {
        $query .= " AND sr.status = ?";
        $params[] = $status_filter;
    }

    if ($search) {
        $query .= " AND (sr.title LIKE ? OR sr.description LIKE ? OR u.full_name LIKE ? OR s.name LIKE ?)";
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }
}

$query .= " ORDER BY sr.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Requests - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<?php include __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <h1>Service Requests Management</h1>
                <div class="header-actions">
                    <a href="services.php" class="btn btn-outline">Manage Services</a>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="dashboard-stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-icon">📋</div>
                    <div class="stat-content">
                        <h3>Total Requests</h3>
                        <div class="stat-number"><?php echo $stats['total_requests']; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-warning">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-content">
                        <h3>Pending</h3>
                        <div class="stat-number"><?php echo $stats['pending_requests']; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-info">
                    <div class="stat-icon">🔄</div>
                    <div class="stat-content">
                        <h3>In Progress</h3>
                        <div class="stat-number"><?php echo $stats['in_progress_requests']; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-success">
                    <div class="stat-icon">✅</div>
                    <div class="stat-content">
                        <h3>Completed</h3>
                        <div class="stat-number"><?php echo $stats['completed_requests']; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-info">
                    <div class="stat-icon">💰</div>
                    <div class="stat-content">
                        <h3>Paid Services</h3>
                        <div class="stat-number"><?php echo $stats['paid_requests']; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-warning">
                    <div class="stat-icon">💵</div>
                    <div class="stat-content">
                        <h3>Revenue</h3>
                        <div class="stat-number">RWF <?php echo number_format($stats['total_revenue'] ?? 0); ?></div>
                    </div>
                </div>
            </div>

            <div class="dashboard-section">
                <!-- Filters -->
                <div class="filter-section">
                    <form method="GET" class="filter-form">
                        <div class="filter-group">
                            <input type="text" name="search" placeholder="Search requests, clients, services..." 
                                   value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                        </div>
                        <div class="filter-group">
                            <select name="status" class="form-control">
                                <option value="">All Status</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="assigned" <?php echo $status_filter === 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                                <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <select name="payment" class="form-control">
                                <option value="">All Payments</option>
                                <option value="paid" <?php echo ($_GET['payment'] ?? '') === 'paid' ? 'selected' : ''; ?>>Paid Only</option>
                                <option value="pending" <?php echo ($_GET['payment'] ?? '') === 'pending' ? 'selected' : ''; ?>>Payment Pending</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="service-requests.php" class="btn btn-outline">Clear</a>
                    </form>
                </div>

                <?php if (empty($requests)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📋</div>
                    <h3>No service requests found</h3>
                    <p>No requests match your current filters</p>
                </div>
                <?php else: ?>
                
                <!-- Service Requests List -->
                <div class="requests-list">
                    <?php foreach ($requests as $request): ?>
                    <div class="request-card">
                        <div class="request-header">
                            <div class="request-info">
                                <h4><?php echo htmlspecialchars($request['title']); ?></h4>
                                <p class="service-name"><?php echo htmlspecialchars($request['service_name'] ?? 'Custom Service'); ?></p>
                            </div>
                            <div class="request-status">
                                <span class="status-badge status-<?php echo $request['status']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                                </span>
                                <span class="urgency-badge urgency-<?php echo $request['urgency']; ?>">
                                    <?php echo ucfirst($request['urgency']); ?>
                                </span>
                                <?php $payment_status = $request['payment_status'] ?? 'pending';
                                // Double-check payment status from database for accuracy
                                try {
                                    $check_query = "SELECT payment_status FROM service_requests WHERE id = ?";
                                    $check_stmt = $conn->prepare($check_query);
                                    $check_stmt->execute([$request['id']]);
                                    $db_payment_status = $check_stmt->fetchColumn();
                                    if ($db_payment_status) {
                                        $payment_status = $db_payment_status;
                                    }
                                } catch (PDOException $e) {
                                    // Use original status if check fails
                                }
                                ?>
                                <span class="status-badge <?php echo $payment_status === 'paid' ? 'status-active' : 'status-pending'; ?>">
                                    <?php echo $payment_status === 'paid' ? '💰 Paid' : '⏳ Payment Pending'; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="request-content">
                            <div class="client-info">
                                <h5>Client Information</h5>
                                <p><strong><?php echo htmlspecialchars($request['user_name']); ?></strong></p>
                                <p><?php echo htmlspecialchars($request['user_email']); ?></p>
                                <?php if ($request['user_phone']): ?>
                                <p><?php echo htmlspecialchars($request['user_phone']); ?></p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="request-details">
                                <h5>Request Details</h5>
                                <p><?php echo htmlspecialchars($request['description']); ?></p>
                                
                                <?php if ($request['requirements']): ?>
                                <div class="requirements">
                                    <strong>Requirements:</strong>
                                    <p><?php echo htmlspecialchars($request['requirements']); ?></p>
                                </div>
                                <?php endif; ?>
                                
                                <div class="request-meta">
                                    <div class="meta-item">
                                        <strong>Budget:</strong> RWF <?php echo number_format($request['base_price'] ?? 0); ?>
                                    </div>
                                    <div class="meta-item">
                                        <strong>Requested:</strong> <?php echo date('M j, Y g:i A', strtotime($request['created_at'])); ?>
                                    </div>
                                    <?php if (isset($request['payment_date']) && $request['payment_date'] && $request['payment_date'] !== '0000-00-00 00:00:00'): ?>
                                    <div class="meta-item">
                                        <strong>Paid:</strong> <?php echo date('M j, Y g:i A', strtotime($request['payment_date'])); ?>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($request['deadline']): ?>
                                    <div class="meta-item">
                                        <strong>Deadline:</strong> <?php echo date('M j, Y', strtotime($request['deadline'])); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <?php // Get shared resources for this service request
                                $resource_query = "SELECT sr.*, u.full_name as shared_by_name FROM service_resources sr 
                                                  LEFT JOIN users u ON sr.shared_by = u.id 
                                                  WHERE sr.service_request_id = ? ORDER BY sr.created_at DESC";
                                $resource_stmt = $conn->prepare($resource_query);
                                $resource_stmt->execute([$request['id']]);
                                $resources = $resource_stmt->fetchAll(PDO::FETCH_ASSOC);
                                ?>
                                
                                <?php if (!empty($resources)): ?>
                                <div class="shared-resources" style="margin-top: 1rem; padding: 1rem; background: #f8f9fa; border-radius: 8px;">
                                    <h6 style="margin-bottom: 0.75rem; color: #495057;">📁 Shared Resources (<?php echo count($resources); ?>)</h6>
                                    <?php foreach ($resources as $resource): ?>
                                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.75rem; background: white; border-radius: 6px; margin-bottom: 0.5rem; border: 1px solid #dee2e6; <?php echo $resource['shared_by_role'] === 'student' ? 'border-left: 4px solid #28a745;' : 'border-left: 4px solid #007bff;'; ?>">
                                        <div style="flex: 1;">
                                            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                                                <strong style="color: #495057;"><?php echo htmlspecialchars($resource['title']); ?></strong>
                                                <span style="background: <?php echo $resource['shared_by_role'] === 'student' ? '#28a745' : '#007bff'; ?>; color: white; padding: 0.125rem 0.5rem; border-radius: 12px; font-size: 0.7rem; font-weight: 600;">
                                                    <?php echo $resource['shared_by_role'] === 'student' ? '👤 Student' : '👨‍💼 Admin'; ?>
                                                </span>
                                            </div>
                                            <?php if ($resource['description']): ?>
                                            <div style="color: #6c757d; font-size: 0.875rem; margin-bottom: 0.25rem;"><?php echo htmlspecialchars($resource['description']); ?></div>
                                            <?php endif; ?>
                                            <div style="display: flex; gap: 1rem; font-size: 0.75rem; color: #6c757d;">
                                                <span>📅 <?php echo date('M j, Y g:i A', strtotime($resource['created_at'])); ?></span>
                                                <span>👤 <?php echo htmlspecialchars($resource['shared_by_name'] ?? 'Unknown'); ?></span>
                                            </div>
                                        </div>
                                        <div style="display: flex; gap: 0.5rem; align-items: center;">
                                            <?php if ($resource['file_type']): ?>
                                            <span style="background: #e9ecef; color: #495057; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">
                                                <?php echo strtoupper($resource['file_type']); ?>
                                            </span>
                                            <?php endif; ?>
                                            <?php if ($resource['file_path']): ?>
                                            <a href="../<?php echo htmlspecialchars($resource['file_path']); ?>" class="btn btn-sm btn-outline" target="_blank" style="padding: 0.25rem 0.75rem; font-size: 0.75rem;">
                                                📥 Download
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="request-actions">
                            <form method="POST" class="status-form">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                
                                <div class="action-group">
                                    <select name="status" class="form-control" style="max-width: 150px;">
                                        <option value="pending" <?php echo $request['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="assigned" <?php echo $request['status'] === 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                                        <option value="in_progress" <?php echo $request['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                        <option value="completed" <?php echo $request['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                        <option value="cancelled" <?php echo $request['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                    
                                    <input type="text" name="admin_notes" placeholder="Add notes..." 
                                           value="" 
                                           class="form-control" style="flex: 1;">
                                    
                                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                                    
                                    <?php if ($request['status'] === 'completed'): ?>
                                    <button class="btn btn-success btn-sm" onclick="shareAdminResource(<?php echo $request['id']; ?>)" style="margin-left: 0.5rem;">
                                        📤 Share Resource
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Admin Share Resource Modal -->
    <div id="adminShareModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div class="modal-content" style="background: white; margin: 5% auto; padding: 0; border-radius: 12px; max-width: 500px; box-shadow: 0 20px 25px rgba(0,0,0,0.1);">
            <div class="modal-header" style="padding: 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <h3>Share Resource with Student</h3>
                <button onclick="closeAdminModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div class="modal-body" style="padding: 1.5rem;">
                <form id="adminResourceForm" enctype="multipart/form-data">
                    <input type="hidden" id="adminServiceRequestId" name="service_request_id">
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Resource Title</label>
                        <input type="text" id="adminResourceTitle" name="title" class="form-control" style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px;" placeholder="e.g., Service Deliverables" required>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Description</label>
                        <textarea id="adminResourceDescription" name="description" class="form-control" style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px;" rows="3" placeholder="Describe the resource you're sharing..."></textarea>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Resource File</label>
                        <input type="file" id="adminResourceFile" name="resource_file" class="form-control" style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px;" required>
                        <small style="color: #6c757d; font-size: 0.875rem;">Upload final deliverables, reports, or other service-related files</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer" style="padding: 1.5rem; border-top: 1px solid #e2e8f0; text-align: right;">
                <button class="btn btn-outline" onclick="closeAdminModal()" style="margin-right: 0.5rem;">Cancel</button>
                <button class="btn btn-primary" onclick="submitAdminResource()">Share Resource</button>
            </div>
        </div>
    </div>

    <script>
    function shareAdminResource(serviceRequestId) {
        document.getElementById('adminServiceRequestId').value = serviceRequestId;
        document.getElementById('adminResourceForm').reset();
        document.getElementById('adminServiceRequestId').value = serviceRequestId;
        document.getElementById('adminShareModal').style.display = 'block';
    }

    function closeAdminModal() {
        document.getElementById('adminShareModal').style.display = 'none';
    }

    function submitAdminResource() {
        const form = document.getElementById('adminResourceForm');
        const formData = new FormData(form);
        
        formData.append('action', 'share_admin_resource');
        formData.append('csrf_token', '<?php echo $_SESSION['csrf_token'] ?? ''; ?>');
        
        fetch('share-admin-resource.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                closeAdminModal();
                location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while sharing the resource');
        });
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('adminShareModal');
        if (event.target === modal) {
            closeAdminModal();
        }
    }
    </script>
</body>
</html>