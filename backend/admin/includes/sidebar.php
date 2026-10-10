<?php
// Get current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);

// Load permission helper
require_once __DIR__ . '/../../includes/manager_permissions.php';

// Check if user has specific permission
function canAccess($permission) {
    return hasPermission($permission);
}

// Check if admin (full access)
$isAdmin = ($_SESSION['role'] === 'admin');
?>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h3>GIRA Admin</h3>
        <p><?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Admin'); ?></p>
        <small style="color: #a0aec0; font-size: 0.75rem;">
            <?php echo $isAdmin ? '👑 Administrator' : '👤 Manager'; ?>
        </small>
    </div>
    <ul class="sidebar-menu">
        <!-- Dashboard - Always visible -->
        <li><a href="dashboard.php" <?php echo $current_page === 'dashboard.php' ? 'class="active"' : ''; ?>>📊 Dashboard</a></li>
        
        <!-- Training Section -->
        <?php if ($isAdmin || canAccess('manage_courses')): ?>
        <li><a href="courses.php" <?php echo $current_page === 'courses.php' ? 'class="active"' : ''; ?>>📚 Training</a></li>
        <li><a href="course-content-pro.php" <?php echo in_array($current_page, ['course-content.php', 'course-content-pro.php']) ? 'class="active"' : ''; ?>>📝 Training Content</a></li>
        <li><a href="course-builder-advanced.php" <?php echo in_array($current_page, ['course-builder.php', 'course-builder-advanced.php']) ? 'class="active"' : ''; ?>>🏗️ Training Builder</a></li>
        <?php endif; ?>
        
        <!-- Services Section -->
        <?php if ($isAdmin || canAccess('manage_services')): ?>
        <li><a href="services.php" <?php echo $current_page === 'services.php' ? 'class="active"' : ''; ?>>🛠️ Services</a></li>
        <?php endif; ?>
        
        <!-- Products Section -->
        <?php if ($isAdmin || canAccess('manage_products')): ?>
        <li><a href="products.php" <?php echo $current_page === 'products.php' ? 'class="active"' : ''; ?>>🛒 Products</a></li>
        <?php endif; ?>
        
        <!-- Service Requests - Admin Only -->
        <?php if ($isAdmin): ?>
        <li><a href="service-requests.php" <?php echo $current_page === 'service-requests.php' ? 'class="active"' : ''; ?>>📋 Service Requests</a></li>
        <li><a href="service-resources.php" <?php echo $current_page === 'service-resources.php' ? 'class="active"' : ''; ?>>📁 Service Resources</a></li>
        <?php endif; ?>
        
        <!-- Categories -->
        <?php if ($isAdmin || canAccess('manage_categories')): ?>
        <li><a href="categories.php" <?php echo $current_page === 'categories.php' ? 'class="active"' : ''; ?>>📂 Categories</a></li>
        <?php endif; ?>
        
        <!-- Students - Admin Only -->
        <?php if ($isAdmin): ?>
        <li><a href="students.php" <?php echo $current_page === 'students.php' ? 'class="active"' : ''; ?>>👥 Students</a></li>
        <?php endif; ?>
        
        <!-- Orders & Enrollments -->
        <?php if ($isAdmin || canAccess('manage_orders')): ?>
        <li><a href="enrollments.php" <?php echo $current_page === 'enrollments.php' ? 'class="active"' : ''; ?>>🎓 Enrollments</a></li>
        <li><a href="orders.php" <?php echo $current_page === 'orders.php' ? 'class="active"' : ''; ?>>💰 Course Orders</a></li>
        <li><a href="product-orders.php" <?php echo $current_page === 'product-orders.php' ? 'class="active"' : ''; ?>>🛍️ Product Orders</a></li>
        <?php endif; ?>
        
        <!-- Videos -->
        <?php if ($isAdmin || canAccess('manage_videos')): ?>
        <li><a href="videos.php" <?php echo $current_page === 'videos.php' ? 'class="active"' : ''; ?>>🎥 Videos</a></li>
        <?php endif; ?>
        
        <!-- Banners -->
        <?php if ($isAdmin || canAccess('manage_banners')): ?>
        <li><a href="banners.php" <?php echo $current_page === 'banners.php' ? 'class="active"' : ''; ?>>📢 Banners</a></li>
        <?php endif; ?>
        
        <!-- Publications -->
        <?php if ($isAdmin || canAccess('manage_publications')): ?>
        <li><a href="publications.php" <?php echo $current_page === 'publications.php' ? 'class="active"' : ''; ?>>📰 Publications</a></li>
        <?php endif; ?>
        
        <!-- Team -->
        <?php if ($isAdmin): ?>
        <li><a href="team.php" <?php echo $current_page === 'team.php' ? 'class="active"' : ''; ?>>👥 Team</a></li>
        <?php endif; ?>
        
        <!-- Contact Messages - Admin Only -->
        <?php if ($isAdmin): ?>
        <li><a href="contact-messages.php" <?php echo $current_page === 'contact-messages.php' ? 'class="active"' : ''; ?>>📧 Contact Messages</a></li>
        <?php endif; ?>
        
        <!-- Manager Management - Admin Only -->
        <?php if ($isAdmin): ?>
        <li><a href="managers.php" <?php echo $current_page === 'managers.php' ? 'class="active"' : ''; ?>>👥 Managers</a></li>
        <?php endif; ?>
        
        <!-- Settings & Analytics - Admin Only -->
        <?php if ($isAdmin): ?>
        <li><a href="settings.php" <?php echo $current_page === 'settings.php' ? 'class="active"' : ''; ?>>⚙️ Settings</a></li>
        <li><a href="analytics.php" <?php echo $current_page === 'analytics.php' ? 'class="active"' : ''; ?>>📈 Analytics</a></li>
        <li><a href="site-analytics.php" <?php echo $current_page === 'site-analytics.php' ? 'class="active"' : ''; ?>>🌐 Website Analytics</a></li>
        <?php endif; ?>
        
        <!-- Logout - Always visible -->
        <li><a href="../logout.php">🚪 Logout</a></li>
    </ul>
</aside>