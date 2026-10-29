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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_category'])) {
        $name = $_POST['name'];
        $description = $_POST['description'];
        $display_order = $_POST['display_order'] ?: 0;
        
        $query = "INSERT INTO service_categories (name, description, display_order, is_active) VALUES (?, ?, ?, 1)";
        $stmt = $conn->prepare($query);
        if ($stmt->execute([$name, $description, $display_order])) {
            $success = "Category added successfully!";
        } else {
            $error = "Failed to add category.";
        }
    }
    
    if (isset($_POST['edit_category'])) {
        $id = $_POST['category_id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        $display_order = $_POST['display_order'] ?: 0;
        
        $query = "UPDATE service_categories SET name = ?, description = ?, display_order = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        if ($stmt->execute([$name, $description, $display_order, $id])) {
            $success = "Category updated successfully!";
        } else {
            $error = "Failed to update category.";
        }
    }
    
    if (isset($_POST['toggle_status'])) {
        $id = $_POST['category_id'];
        $query = "UPDATE service_categories SET is_active = NOT is_active WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$id]);
    }
}

// Get categories
$query = "SELECT sc.*, COUNT(c.id) as course_count 
          FROM service_categories sc 
          LEFT JOIN courses c ON sc.id = c.category_id AND c.is_active = 1
          GROUP BY sc.id 
          ORDER BY sc.display_order, sc.name";
$stmt = $conn->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get category for editing
$edit_category = null;
if (isset($_GET['edit'])) {
    $query = "SELECT * FROM service_categories WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_GET['edit']]);
    $edit_category = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - GIRA Learning</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <h1 style="color: #1c1d1f; margin-bottom: 2rem;">Manage Categories</h1>
            
            <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                <!-- Add/Edit Category Form -->
                <div class="card">
                    <h3 style="margin-bottom: 1rem;"><?php echo $edit_category ? 'Edit Category' : 'Add New Category'; ?></h3>
                    
                    <form method="POST">
                        <?php if ($edit_category): ?>
                        <input type="hidden" name="category_id" value="<?php echo $edit_category['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="name">Category Name *</label>
                            <input type="text" id="name" name="name" class="form-control" 
                                   value="<?php echo htmlspecialchars($edit_category['name'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" class="form-control" rows="3"><?php echo htmlspecialchars($edit_category['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="display_order">Display Order</label>
                            <input type="number" id="display_order" name="display_order" class="form-control" 
                                   value="<?php echo $edit_category['display_order'] ?? 0; ?>" min="0">
                        </div>
                        
                        <div style="display: flex; gap: 1rem;">
                            <button type="submit" name="<?php echo $edit_category ? 'edit_category' : 'add_category'; ?>" class="btn">
                                <?php echo $edit_category ? 'Update Category' : 'Add Category'; ?>
                            </button>
                            <?php if ($edit_category): ?>
                            <a href="categories.php" class="btn btn-outline">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                
                <!-- Categories List -->
                <div class="card">
                    <h3 style="margin-bottom: 1rem;">All Categories</h3>
                    
                    <?php if (empty($categories)): ?>
                    <p style="color: #6a6f73;">No categories found.</p>
                    <?php else: ?>
                    <div style="space-y: 1rem;">
                        <?php foreach ($categories as $category): ?>
                        <div style="padding: 1rem; border: 1px solid #d1d7dc; border-radius: 4px; margin-bottom: 1rem;">
                            <div style="display: flex; justify-content: space-between; align-items: start;">
                                <div style="flex: 1;">
                                    <h4 style="margin-bottom: 0.5rem; color: #1c1d1f;">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                        <span style="background: <?php echo $category['is_active'] ? '#d4edda' : '#f8d7da'; ?>; 
                                                     color: <?php echo $category['is_active'] ? '#155724' : '#721c24'; ?>; 
                                                     padding: 0.25rem 0.5rem; border-radius: 3px; font-size: 0.75rem; margin-left: 0.5rem;">
                                            <?php echo $category['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </h4>
                                    <?php if ($category['description']): ?>
                                    <p style="color: #6a6f73; margin-bottom: 0.5rem; font-size: 0.875rem;">
                                        <?php echo htmlspecialchars($category['description']); ?>
                                    </p>
                                    <?php endif; ?>
                                    <small style="color: #6a6f73;">
                                        <?php echo $category['course_count']; ?> courses • Order: <?php echo $category['display_order']; ?>
                                    </small>
                                </div>
                                
                                <div style="display: flex; gap: 0.5rem;">
                                    <a href="categories.php?edit=<?php echo $category['id']; ?>" class="btn btn-outline" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">Edit</a>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                        <button type="submit" name="toggle_status" class="btn <?php echo $category['is_active'] ? 'btn-secondary' : 'btn'; ?>" 
                                                style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">
                                            <?php echo $category['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>