<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
checkAdminOrManager();
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

$success = '';
$error = '';

// Get categories
$query = "SELECT * FROM service_categories WHERE is_active = 1 ORDER BY name";
$stmt = $conn->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $subservice_name = $_POST['subservice_name'];
    $description = $_POST['description'];
    $detailed_description = $_POST['detailed_description'];
    $category_id = $_POST['category_id'];
    $base_price = $_POST['base_price'];
    $price_range_min = $_POST['price_range_min'];
    $price_range_max = $_POST['price_range_max'];
    $pricing_unit = $_POST['pricing_unit'];
    $pricing_notes = $_POST['pricing_notes'];
    $duration = $_POST['duration'];
    $delivery_method = $_POST['delivery_method'];
    $requirements = $_POST['requirements'];
    
    // Handle features
    $features = array_filter(array_map('trim', explode("\n", $_POST['features'])));
    $features_json = json_encode($features);
    
    try {
        $query = "INSERT INTO services (category_id, name, subservice_name, description, detailed_description, 
                  base_price, price_range_min, price_range_max, pricing_unit, pricing_notes, duration, 
                  delivery_method, requirements, features, created_by, is_active) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";
        
        $stmt = $conn->prepare($query);
        $result = $stmt->execute([
            $category_id, $name, $subservice_name, $description, $detailed_description,
            $base_price, $price_range_min, $price_range_max, $pricing_unit, $pricing_notes,
            $duration, $delivery_method, $requirements, $features_json, $_SESSION['user_id']
        ]);
        
        if ($result) {
            $success = "Service created successfully!";
        } else {
            $error = "Failed to create service.";
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Service - GIRA Learning</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 style="color: #1c1d1f;">Add New Service</h1>
                <a href="services.php" class="btn btn-outline">← Back to Services</a>
            </div>
            
            <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="card">
                <form method="POST">
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
                        <div>
                            <div class="form-group">
                                <label for="name">Service Name *</label>
                                <input type="text" id="name" name="name" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="subservice_name">Sub-service Name</label>
                                <input type="text" id="subservice_name" name="subservice_name" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Short Description *</label>
                                <textarea id="description" name="description" class="form-control" rows="3" required></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="detailed_description">Detailed Description</label>
                                <textarea id="detailed_description" name="detailed_description" class="form-control" rows="6"></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="features">Features (one per line)</label>
                                <textarea id="features" name="features" class="form-control" rows="5" placeholder="Feature 1&#10;Feature 2&#10;Feature 3"></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="requirements">Requirements</label>
                                <textarea id="requirements" name="requirements" class="form-control" rows="3"></textarea>
                            </div>
                        </div>
                        
                        <div>
                            <div class="form-group">
                                <label for="category_id">Category *</label>
                                <select id="category_id" name="category_id" class="form-control" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="base_price">Base Price (RWF) *</label>
                                <input type="number" id="base_price" name="base_price" class="form-control" min="0" step="1000" required>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                <div class="form-group">
                                    <label for="price_range_min">Min Price</label>
                                    <input type="number" id="price_range_min" name="price_range_min" class="form-control" min="0" step="1000">
                                </div>
                                
                                <div class="form-group">
                                    <label for="price_range_max">Max Price</label>
                                    <input type="number" id="price_range_max" name="price_range_max" class="form-control" min="0" step="1000">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="pricing_unit">Pricing Unit</label>
                                <select id="pricing_unit" name="pricing_unit" class="form-control">
                                    <option value="">Select Unit</option>
                                    <option value="project">Project</option>
                                    <option value="hour">Hour</option>
                                    <option value="session">Session</option>
                                    <option value="document">Document</option>
                                    <option value="course">Course</option>
                                    <option value="month">Month</option>
                                    <option value="day">Day</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="pricing_notes">Pricing Notes</label>
                                <textarea id="pricing_notes" name="pricing_notes" class="form-control" rows="2"></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="duration">Duration</label>
                                <input type="text" id="duration" name="duration" class="form-control" placeholder="e.g., 2-4 weeks">
                            </div>
                            
                            <div class="form-group">
                                <label for="delivery_method">Delivery Method</label>
                                <select id="delivery_method" name="delivery_method" class="form-control">
                                    <option value="">Select Method</option>
                                    <option value="online">Online</option>
                                    <option value="in-person">In-Person</option>
                                    <option value="hybrid">Hybrid</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div style="border-top: 1px solid #d1d7dc; padding-top: 2rem; margin-top: 2rem;">
                        <button type="submit" class="btn" style="padding: 1rem 2rem;">Create Service</button>
                        <a href="services.php" class="btn btn-outline" style="margin-left: 1rem;">Cancel</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>