<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
checkAdminOrManager();
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

$service_id = $_GET['id'] ?? 0;
$error = '';
$success = '';

// Get service data
$query = "SELECT * FROM services WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$service_id]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    header('Location: services.php');
    exit();
}

// Get categories
$query = "SELECT * FROM service_categories WHERE is_active = 1 ORDER BY name";
$stmt = $conn->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        $query = "UPDATE services SET category_id = ?, name = ?, subservice_name = ?, description = ?, detailed_description = ?, 
                  base_price = ?, price_range_min = ?, price_range_max = ?, pricing_unit = ?, pricing_notes = ?, duration = ?, 
                  delivery_method = ?, requirements = ?, features = ? WHERE id = ?";
        
        $stmt = $conn->prepare($query);
        $result = $stmt->execute([
            $category_id, $name, $subservice_name, $description, $detailed_description,
            $base_price, $price_range_min, $price_range_max, $pricing_unit, $pricing_notes,
            $duration, $delivery_method, $requirements, $features_json, $service_id
        ]);
        
        if ($result) {
            $success = "Service updated successfully!";
            // Refresh service data
            $stmt = $conn->prepare("SELECT * FROM services WHERE id = ?");
            $stmt->execute([$service_id]);
            $service = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = "Failed to update service.";
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

$current_features = json_decode($service['features'], true) ?? [''];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Service - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
    .dashboard {
        display: flex;
        min-height: 100vh;
    }
    .main-content {
        flex: 1;
        margin-left: 280px;
        padding: 2rem;
        background: #f8fafc;
    }
    @media (min-width: 768px) {
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
        }
        .card {
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            background: white;
        }
    }
    @media (max-width: 767px) {
        .main-content {
            margin-left: 0;
            padding: 1rem;
        }
        .main-content > form > div:first-child {
            grid-template-columns: 1fr !important;
        }
    }
    </style>
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="admin-header">
                <h1 class="admin-title">Edit Service</h1>
                <a href="services.php" class="btn btn-outline">Back to Services</a>
            </div>

            <div class="card">
                <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
                        <div>
                            <div class="form-group">
                                <label for="name">Service Name *</label>
                                <input type="text" id="name" name="name" class="form-control" required value="<?php echo htmlspecialchars($service['name']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="subservice_name">Sub-service Name</label>
                                <input type="text" id="subservice_name" name="subservice_name" class="form-control" value="<?php echo htmlspecialchars($service['subservice_name'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Short Description *</label>
                                <textarea id="description" name="description" class="form-control" rows="3" required><?php echo htmlspecialchars($service['description']); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="detailed_description">Detailed Description</label>
                                <textarea id="detailed_description" name="detailed_description" class="form-control" rows="6"><?php echo htmlspecialchars($service['detailed_description'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="features">Features (one per line)</label>
                                <textarea id="features" name="features" class="form-control" rows="5" placeholder="Feature 1&#10;Feature 2&#10;Feature 3"><?php 
                                $features = json_decode($service['features'] ?? '[]', true);
                                echo htmlspecialchars(implode("\n", $features));
                                ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="requirements">Requirements</label>
                                <textarea id="requirements" name="requirements" class="form-control" rows="3"><?php echo htmlspecialchars($service['requirements'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div>
                            <div class="form-group">
                                <label for="category_id">Category *</label>
                                <select id="category_id" name="category_id" class="form-control" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" <?php echo $service['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="base_price">Base Price (RWF) *</label>
                                <input type="number" id="base_price" name="base_price" class="form-control" min="0" step="1000" required value="<?php echo $service['base_price']; ?>">
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                <div class="form-group">
                                    <label for="price_range_min">Min Price</label>
                                    <input type="number" id="price_range_min" name="price_range_min" class="form-control" min="0" step="1000" value="<?php echo $service['price_range_min'] ?? ''; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="price_range_max">Max Price</label>
                                    <input type="number" id="price_range_max" name="price_range_max" class="form-control" min="0" step="1000" value="<?php echo $service['price_range_max'] ?? ''; ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="pricing_unit">Pricing Unit</label>
                                <select id="pricing_unit" name="pricing_unit" class="form-control">
                                    <option value="">Select Unit</option>
                                    <option value="project" <?php echo ($service['pricing_unit'] ?? '') == 'project' ? 'selected' : ''; ?>>Project</option>
                                    <option value="hour" <?php echo ($service['pricing_unit'] ?? '') == 'hour' ? 'selected' : ''; ?>>Hour</option>
                                    <option value="session" <?php echo ($service['pricing_unit'] ?? '') == 'session' ? 'selected' : ''; ?>>Session</option>
                                    <option value="document" <?php echo ($service['pricing_unit'] ?? '') == 'document' ? 'selected' : ''; ?>>Document</option>
                                    <option value="course" <?php echo ($service['pricing_unit'] ?? '') == 'course' ? 'selected' : ''; ?>>Course</option>
                                    <option value="month" <?php echo ($service['pricing_unit'] ?? '') == 'month' ? 'selected' : ''; ?>>Month</option>
                                    <option value="day" <?php echo ($service['pricing_unit'] ?? '') == 'day' ? 'selected' : ''; ?>>Day</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="pricing_notes">Pricing Notes</label>
                                <textarea id="pricing_notes" name="pricing_notes" class="form-control" rows="2"><?php echo htmlspecialchars($service['pricing_notes'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="duration">Duration</label>
                                <input type="text" id="duration" name="duration" class="form-control" placeholder="e.g., 2-4 weeks" value="<?php echo htmlspecialchars($service['duration'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="delivery_method">Delivery Method</label>
                                <select id="delivery_method" name="delivery_method" class="form-control">
                                    <option value="">Select Method</option>
                                    <option value="online" <?php echo ($service['delivery_method'] ?? '') == 'online' ? 'selected' : ''; ?>>Online</option>
                                    <option value="in-person" <?php echo ($service['delivery_method'] ?? '') == 'in-person' ? 'selected' : ''; ?>>In-Person</option>
                                    <option value="hybrid" <?php echo ($service['delivery_method'] ?? '') == 'hybrid' ? 'selected' : ''; ?>>Hybrid</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div style="border-top: 1px solid #d1d7dc; padding-top: 2rem; margin-top: 2rem;">
                        <button type="submit" class="btn" style="padding: 1rem 2rem;">Update Service</button>
                        <a href="services.php" class="btn btn-outline" style="margin-left: 1rem;">Cancel</a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
    function addFeature() {
        const container = document.getElementById('features-container');
        const div = document.createElement('div');
        div.className = 'feature-item';
        div.style.cssText = 'display: flex; gap: 0.5rem; margin-bottom: 0.5rem;';
        div.innerHTML = `
            <input type="text" name="features[]" class="form-control" placeholder="Feature description">
            <button type="button" onclick="removeFeature(this)" class="btn btn-danger" style="padding: 0.5rem;">×</button>
        `;
        container.appendChild(div);
    }

    function removeFeature(button) {
        button.parentElement.remove();
    }
    </script>
</body>
</html>