<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/auth.php';
require_once '../config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Get user's service requests with enhanced details (show all, not just paid)
$service_requests = [];

try {
    // First ensure payment_status column exists
    $conn->exec("ALTER TABLE service_requests 
                 ADD COLUMN IF NOT EXISTS payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
                 ADD COLUMN IF NOT EXISTS payment_date TIMESTAMP NULL,
                 ADD COLUMN IF NOT EXISTS base_price DECIMAL(10,2) DEFAULT 0");
    
    $query = "SELECT sr.*, s.name as service_name, 
                     COALESCE(s.base_price, sr.base_price, 0) as base_price, 
                     s.description as service_description,
                     sc.name as category_name,
                     u.full_name as assigned_to_name,
                     COALESCE(sr.payment_status, 'pending') as payment_status,
                     sr.payment_date
              FROM service_requests sr
              LEFT JOIN services s ON sr.service_id = s.id
              LEFT JOIN service_categories sc ON s.category_id = sc.id
              LEFT JOIN users u ON sr.assigned_to = u.id
              WHERE sr.user_id = ?
              ORDER BY sr.created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $service_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    // Fallback query without payment columns
    try {
        $query = "SELECT sr.*, s.name as service_name, s.base_price, s.description as service_description,
                         sc.name as category_name,
                         u.full_name as assigned_to_name
                  FROM service_requests sr
                  LEFT JOIN services s ON sr.service_id = s.id
                  LEFT JOIN service_categories sc ON s.category_id = sc.id
                  LEFT JOIN users u ON sr.assigned_to = u.id
                  WHERE sr.user_id = ?
                  ORDER BY sr.created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->execute([$_SESSION['user_id']]);
        $service_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Add default payment status for backward compatibility
        foreach ($service_requests as &$request) {
            $request['payment_status'] = 'pending';
        }
    } catch (PDOException $e) {
        $service_requests = [];
    }
}

// Calculate service statistics
$stats = [
    'total_requests' => count($service_requests),
    'pending' => 0,
    'assigned' => 0,
    'in_progress' => 0,
    'completed' => 0,
    'cancelled' => 0,
    'total_value' => 0,
    'paid_requests' => 0,
    'unpaid_requests' => 0
];

foreach ($service_requests as $request) {
    if (isset($stats[$request['status']])) {
        $stats[$request['status']]++;
    }
    $stats['total_value'] += $request['base_price'] ?? 0;
    
    // Count payment status
    if (($request['payment_status'] ?? 'pending') === 'paid') {
        $stats['paid_requests']++;
    } else {
        $stats['unpaid_requests']++;
    }
}

// Get service categories for recommendations
$categories = [];
try {
    $query = "SELECT DISTINCT sc.* FROM service_categories sc 
              JOIN services s ON sc.id = s.category_id 
              WHERE s.is_active = 1 LIMIT 6";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Services - GIRA E-Learning</title>
    <link rel="stylesheet" href="../assets/css/student-portal-pro.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<?php include __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" onclick="toggleSidebar()">☰</button>
    
    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3>Student Portal</h3>
                <p><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard-pro.php">📊 Dashboard</a></li>
                <li><a href="my-courses-pro.php">📚 My Courses</a></li>
                <li><a href="my-services-pro.php" class="active">🛠️ My Services</a></li>
                <li><a href="certificates-pro.php">🏆 Certificates</a></li>
                <li><a href="orders-pro.php">📋 Orders</a></li>
                <li><a href="shared-resources.php">📁 Shared Resources</a></li>
                <li><a href="chat.php">💬 Chat with Admin</a></li>
                <li><a href="profile-pro.php">👤 Profile</a></li>
                <li><a href="../courses.php">🔍 Browse Courses</a></li>
                <li><a href="../logout.php">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1>Professional Services</h1>
                <div class="header-actions">
                    <a href="../services.php" class="btn">Request New Service</a>
                </div>
            </div>

            <!-- Service Statistics -->
            <div class="dashboard-stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-card-content">
                        <div class="stat-icon">🛠️</div>
                        <div class="stat-content">
                            <h3>Total Requests</h3>
                            <div class="stat-number"><?php echo $stats['total_requests']; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-warning">
                    <div class="stat-card-content">
                        <div class="stat-icon">⏳</div>
                        <div class="stat-content">
                            <h3>In Progress</h3>
                            <div class="stat-number"><?php echo ($stats['pending'] + $stats['assigned'] + $stats['in_progress']); ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-success">
                    <div class="stat-card-content">
                        <div class="stat-icon">✅</div>
                        <div class="stat-content">
                            <h3>Completed</h3>
                            <div class="stat-number"><?php echo $stats['completed']; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-info">
                    <div class="stat-card-content">
                        <div class="stat-icon">💰</div>
                        <div class="stat-content">
                            <h3>Total Value</h3>
                            <div class="stat-number">RWF <?php echo number_format($stats['total_value']); ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-warning">
                    <div class="stat-card-content">
                        <div class="stat-icon">💳</div>
                        <div class="stat-content">
                            <h3>Payment Status</h3>
                            <div class="stat-number"><?php echo $stats['paid_requests']; ?>/<?php echo $stats['total_requests']; ?></div>
                            <div class="stat-detail"><?php echo $stats['unpaid_requests']; ?> pending payment</div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (empty($service_requests)): ?>
            <!-- Empty State -->
            <div class="empty-state">
                <div class="empty-icon">🛠️</div>
                <h3>No Service Requests Yet</h3>
                <p>Request professional services and track their progress here. Payment is required to activate services.</p>
                <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 2rem;">
                    <a href="../services.php" class="btn">Browse Services</a>
                    <a href="orders-pro.php" class="btn btn-outline">View Orders</a>
                </div>
            </div>
            <?php else: ?>
            
            <!-- Service Categories Overview -->
            <?php if (!empty($categories)): ?>
            <div class="categories-section">
                <div class="card">
                    <div class="card-header">
                        <h3>🎯 Available Service Categories</h3>
                        <p>Explore different types of professional services we offer</p>
                    </div>
                    
                    <div class="categories-grid">
                        <?php foreach ($categories as $category): ?>
                        <div class="category-card">
                            <div class="category-icon">🛠️</div>
                            <div class="category-content">
                                <h4><?php echo htmlspecialchars($category['name']); ?></h4>
                                <p><?php echo htmlspecialchars($category['description'] ?? 'Professional services in this category'); ?></p>
                            </div>
                            <a href="../services.php?category=<?php echo $category['id']; ?>" class="category-link">
                                Explore →
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Filter Controls -->
            <div class="services-controls">
                <div class="filter-tabs-container">
                    <div class="filter-tabs">
                        <button class="filter-tab active" onclick="filterServices('all')">All Requests</button>
                        <button class="filter-tab" onclick="filterServices('pending')">Pending</button>
                        <button class="filter-tab" onclick="filterServices('assigned')">Assigned</button>
                        <button class="filter-tab" onclick="filterServices('in_progress')">In Progress</button>
                        <button class="filter-tab" onclick="filterServices('completed')">Completed</button>
                    </div>
                </div>
                
                <div class="search-container">
                    <input type="text" id="serviceSearch" placeholder="Search services..." 
                           onkeyup="searchServices()" class="search-input">
                </div>
            </div>

            <!-- Service Requests List -->
            <div class="services-section">
                <div class="services-list" id="servicesList">
                    <?php foreach ($service_requests as $request): ?>
                    <div class="service-request-card fade-in" 
                         data-status="<?php echo $request['status']; ?>"
                         data-name="<?php echo strtolower($request['service_name'] ?? $request['title']); ?>">
                        
                        <div class="service-card-header">
                            <div class="service-info">
                                <div class="service-title-section">
                                    <h3><?php echo htmlspecialchars($request['service_name'] ?? $request['title']); ?></h3>
                                    <div class="service-meta">
                                        <span class="service-category">
                                            <span class="category-icon">📂</span>
                                            <?php echo htmlspecialchars($request['category_name'] ?? 'General Service'); ?>
                                        </span>
                                        <span class="service-urgency urgency-<?php echo $request['urgency']; ?>">
                                            <span class="urgency-icon">
                                                <?php 
                                                switch($request['urgency']) {
                                                    case 'high': echo '🔴'; break;
                                                    case 'medium': echo '🟡'; break;
                                                    default: echo '🟢'; break;
                                                }
                                                ?>
                                            </span>
                                            <?php echo ucfirst($request['urgency']); ?> Priority
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="service-status-section">
                                <div class="status-badges">
                                    <span class="status-badge status-<?php echo $request['status']; ?>">
                                        <?php 
                                        $status_icons = [
                                            'pending' => '⏳',
                                            'assigned' => '👀',
                                            'in_progress' => '🔄',
                                            'completed' => '✅',
                                            'cancelled' => '❌'
                                        ];
                                        echo $status_icons[$request['status']] ?? '📋';
                                        ?>
                                        <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                                    </span>
                                    
                                    <?php 
                                    $payment_status = $request['payment_status'] ?? 'pending';
                                    // Get fresh payment status from database
                                    try {
                                        $status_query = "SELECT payment_status FROM service_requests WHERE id = ?";
                                        $status_stmt = $conn->prepare($status_query);
                                        $status_stmt->execute([$request['id']]);
                                        $current_status = $status_stmt->fetchColumn();
                                        if ($current_status) {
                                            $payment_status = $current_status;
                                        }
                                    } catch (PDOException $e) {
                                        // Use original status if query fails
                                    }
                                    ?>
                                    <span class="payment-badge payment-<?php echo $payment_status; ?>">
                                        <?php echo $payment_status === 'paid' ? '💰 Paid' : '⏳ Payment Required'; ?>
                                    </span>
                                </div>
                                
                                <div class="service-price">
                                    <span class="price-label">Estimated Cost</span>
                                    <span class="price-value">RWF <?php echo number_format($request['base_price'] ?? 0); ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="service-card-content">
                            <div class="service-description">
                                <p><?php echo htmlspecialchars(substr($request['description'], 0, 200)) . '...'; ?></p>
                            </div>
                            
                            <div class="service-details-grid">
                                <div class="detail-group">
                                    <div class="detail-item">
                                        <span class="detail-label">Request ID</span>
                                        <span class="detail-value">#<?php echo str_pad($request['id'], 6, '0', STR_PAD_LEFT); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Requested</span>
                                        <span class="detail-value"><?php echo date('M j, Y', strtotime($request['created_at'])); ?></span>
                                    </div>
                                </div>
                                
                                <div class="detail-group">
                                    <?php if ($request['deadline']): ?>
                                    <div class="detail-item">
                                        <span class="detail-label">Deadline</span>
                                        <span class="detail-value"><?php echo date('M j, Y', strtotime($request['deadline'])); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($request['assigned_to_name']): ?>
                                    <div class="detail-item">
                                        <span class="detail-label">Assigned To</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($request['assigned_to_name']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if ($request['requirements']): ?>
                            <div class="requirements-section">
                                <h5>📋 Requirements</h5>
                                <p><?php echo htmlspecialchars($request['requirements']); ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (isset($request['admin_notes']) && !empty($request['admin_notes'])): ?>
                            <div class="admin-notes-section">
                                <h5>💬 Updates from Team</h5>
                                <p><?php echo htmlspecialchars($request['admin_notes']); ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Progress Tracking -->
                            <div class="progress-tracking">
                                <h5>📈 Service Progress</h5>
                                <div class="progress-steps">
                                    <div class="step <?php echo in_array($request['status'], ['pending', 'assigned', 'in_progress', 'completed']) ? 'completed' : ''; ?>">
                                        <div class="step-icon">📝</div>
                                        <div class="step-content">
                                            <div class="step-label">Request Submitted</div>
                                            <div class="step-date"><?php echo date('M j', strtotime($request['created_at'])); ?></div>
                                        </div>
                                    </div>
                                    
                                    <div class="step <?php echo in_array($request['status'], ['assigned', 'in_progress', 'completed']) ? 'completed' : ($request['status'] === 'pending' ? 'current' : ''); ?>">
                                        <div class="step-icon">👀</div>
                                        <div class="step-content">
                                            <div class="step-label">Under Review</div>
                                            <div class="step-date"><?php echo $request['status'] !== 'pending' ? 'Reviewed' : 'Pending'; ?></div>
                                        </div>
                                    </div>
                                    
                                    <div class="step <?php echo in_array($request['status'], ['in_progress', 'completed']) ? 'completed' : ($request['status'] === 'assigned' ? 'current' : ''); ?>">
                                        <div class="step-icon">🔄</div>
                                        <div class="step-content">
                                            <div class="step-label">Work in Progress</div>
                                            <div class="step-date"><?php echo $request['status'] === 'in_progress' ? 'Active' : ($request['status'] === 'completed' ? 'Completed' : 'Waiting'); ?></div>
                                        </div>
                                    </div>
                                    
                                    <div class="step <?php echo $request['status'] === 'completed' ? 'completed' : ($request['status'] === 'in_progress' ? 'current' : ''); ?>">
                                        <div class="step-icon">✅</div>
                                        <div class="step-content">
                                            <div class="step-label">Delivered</div>
                                            <div class="step-date"><?php echo $request['status'] === 'completed' ? 'Done' : 'Pending'; ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="service-card-actions">
                            <div class="action-buttons">
                                <?php if ($payment_status === 'pending'): ?>
                                <a href="../service-payment.php?id=<?php echo $request['id']; ?>" class="btn btn-primary action-btn">
                                    <span>💳</span> Complete Payment
                                </a>
                                <?php elseif (in_array($request['status'], ['assigned', 'in_progress', 'completed'])): ?>
                                <button class="btn btn-success action-btn" onclick="shareResource(<?php echo $request['id']; ?>)">
                                    <span>📁</span> Share Resource
                                </button>
                                <a href="service-resources.php" class="btn btn-outline action-btn">
                                    <span>📁</span> View Resources
                                </a>
                                <?php else: ?>
                                <div class="status-info action-btn" style="background: #f8f9fa; color: #6c757d; cursor: default;">
                                    <span>⏳</span> Awaiting Assignment
                                </div>
                                <?php endif; ?>
                                
                                <button class="btn action-btn" onclick="contactSupport(<?php echo $request['id']; ?>)">
                                    <span>💬</span> Contact Support
                                </button>
                                
                                <button class="btn btn-outline action-btn" onclick="viewDetails(<?php echo $request['id']; ?>)">
                                    <span>👁️</span> View Details
                                </button>
                            </div>
                            
                            <div class="status-indicator">
                                <?php if ($payment_status === 'pending'): ?>
                                <div class="payment-required-badge">
                                    <span>💳</span> Payment Required - Complete payment to activate this service request
                                </div>
                                <?php elseif ($request['status'] === 'completed'): ?>
                                <div class="completion-badge">
                                    <span>🎉</span> Service Completed Successfully - You can share resources with the team
                                </div>
                                <?php elseif ($request['status'] === 'in_progress'): ?>
                                <div class="progress-badge">
                                    <span>🔄</span> Work in Progress - You can share resources with your assigned expert
                                </div>
                                <?php elseif ($request['status'] === 'assigned'): ?>
                                <div class="assigned-badge">
                                    <span>👀</span> Expert Assigned - You can now share resources with <?php echo htmlspecialchars($request['assigned_to_name'] ?? 'your team member'); ?>
                                </div>
                                <?php else: ?>
                                <div class="pending-badge">
                                    <span>⏳</span> Payment Confirmed - We're reviewing your request and will assign an expert
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Call to Action -->
            <div class="cta-section">
                <div class="card cta-card">
                    <div class="cta-content">
                        <h3>🚀 Need More Expert Help?</h3>
                        <p>Our professional consultants are ready to help you with any project or challenge. From technical consulting to business strategy, we've got you covered.</p>
                        <div class="cta-actions">
                            <a href="../services.php" class="btn">Request New Service</a>
                            <a href="../courses.php" class="btn btn-outline">Explore Learning Options</a>
                        </div>
                    </div>
                    <div class="cta-visual">
                        <div class="service-icons">
                            <div class="service-icon">💼</div>
                            <div class="service-icon">🎯</div>
                            <div class="service-icon">⚡</div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Share Resource Modal -->
    <div id="shareResourceModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div class="modal-content" style="background: white; margin: 5% auto; padding: 0; border-radius: 12px; max-width: 500px; box-shadow: 0 20px 25px rgba(0,0,0,0.1);">
            <div class="modal-header" style="padding: 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <h3>Share Resource with Admin</h3>
                <button onclick="closeResourceModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div class="modal-body" style="padding: 1.5rem;">
                <form id="resourceForm" enctype="multipart/form-data">
                    <input type="hidden" id="serviceRequestId" name="service_request_id">
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Resource Title</label>
                        <input type="text" id="resourceTitle" name="title" class="form-control" style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px;" placeholder="e.g., Project Documentation" required>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Description</label>
                        <textarea id="resourceDescription" name="description" class="form-control" style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px;" rows="3" placeholder="Describe the resource you're sharing..."></textarea>
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Resource File</label>
                        <input type="file" id="resourceFile" name="resource_file" class="form-control" style="width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 6px;" required>
                        <small style="color: #6c757d; font-size: 0.875rem;">Upload documents, images, or other files related to this service</small>
                    </div>
                    
                    <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px; margin-top: 1rem;">
                        <small style="color: #6c757d;">
                            <i class="fas fa-info-circle"></i> 
                            Share resources related to your completed service with the admin team.
                        </small>
                    </div>
                </form>
            </div>
            <div class="modal-footer" style="padding: 1.5rem; border-top: 1px solid #e2e8f0; text-align: right;">
                <button class="btn btn-outline" onclick="closeResourceModal()" style="margin-right: 0.5rem;">Cancel</button>
                <button class="btn btn-primary" onclick="submitResource()">Share Resource</button>
            </div>
        </div>
    </div>

    <script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('active');
    }

    function filterServices(status) {
        const cards = document.querySelectorAll('.service-request-card');
        const tabs = document.querySelectorAll('.filter-tab');
        
        tabs.forEach(tab => tab.classList.remove('active'));
        event.target.classList.add('active');
        
        cards.forEach(card => {
            if (status === 'all' || card.dataset.status === status) {
                card.style.display = 'block';
                card.classList.add('fade-in');
            } else {
                card.style.display = 'none';
            }
        });
    }

    function searchServices() {
        const searchTerm = document.getElementById('serviceSearch').value.toLowerCase();
        const cards = document.querySelectorAll('.service-request-card');
        
        cards.forEach(card => {
            const name = card.dataset.name;
            if (name.includes(searchTerm)) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    function editRequest(id) {
        showNotification('Edit functionality - redirecting to service request form');
        // Could redirect to edit form
    }

    function cancelRequest(id) {
        if (confirm('Are you sure you want to cancel this service request?')) {
            showNotification('Cancellation request submitted');
            // Add AJAX call to cancel request
        }
    }

    function viewDetails(id) {
        showNotification(`Viewing detailed information for request #${id}`);
        // Could open modal with detailed view
    }

    function contactSupport(requestId) {
        const message = `Need help with your service request #${requestId}?\n\n` +
                       `Contact our support team:\n` +
                       `Email: support@gira.com\n` +
                       `Phone: +250 XXX XXX XXX\n\n` +
                       `We're here to help!`;
        
        if (confirm(message + '\n\nWould you like to copy our contact information?')) {
            navigator.clipboard.writeText('support@gira.com').then(() => {
                showNotification('Support email copied to clipboard!');
            });
        }
    }

    function shareResource(serviceRequestId) {
        document.getElementById('serviceRequestId').value = serviceRequestId;
        document.getElementById('resourceForm').reset();
        document.getElementById('serviceRequestId').value = serviceRequestId; // Reset clears this, so set again
        document.getElementById('shareResourceModal').style.display = 'block';
    }

    function closeResourceModal() {
        document.getElementById('shareResourceModal').style.display = 'none';
    }

    function submitResource() {
        const form = document.getElementById('resourceForm');
        const formData = new FormData(form);
        
        formData.append('action', 'share_resource');
        formData.append('csrf_token', '<?php echo $_SESSION['csrf_token'] ?? ''; ?>');
        
        fetch('share-resource.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message);
                closeResourceModal();
            } else {
                showNotification('Error: ' + data.error, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred while sharing the resource', 'error');
        });
    }

    function showNotification(message) {
        const notification = document.createElement('div');
        notification.className = 'notification';
        notification.textContent = message;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--success-color);
            color: white;
            padding: 1rem 1.5rem;
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-lg);
            z-index: 1000;
            animation: slideIn 0.3s ease;
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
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

    <style>
    /* Additional styles for services page */
    .categories-section {
        margin-bottom: 3rem;
    }

    .categories-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
    }

    .category-card {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem;
        background: var(--bg-secondary);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-md);
        transition: var(--transition);
        text-decoration: none;
        color: inherit;
    }

    .category-card:hover {
        background: var(--bg-primary);
        box-shadow: var(--shadow-md);
        transform: translateY(-2px);
    }

    .category-icon {
        font-size: 1.5rem;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--bg-primary);
        border-radius: var(--radius-sm);
        box-shadow: var(--shadow-sm);
    }

    .category-content {
        flex: 1;
    }

    .category-content h4 {
        font-size: 1rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.25rem;
    }

    .category-content p {
        font-size: 0.875rem;
        color: var(--text-secondary);
        margin: 0;
    }

    .category-link {
        color: var(--primary-color);
        font-weight: 600;
        font-size: 0.875rem;
        text-decoration: none;
    }

    .services-controls {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        gap: 2rem;
    }

    .search-container {
        flex: 0 0 300px;
    }

    .search-input {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 2px solid var(--border-color);
        border-radius: var(--radius-md);
        font-size: 0.875rem;
        transition: var(--transition);
    }

    .search-input:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.1);
    }

    .services-list {
        display: flex;
        flex-direction: column;
        gap: 2rem;
    }

    .service-request-card {
        background: var(--bg-primary);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-md);
        border: 1px solid var(--border-color);
        overflow: hidden;
        transition: var(--transition);
    }

    .service-request-card:hover {
        box-shadow: var(--shadow-lg);
        transform: translateY(-2px);
    }

    .service-card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        padding: 1.5rem;
        background: var(--bg-secondary);
        border-bottom: 1px solid var(--border-light);
    }

    .service-title-section h3 {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 0.75rem;
    }

    .service-meta {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .service-category, .service-urgency {
        display: flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.25rem 0.75rem;
        border-radius: var(--radius-sm);
        font-size: 0.75rem;
        font-weight: 600;
    }

    .service-category {
        background: var(--bg-tertiary);
        color: var(--text-secondary);
    }

    .service-urgency {
        background: var(--bg-primary);
        border: 1px solid var(--border-color);
    }

    .urgency-high {
        border-color: var(--error-color);
        color: var(--error-color);
    }

    .urgency-medium {
        border-color: var(--warning-color);
        color: var(--warning-color);
    }

    .urgency-low {
        border-color: var(--success-color);
        color: var(--success-color);
    }

    .service-status-section {
        text-align: right;
    }

    .status-badges {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        align-items: flex-end;
    }

    .payment-badge {
        padding: 0.25rem 0.75rem;
        border-radius: var(--radius-sm);
        font-size: 0.75rem;
        font-weight: 600;
    }

    .payment-paid {
        background: rgba(16, 185, 129, 0.1);
        color: var(--success-color);
        border: 1px solid rgba(16, 185, 129, 0.2);
    }

    .payment-pending {
        background: rgba(245, 158, 11, 0.1);
        color: var(--warning-color);
        border: 1px solid rgba(245, 158, 11, 0.2);
    }

    .payment-required-badge {
        background: rgba(239, 68, 68, 0.1);
        color: var(--error-color);
        border: 1px solid rgba(239, 68, 68, 0.2);
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1rem;
        border-radius: var(--radius-md);
        font-size: 0.875rem;
        font-weight: 600;
    }

    .service-price {
        margin-top: 0.5rem;
    }

    .price-label {
        display: block;
        font-size: 0.75rem;
        color: var(--text-secondary);
        margin-bottom: 0.25rem;
    }

    .price-value {
        font-size: 1.125rem;
        font-weight: 700;
        color: var(--text-primary);
    }

    .service-card-content {
        padding: 1.5rem;
    }

    .service-description {
        margin-bottom: 1.5rem;
    }

    .service-description p {
        color: var(--text-secondary);
        line-height: 1.6;
    }

    .service-details-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
        margin-bottom: 1.5rem;
    }

    .detail-group {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .detail-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .detail-label {
        font-size: 0.875rem;
        color: var(--text-secondary);
        font-weight: 500;
    }

    .detail-value {
        font-size: 0.875rem;
        color: var(--text-primary);
        font-weight: 600;
    }

    .requirements-section, .admin-notes-section {
        margin-bottom: 1.5rem;
        padding: 1rem;
        background: var(--bg-secondary);
        border-radius: var(--radius-md);
        border-left: 4px solid var(--primary-color);
    }

    .requirements-section h5, .admin-notes-section h5 {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.5rem;
    }

    .requirements-section p, .admin-notes-section p {
        color: var(--text-secondary);
        font-size: 0.875rem;
        line-height: 1.6;
        margin: 0;
    }

    .progress-tracking {
        margin-bottom: 1.5rem;
    }

    .progress-tracking h5 {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 1rem;
    }

    .progress-steps {
        display: flex;
        gap: 1rem;
        overflow-x: auto;
        padding-bottom: 0.5rem;
    }

    .step {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        min-width: 120px;
        position: relative;
    }

    .step:not(:last-child)::after {
        content: '';
        position: absolute;
        top: 20px;
        right: -50%;
        width: 100%;
        height: 2px;
        background: var(--border-color);
        z-index: 1;
    }

    .step.completed::after {
        background: var(--success-color);
    }

    .step.current::after {
        background: linear-gradient(90deg, var(--success-color) 0%, var(--border-color) 100%);
    }

    .step-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        margin-bottom: 0.5rem;
        background: var(--bg-primary);
        border: 2px solid var(--border-color);
        z-index: 2;
        position: relative;
    }

    .step.completed .step-icon {
        background: var(--success-color);
        border-color: var(--success-color);
        color: white;
    }

    .step.current .step-icon {
        background: var(--warning-color);
        border-color: var(--warning-color);
        color: white;
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.1); }
    }

    .step-content {
        z-index: 2;
        position: relative;
    }

    .step-label {
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 0.25rem;
    }

    .step-date {
        font-size: 0.7rem;
        color: var(--text-secondary);
    }

    .service-card-actions {
        padding: 1.5rem;
        background: var(--bg-secondary);
        border-top: 1px solid var(--border-light);
    }

    .action-buttons {
        display: flex;
        gap: 0.75rem;
        margin-bottom: 1rem;
        flex-wrap: wrap;
    }

    .action-btn {
        flex: 1;
        min-width: 140px;
        justify-content: center;
        font-size: 0.875rem;
    }

    .status-indicator {
        text-align: center;
    }

    .completion-badge, .progress-badge, .assigned-badge, .pending-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1rem;
        border-radius: var(--radius-md);
        font-size: 0.875rem;
        font-weight: 600;
    }

    .completion-badge {
        background: rgba(16, 185, 129, 0.1);
        color: var(--success-color);
        border: 1px solid rgba(16, 185, 129, 0.2);
    }

    .progress-badge {
        background: rgba(6, 182, 212, 0.1);
        color: var(--info-color);
        border: 1px solid rgba(6, 182, 212, 0.2);
    }

    .assigned-badge {
        background: rgba(245, 158, 11, 0.1);
        color: var(--warning-color);
        border: 1px solid rgba(245, 158, 11, 0.2);
    }

    .pending-badge {
        background: rgba(107, 114, 128, 0.1);
        color: var(--text-secondary);
        border: 1px solid rgba(107, 114, 128, 0.2);
    }

    .cta-section {
        margin-top: 3rem;
    }

    .cta-card {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        color: white;
        padding: 3rem;
        display: flex;
        align-items: center;
        gap: 3rem;
        position: relative;
        overflow: hidden;
    }

    .cta-content {
        flex: 1;
    }

    .cta-content h3 {
        font-size: 1.75rem;
        font-weight: 700;
        margin-bottom: 1rem;
    }

    .cta-content p {
        font-size: 1.125rem;
        opacity: 0.9;
        margin-bottom: 2rem;
        line-height: 1.6;
    }

    .cta-actions {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .cta-actions .btn {
        background: white;
        color: var(--primary-color);
        border: 2px solid white;
    }

    .cta-actions .btn-outline {
        background: transparent;
        color: white;
        border-color: white;
    }

    .cta-actions .btn-outline:hover {
        background: white;
        color: var(--primary-color);
    }

    .cta-visual {
        flex: 0 0 auto;
    }

    .service-icons {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .service-icon {
        font-size: 2.5rem;
        opacity: 0.3;
        animation: float 3s ease-in-out infinite;
    }

    .service-icon:nth-child(2) {
        animation-delay: 1s;
    }

    .service-icon:nth-child(3) {
        animation-delay: 2s;
    }

    @keyframes float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }

    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }

    @media (max-width: 768px) {
        .services-controls {
            flex-direction: column;
            align-items: stretch;
            gap: 1rem;
        }

        .search-container {
            flex: 1;
        }

        .service-card-header {
            flex-direction: column;
            gap: 1rem;
            text-align: left;
        }

        .status-badges {
            align-items: flex-start;
        }

        .service-details-grid {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .progress-steps {
            flex-direction: column;
            align-items: center;
        }

        .step::after {
            display: none;
        }

        .action-buttons {
            flex-direction: column;
        }

        .action-btn {
            min-width: auto;
        }

        .cta-card {
            flex-direction: column;
            text-align: center;
            gap: 2rem;
        }

        .cta-actions {
            justify-content: center;
        }

        .service-icons {
            flex-direction: row;
            justify-content: center;
        }

        .categories-grid {
            grid-template-columns: 1fr;
        }
    }
    </style>
</body>
</html>