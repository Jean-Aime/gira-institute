<?php
require_once __DIR__ . '/includes/session.php';
require_once 'includes/auth.php';
require_once 'config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Get service details
$service_id = $_GET['service_id'] ?? 0;
$service = null;
if ($service_id) {
    $query = "SELECT s.*, sc.name as category_name FROM services s 
              LEFT JOIN service_categories sc ON s.category_id = sc.id 
              WHERE s.id = ? AND s.is_active = 1";
    $stmt = $conn->prepare($query);
    $stmt->execute([$service_id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    gira_csrf_require(true);
    try {
        // Create service requests table if not exists
        $conn->exec("CREATE TABLE IF NOT EXISTS service_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            service_id INT,
            title VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            requirements TEXT,
            urgency ENUM('low','medium','high','urgent') DEFAULT 'medium',
            deadline DATE,
            status ENUM('pending','assigned','in_progress','completed','cancelled') DEFAULT 'pending',
            payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
            payment_date TIMESTAMP NULL,
            base_price DECIMAL(10,2),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        
        $query = "INSERT INTO service_requests (user_id, service_id, title, description, requirements, urgency, deadline, base_price) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->execute([
            $_SESSION['user_id'],
            $service_id ?: null,
            $_POST['title'],
            $_POST['description'],
            $_POST['requirements'],
            $_POST['urgency'],
            $_POST['deadline'] ?: null,
            $service['base_price'] ?? $_POST['budget']
        ]);
        
        $request_id = $conn->lastInsertId();
        header("Location: service-payment.php?id=$request_id");
        exit();
    } catch (Exception $e) {
        $error = "Failed to submit request. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Service - GIRA</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container" style="max-width: 800px; margin: 2rem auto; padding: 2rem;">
        <div class="card">
            <h2>Request Professional Service</h2>
            
            <?php if ($service): ?>
            <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
                <h3><?php echo htmlspecialchars($service['name']); ?></h3>
                <p><?php echo htmlspecialchars($service['description']); ?></p>
                <div style="display: flex; justify-content: space-between; margin-top: 1rem;">
                    <span><strong>Category:</strong> <?php echo htmlspecialchars($service['category_name']); ?></span>
                    <span><strong>Price:</strong> RWF <?php echo number_format($service['base_price']); ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST"><?php echo gira_csrf_field(); ?>
                <div class="form-group">
                    <label>Service Title</label>
                    <input type="text" name="title" class="form-control" 
                           value="<?php echo htmlspecialchars($service['name'] ?? ''); ?>" 
                           placeholder="Brief description of what you need" required>
                </div>
                
                <div class="form-group">
                    <label>Detailed Description</label>
                    <textarea name="description" class="form-control" rows="4" 
                              placeholder="Provide detailed information about your project requirements..." required></textarea>
                </div>
                
                <div class="form-group">
                    <label>Specific Requirements</label>
                    <textarea name="requirements" class="form-control" rows="3" 
                              placeholder="Any specific requirements, formats, or guidelines..."></textarea>
                </div>
                
                <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label>Urgency Level</label>
                        <select name="urgency" class="form-control" required>
                            <option value="low">Low - Standard timeline</option>
                            <option value="medium" selected>Medium - Moderate priority</option>
                            <option value="high">High - Urgent</option>
                            <option value="urgent">Urgent - Rush job</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Deadline (Optional)</label>
                        <input type="date" name="deadline" class="form-control" min="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
                
                <?php if (!$service): ?>
                <div class="form-group">
                    <label>Budget (RWF)</label>
                    <input type="number" name="budget" class="form-control" min="1000" step="100" 
                           placeholder="Your budget for this service" required>
                </div>
                <?php endif; ?>
                
                <div style="background: #e3f2fd; padding: 1rem; border-radius: 8px; margin: 1rem 0;">
                    <small style="color: #1565c0;">
                        <strong>Next Steps:</strong><br>
                        • Submit your request<br>
                        • Complete payment to activate your service<br>
                        • Our team will review and assign an expert<br>
                        • Track progress in your dashboard
                    </small>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <a href="services.php" class="btn btn-outline" style="flex: 1;">Cancel</a>
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Submit Request & Pay</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>