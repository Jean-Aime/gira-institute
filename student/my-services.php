<?php
// Redirect to professional version
header('Location: my-services-pro.php');
exit();

// OLD CODE BELOW - KEPT FOR REFERENCE
/*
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

// Get user's service requests with service details
$service_requests = [];
try {
    $query = "SELECT sr.*, s.name as service_name, s.base_price, s.description as service_description,
                     sc.name as category_name
              FROM service_requests sr
              LEFT JOIN services s ON sr.service_id = s.id
              LEFT JOIN service_categories sc ON s.category_id = sc.id
              WHERE sr.user_id = ?
              ORDER BY sr.created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $service_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $service_requests = [];
}

// Get service statistics
$service_stats = ['total' => 0, 'pending' => 0, 'assigned' => 0, 'in_progress' => 0, 'completed' => 0, 'cancelled' => 0];
if (!empty($service_requests)) {
    $service_stats['total'] = count($service_requests);
    foreach ($service_requests as $request) {
        if (isset($service_stats[$request['status']])) {
            $service_stats[$request['status']]++;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Services - GIRA E-Learning</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/student-dashboard.css">
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" onclick="toggleSidebar()">
        ☰
    </button>
    
    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3>Student Portal</h3>
                <p><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="my-courses.php">My Courses</a></li>
                <li><a href="my-services.php" class="active">My Services</a></li>
                <li><a href="certificates.php">Certificates</a></li>
                <li><a href="orders.php">Orders</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="../courses.php">Browse Courses</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1>My Services</h1>
                <a href="../services.php" class="btn btn-primary">Browse Services</a>
            </div>
            
            <!-- Service Statistics -->
            <div class="dashboard-stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-icon">🛠️</div>
                    <div class="stat-content">
                        <h3>Total Requests</h3>
                        <div class="stat-number"><?php echo $service_stats['total']; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-warning">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-content">
                        <h3>Pending</h3>
                        <div class="stat-number"><?php echo $service_stats['pending'] ?? 0; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-info">
                    <div class="stat-icon">🔄</div>
                    <div class="stat-content">
                        <h3>In Progress</h3>
                        <div class="stat-number"><?php echo $service_stats['in_progress'] ?? 0; ?></div>
                    </div>
                </div>
                
                <div class="stat-card stat-success">
                    <div class="stat-icon">✅</div>
                    <div class="stat-content">
                        <h3>Completed</h3>
                        <div class="stat-number"><?php echo $service_stats['completed'] ?? 0; ?></div>
                    </div>
                </div>
            </div>

            <div class="dashboard-section">
                <?php if (empty($service_requests)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🛠️</div>
                    <h3>No service requests yet</h3>
                    <p>Request professional services to get expert help with your projects</p>
                    <a href="../services.php" class="btn btn-primary">Browse Services</a>
                </div>
                <?php else: ?>
            
                <!-- Filter Tabs -->
                <div class="filter-tabs-container">
                    <div class="filter-tabs">
                        <button class="filter-tab active" onclick="filterServices('all')">All Requests</button>
                        <button class="filter-tab" onclick="filterServices('pending')">Pending</button>
                        <button class="filter-tab" onclick="filterServices('in_progress')">In Progress</button>
                        <button class="filter-tab" onclick="filterServices('completed')">Completed</button>
                    </div>
                </div>

                <div class="services-list">
                    <?php foreach ($service_requests as $request): ?>
                    <div class="service-request-card" data-status="<?php echo $request['status']; ?>">
                        <div class="service-card-header">
                            <div class="service-info">
                                <h3><?php echo htmlspecialchars($request['service_name'] ?? $request['title']); ?></h3>
                                <p class="service-category"><?php echo htmlspecialchars($request['category_name'] ?? 'General Service'); ?></p>
                            </div>
                            <span class="status-badge status-<?php echo $request['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                            </span>
                        </div>
                        
                        <div class="service-card-content">
                            <p><?php echo htmlspecialchars(substr($request['description'], 0, 200)) . '...'; ?></p>
                            
                            <div class="service-meta">
                                <div class="meta-item">
                                    <strong>Price:</strong> RWF <?php echo number_format($request['base_price'] ?? 0); ?>
                                </div>
                                <div class="meta-item">
                                    <strong>Requested:</strong> <?php echo date('M j, Y', strtotime($request['created_at'])); ?>
                                </div>
                                <?php if ($request['deadline']): ?>
                                <div class="meta-item">
                                    <strong>Deadline:</strong> <?php echo date('M j, Y', strtotime($request['deadline'])); ?>
                                </div>
                                <?php endif; ?>
                                <div class="meta-item">
                                    <strong>Urgency:</strong> <?php echo ucfirst($request['urgency']); ?>
                                </div>
                            </div>
                            
                            <?php if ($request['requirements']): ?>
                            <div class="requirements-section">
                                <strong>Requirements:</strong>
                                <p><?php echo htmlspecialchars($request['requirements']); ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (isset($request['admin_notes']) && !empty($request['admin_notes'])): ?>
                            <div class="admin-notes-section">
                                <strong>Admin Notes:</strong>
                                <p><?php echo htmlspecialchars($request['admin_notes']); ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Progress Tracking -->
                            <div class="progress-tracking">
                                <h5>Request Progress</h5>
                                <div class="progress-steps">
                                    <div class="step <?php echo in_array($request['status'], ['pending', 'assigned', 'in_progress', 'completed']) ? 'completed' : ''; ?>">
                                        <div class="step-icon">📝</div>
                                        <div class="step-label">Submitted</div>
                                    </div>
                                    <div class="step <?php echo in_array($request['status'], ['assigned', 'in_progress', 'completed']) ? 'completed' : ($request['status'] === 'pending' ? 'current' : ''); ?>">
                                        <div class="step-icon">👀</div>
                                        <div class="step-label">Under Review</div>
                                    </div>
                                    <div class="step <?php echo in_array($request['status'], ['in_progress', 'completed']) ? 'completed' : ($request['status'] === 'assigned' ? 'current' : ''); ?>">
                                        <div class="step-icon">🔄</div>
                                        <div class="step-label">In Progress</div>
                                    </div>
                                    <div class="step <?php echo $request['status'] === 'completed' ? 'completed' : ($request['status'] === 'in_progress' ? 'current' : ''); ?>">
                                        <div class="step-icon">✅</div>
                                        <div class="step-label">Completed</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="service-card-actions">
                            <?php if ($request['status'] === 'pending'): ?>
                            <button class="btn btn-outline btn-sm" onclick="cancelRequest(<?php echo $request['id']; ?>)">Cancel Request</button>
                            <?php endif; ?>
                            
                            <?php if ($request['status'] === 'completed'): ?>
                            <span class="completion-badge">✓ Service Completed</span>
                            <?php elseif ($request['status'] === 'in_progress'): ?>
                            <span class="progress-badge">🔄 Work in Progress</span>
                            <?php elseif ($request['status'] === 'assigned'): ?>
                            <span class="assigned-badge">👀 Being Reviewed</span>
                            <?php endif; ?>
                            
                            <button class="btn btn-primary btn-sm" onclick="contactSupport(<?php echo $request['id']; ?>)">Contact Support</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('active');
    }
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(e) {
        const sidebar = document.getElementById('sidebar');
        const toggle = document.querySelector('.mobile-menu-toggle');
        
        if (window.innerWidth <= 768 && 
            !sidebar.contains(e.target) && 
            !toggle.contains(e.target) && 
            sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
        }
    });
    </script>

    <script>
    function filterServices(status) {
        const cards = document.querySelectorAll('.service-request-card');
        const tabs = document.querySelectorAll('.filter-tab');
        
        tabs.forEach(tab => tab.classList.remove('active'));
        event.target.classList.add('active');
        
        cards.forEach(card => {
            if (status === 'all' || card.dataset.status === status) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    function cancelRequest(id) {
        if (confirm('Are you sure you want to cancel this service request?')) {
            // Add AJAX call to cancel request
            window.location.reload();
        }
    }

    function viewDetails(id) {
        // Add modal or redirect to detailed view
        alert('View details functionality - to be implemented');
    }
    
    function contactSupport(requestId) {
        const message = `Need help with your service request #${requestId}?\n\n` +
                       `Contact our support team:\n` +
                       `Email: support@gira.com\n` +
                       `Phone: +250 XXX XXX XXX\n\n` +
                       `We're here to help!`;
        alert(message);
    }
    </script>
</body>
</html>