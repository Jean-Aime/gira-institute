<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$service_id = $_GET['id'] ?? 0;

// Get service details
$query = "SELECT s.*, sc.name as category_name FROM services s 
          LEFT JOIN service_categories sc ON s.category_id = sc.id 
          WHERE s.id = ? AND s.is_active = 1";
$stmt = $conn->prepare($query);
$stmt->execute([$service_id]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    header('Location: services.php');
    exit();
}

$features = json_decode($service['features'], true) ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php 
        // Use subservice name in title if available
        echo htmlspecialchars($service['subservice_name'] ?? $service['name']); 
        ?> - GIRA Services
    </title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="course-detail-main">
        <div class="container">
            <div class="course-detail-grid">
                <div>
                    <div class="card">
                        <div class="course-detail-category">
                            <?php echo htmlspecialchars($service['category_name']); ?>
                        </div>
                        
                        <!-- Display subservice name as main title if available -->
                        <h1 class="course-detail-title">
                            <?php echo htmlspecialchars($service['subservice_name'] ?? $service['name']); ?>
                        </h1>
                        
                        <!-- Show main service name as subtitle -->
                        <?php if ($service['subservice_name']): ?>
                        <p class="course-detail-service-type" style="font-size: 1.2rem; color: #666; margin-bottom: 1rem;">
                            <?php echo htmlspecialchars($service['name']); ?> Service
                        </p>
                        <?php endif; ?>
                        
                        <p class="course-detail-description">
                            <?php echo htmlspecialchars($service['description']); ?>
                        </p>
                        
                        <?php if ($service['detailed_description']): ?>
                        <div class="course-detail-section">
                            <h3>Service Description</h3>
                            <p style="line-height: 1.8;"><?php echo nl2br(htmlspecialchars($service['detailed_description'])); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($features)): ?>
                        <div class="course-detail-section">
                            <h3>Key Features</h3>
                            <ul class="course-detail-objectives">
                                <?php foreach ($features as $feature): ?>
                                <li><?php echo htmlspecialchars($feature); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($service['requirements']): ?>
                        <div class="course-detail-section">
                            <h3>Requirements</h3>
                            <p><?php echo nl2br(htmlspecialchars($service['requirements'])); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($service['pricing_notes']): ?>
                        <div class="course-detail-section">
                            <h3>Pricing Information</h3>
                            <p><?php echo nl2br(htmlspecialchars($service['pricing_notes'])); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div>
                    <div class="card course-sidebar">
                        <div class="course-price-section">
                            <div class="course-price-amount">
                                <?php if ($service['price_range_min'] && $service['price_range_max'] && $service['price_range_min'] != $service['price_range_max']): ?>
                                    RWF <?php echo number_format($service['price_range_min']); ?> - <?php echo number_format($service['price_range_max']); ?>
                                <?php elseif ($service['base_price'] > 0): ?>
                                    RWF <?php echo number_format($service['base_price']); ?>
                                <?php else: ?>
                                    Custom Quote
                                <?php endif; ?>
                            </div>
                            
                            <?php if (isset($_SESSION['user_id'])): ?>
                            <button onclick="openRequestModal()" class="btn course-enroll-button">
                                Request Service
                            </button>
                            <?php else: ?>
                            <a href="login.php" class="btn course-enroll-button">
                                Login to Request
                            </a>
                            <?php endif; ?>
                        </div>
                        
                        <div class="course-details-list">
                            <?php if ($service['duration']): ?>
                            <div class="course-detail-item">
                                <span>Duration:</span>
                                <strong><?php echo htmlspecialchars($service['duration']); ?></strong>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($service['pricing_unit']): ?>
                            <div class="course-detail-item">
                                <span>Pricing Unit:</span>
                                <strong><?php echo ucfirst(htmlspecialchars($service['pricing_unit'])); ?></strong>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($service['delivery_method']): ?>
                            <div class="course-detail-item">
                                <span>Delivery:</span>
                                <strong><?php echo ucfirst(htmlspecialchars($service['delivery_method'])); ?></strong>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <!-- Service Request Modal -->
    <?php if (isset($_SESSION['user_id'])): ?>
    <div id="requestModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; border-radius: 16px; width: 90%; max-width: 600px; max-height: 90vh; overflow-y: auto;">
            <div style="background: var(--gradient-primary); color: white; padding: 1.5rem; border-radius: 16px 16px 0 0; position: relative;">
                <h2 style="margin: 0; font-size: 1.3rem;">Request Service</h2>
                <p style="margin: 0.5rem 0 0 0; font-size: 0.9rem; opacity: 0.9;">
                    <?php echo htmlspecialchars($service['subservice_name'] ?? $service['name']); ?>
                </p>
                <button onclick="closeRequestModal()" style="position: absolute; top: 1rem; right: 1rem; background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            
            <div style="padding: 2rem;">
                <div id="modalMessage"></div>
                
                <form id="requestForm" onsubmit="submitRequest(event)">
                    <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                    
                    <div class="form-group">
                        <label for="modal_title">Request Title *</label>
                        <input type="text" id="modal_title" name="title" class="form-control" required readonly 
                               value="Request for <?php echo htmlspecialchars($service['subservice_name'] ?? $service['name']); ?>" 
                               style="background-color: #f8f9fa;">
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_description">Service Description *</label>
                        <textarea id="modal_description" name="description" class="form-control" rows="4" required readonly style="background-color: #f8f9fa;"><?php echo htmlspecialchars($service['description']); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_requirements">Additional Requirements *</label>
                        <textarea id="modal_requirements" name="requirements" class="form-control" rows="3" required placeholder="Please specify your requirements, modifications, or special instructions..."><?php echo htmlspecialchars($service['requirements'] ?? ''); ?></textarea>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label for="modal_urgency">Urgency Level *</label>
                            <select id="modal_urgency" name="urgency" class="form-control" required>
                                <option value="">Select urgency level</option>
                                <option value="low">Low - No rush</option>
                                <option value="medium">Medium - Standard</option>
                                <option value="high">High - Priority</option>
                                <option value="urgent">Urgent - ASAP</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="modal_budget">Service Price (RWF)</label>
                            <input type="text" id="modal_budget" name="budget_range" class="form-control" readonly value="<?php 
                                if ($service['price_range_min'] && $service['price_range_max'] && $service['price_range_min'] != $service['price_range_max']) {
                                    echo number_format($service['price_range_min']) . ' - ' . number_format($service['price_range_max']);
                                } elseif ($service['base_price'] > 0) {
                                    echo number_format($service['base_price']);
                                } else {
                                    echo 'Custom Quote';
                                }
                            ?>" style="background-color: #f8f9fa; font-weight: 600; color: var(--primary-blue);">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="modal_deadline">Preferred Deadline *</label>
                        <input type="date" id="modal_deadline" name="deadline" class="form-control" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                    </div>
                    
                    <div style="background: var(--bg-secondary); padding: 1rem; border-radius: 8px; margin: 1rem 0;">
                        <h4 style="margin: 0 0 0.5rem 0; color: var(--primary-blue);">Payment Required</h4>
                        <p style="margin: 0; font-size: 0.9rem; color: var(--text-secondary);">This service requires payment. You will be redirected to complete payment after submitting your request.</p>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                        <button type="submit" class="btn" style="flex: 1;">Submit & Pay</button>
                        <button type="button" onclick="closeRequestModal()" class="btn btn-outline">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
    function openRequestModal() {
        document.getElementById('requestModal').style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
    
    function closeRequestModal() {
        document.getElementById('requestModal').style.display = 'none';
        document.body.style.overflow = 'auto';
        document.getElementById('modalMessage').innerHTML = '';
    }
    
    function submitRequest(event) {
        event.preventDefault();
        
        // Validate required fields
        const requirements = document.getElementById('modal_requirements').value.trim();
        const urgency = document.getElementById('modal_urgency').value;
        const deadline = document.getElementById('modal_deadline').value;
        
        if (!requirements) {
            document.getElementById('modalMessage').innerHTML = '<div class="alert alert-danger">Please specify your requirements.</div>';
            return;
        }
        
        if (!urgency) {
            document.getElementById('modalMessage').innerHTML = '<div class="alert alert-danger">Please select urgency level.</div>';
            return;
        }
        
        if (!deadline) {
            document.getElementById('modalMessage').innerHTML = '<div class="alert alert-danger">Please select a preferred deadline.</div>';
            return;
        }
        
        const formData = new FormData(event.target);
        
        fetch('api/submit-request.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            const messageDiv = document.getElementById('modalMessage');
            if (data.success) {
                messageDiv.innerHTML = '<div class="alert alert-success">' + data.message + ' Redirecting to payment...</div>';
                document.getElementById('requestForm').style.display = 'none';
                setTimeout(() => {
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        closeRequestModal();
                        document.getElementById('requestForm').style.display = 'block';
                        document.getElementById('requestForm').reset();
                    }
                }, 1500);
            } else {
                messageDiv.innerHTML = '<div class="alert alert-danger">' + data.message + '</div>';
            }
        })
        .catch(error => {
            document.getElementById('modalMessage').innerHTML = '<div class="alert alert-danger">Error submitting request. Please try again.</div>';
        });
    }
    
    // Close modal when clicking outside
    document.getElementById('requestModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeRequestModal();
        }
    });
    </script>
</body>
</html>