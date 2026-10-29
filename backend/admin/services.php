<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
require_once '../includes/manager_permissions.php';
checkAdminOrManager();
requirePermission('manage_services');
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Handle service actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'toggle_status':
                $service_id = $_POST['service_id'];
                $query = "UPDATE services SET is_active = NOT is_active WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$service_id]);
                break;
            case 'delete':
                $service_id = $_POST['service_id'];
                $query = "DELETE FROM services WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->execute([$service_id]);
                break;
        }
    }
}

// Handle search
$search = $_GET['search'] ?? '';
$where_clause = '';
$params = [];

if (!empty($search)) {
    $where_clause = "WHERE (s.name LIKE ? OR s.subservice_name LIKE ? OR s.description LIKE ? OR sc.name LIKE ?)";
    $search_param = "%$search%";
    $params = [$search_param, $search_param, $search_param, $search_param];
}

// Get services
$query = "SELECT s.*, sc.name as category_name,
          (SELECT COUNT(*) FROM service_requests sr WHERE sr.service_id = s.id) as request_count
          FROM services s 
          LEFT JOIN service_categories sc ON s.category_id = sc.id 
          $where_clause
          ORDER BY s.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Services - GIRA Learning</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 style="color: #1c1d1f;">Manage Services</h1>
                <a href="service-add.php" class="btn">Add New Service</a>
            </div>
            
            <!-- Search Form -->
            <div class="card" style="margin-bottom: 1rem;">
                <div style="padding: 1rem;">
                    <form method="GET" style="display: flex; gap: 1rem; align-items: center;">
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Search services by name, description, or category..." 
                               style="flex: 1; padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px;">
                        <button type="submit" class="btn" style="padding: 0.5rem 1rem;">Search</button>
                        <?php if (!empty($search)): ?>
                            <a href="services.php" class="btn btn-outline" style="padding: 0.5rem 1rem;">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <?php if (empty($services)): ?>
                <div style="text-align: center; padding: 3rem;">
                    <h3 style="color: #6a6f73; margin-bottom: 1rem;">No services found</h3>
                    <p style="color: #6a6f73; margin-bottom: 2rem;">Start by adding your first service</p>
                    <a href="service-add.php" class="btn">Add Service</a>
                </div>
                <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Service</th>
                                <th>Category</th>
                                <th>Base Price</th>
                                <th>Requests</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($services as $service): ?>
                            <tr>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($service['name']); ?></strong>
                                        <?php if ($service['subservice_name']): ?>
                                        <br><small style="color: #a435f0;"><?php echo htmlspecialchars($service['subservice_name']); ?></small>
                                        <?php endif; ?>
                                        <br><small style="color: #6a6f73;"><?php echo htmlspecialchars(substr($service['description'], 0, 80)) . '...'; ?></small>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($service['category_name'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php if ($service['price_range_min'] && $service['price_range_max'] && $service['price_range_min'] != $service['price_range_max']): ?>
                                        RWF <?php echo number_format($service['price_range_min']); ?> - <?php echo number_format($service['price_range_max']); ?>
                                    <?php else: ?>
                                        RWF <?php echo number_format($service['base_price']); ?>
                                    <?php endif; ?>
                                    <?php if ($service['pricing_unit']): ?>
                                    <br><small style="color: #6a6f73;">per <?php echo htmlspecialchars($service['pricing_unit']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $service['request_count']; ?></td>
                                <td>
                                    <span style="padding: 0.25rem 0.5rem; border-radius: 3px; font-size: 0.8rem; 
                                                 background: <?php echo $service['is_active'] ? '#d4edda' : '#f8d7da'; ?>; 
                                                 color: <?php echo $service['is_active'] ? '#155724' : '#721c24'; ?>;">
                                        <?php echo $service['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="service-edit.php?id=<?php echo $service['id']; ?>" class="btn btn-outline" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">Edit</a>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                            <button type="submit" class="btn <?php echo $service['is_active'] ? 'btn-secondary' : 'btn'; ?>" 
                                                    style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">
                                                <?php echo $service['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                            </button>
                                        </form>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this service? This action cannot be undone.');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="service_id" value="<?php echo $service['id']; ?>">
                                            <button type="submit" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.8rem; background: #dc2626;">Delete</button>
                                        </form>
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
</body>
</html>