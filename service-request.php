<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$service_id = $_GET['service_id'] ?? 0;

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

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    gira_csrf_require(true);

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $requirements = trim($_POST['requirements']);
    $urgency = $_POST['urgency'];
    $budget_range = trim($_POST['budget_range']);
    $deadline = $_POST['deadline'];
    
    if (empty($title) || empty($description)) {
        $error = 'Title and description are required.';
    } else {
        try {
            $query = "INSERT INTO service_requests (user_id, service_id, request_type, title, description, requirements, urgency, budget_range, deadline, status) 
                      VALUES (?, ?, 'service', ?, ?, ?, ?, ?, ?, 'pending')";
            $stmt = $conn->prepare($query);
            $stmt->execute([
                $_SESSION['user_id'],
                $service_id,
                $title,
                $description,
                $requirements,
                $urgency,
                $budget_range,
                $deadline ?: null
            ]);
            
            $success = 'Service request submitted successfully! We will contact you soon.';
        } catch (PDOException $e) {
            $error = 'Error submitting request. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Service - <?php echo htmlspecialchars($service['name']); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="courses-main">
        <div class="container">
            <div class="course-detail-grid">
                <div>
                    <div class="card">
                        <h1 class="course-detail-title">Request Service</h1>
                        
                        <div class="course-detail-category">
                            <?php echo htmlspecialchars($service['category_name']); ?> > <?php echo htmlspecialchars($service['name']); ?>
                        </div>
                        
                        <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php else: ?>
                        
                        <form method="POST" style="margin-top: 2rem;"><?php echo gira_csrf_field(); ?>
                            <div class="form-group">
                                <label for="title">Request Title *</label>
                                <input type="text" id="title" name="title" class="form-control" required 
                                       value="Request for <?php echo htmlspecialchars($service['name']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Project Description *</label>
                                <textarea id="description" name="description" class="form-control" rows="5" required 
                                          placeholder="Describe your project requirements, objectives, and any specific details..."><?php echo htmlspecialchars($service['description']); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="requirements">Specific Requirements</label>
                                <textarea id="requirements" name="requirements" class="form-control" rows="4" 
                                          placeholder="Any specific requirements, materials, or constraints..."><?php echo htmlspecialchars($service['requirements'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="urgency">Urgency Level</label>
                                <select id="urgency" name="urgency" class="form-control">
                                    <option value="low">Low - No rush</option>
                                    <option value="medium" selected>Medium - Standard timeline</option>
                                    <option value="high">High - Priority project</option>
                                    <option value="urgent">Urgent - ASAP</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="budget_range">Budget Range (RWF)</label>
                                <input type="text" id="budget_range" name="budget_range" class="form-control" 
                                       placeholder="e.g., 500,000 - 1,000,000" 
                                       value="<?php echo $service['base_price'] > 0 ? number_format($service['base_price']) : ''; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="deadline">Preferred Deadline</label>
                                <input type="date" id="deadline" name="deadline" class="form-control" 
                                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                            </div>
                            
                            <button type="submit" class="btn">Submit Request</button>
                            <a href="service-detail.php?id=<?php echo $service['id']; ?>" class="btn btn-outline">Back to Service</a>
                        </form>
                        
                        <?php endif; ?>
                    </div>
                </div>
                
                <div>
                    <div class="card">
                        <h3>Service Summary</h3>
                        <div class="course-details-list">
                            <div class="course-detail-item">
                                <span>Service:</span>
                                <strong><?php echo htmlspecialchars($service['name']); ?></strong>
                            </div>
                            
                            <?php if ($service['base_price'] > 0): ?>
                            <div class="course-detail-item">
                                <span>Base Price:</span>
                                <strong>RWF <?php echo number_format($service['base_price']); ?></strong>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($service['duration']): ?>
                            <div class="course-detail-item">
                                <span>Duration:</span>
                                <strong><?php echo htmlspecialchars($service['duration']); ?></strong>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($service['delivery_method']): ?>
                            <div class="course-detail-item">
                                <span>Delivery:</span>
                                <strong><?php echo ucfirst(htmlspecialchars($service['delivery_method'])); ?></strong>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div style="margin-top: 2rem; padding: 1rem; background: var(--bg-secondary); border-radius: 8px;">
                            <h4 style="margin-bottom: 1rem;">What happens next?</h4>
                            <ul style="margin: 0; padding-left: 1.5rem;">
                                <li>We review your request within 24 hours</li>
                                <li>Our team contacts you for clarification</li>
                                <li>We provide a detailed quote and timeline</li>
                                <li>Project begins upon agreement</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>