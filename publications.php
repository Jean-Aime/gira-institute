<?php
session_start();
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Get publications with filtering
$category = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

$whereClause = "WHERE is_published = 1";
$params = [];

if ($category) {
    $whereClause .= " AND category = ?";
    $params[] = $category;
}

if ($search) {
    $whereClause .= " AND (title LIKE ? OR content LIKE ? OR excerpt LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Get publications
$publications = [];
try {
    $query = "SELECT * FROM publications $whereClause ORDER BY is_featured DESC, created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $publications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table doesn't exist
}

// Get featured publications
$featured = [];
try {
    $query = "SELECT * FROM publications WHERE is_published = 1 AND is_featured = 1 ORDER BY created_at DESC LIMIT 3";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $featured = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table doesn't exist
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publications - GIRA Learning</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="publications-hero">
        <div class="container">
            <h1>Publications</h1>
            <p>Stay updated with our latest news, events, research, and insights</p>
        </div>
    </section>

    <!-- Filters Section -->
    <section class="publications-filters">
        <div class="container">
            <div class="filter-tabs">
                <a href="publications.php" class="filter-tab <?php echo !$category ? 'active' : ''; ?>">All</a>
                <a href="publications.php?category=news" class="filter-tab <?php echo $category === 'news' ? 'active' : ''; ?>">News</a>
                <a href="publications.php?category=events" class="filter-tab <?php echo $category === 'events' ? 'active' : ''; ?>">Events</a>
                <a href="publications.php?category=research" class="filter-tab <?php echo $category === 'research' ? 'active' : ''; ?>">Research</a>
                <a href="publications.php?category=blog" class="filter-tab <?php echo $category === 'blog' ? 'active' : ''; ?>">Blog</a>
            </div>
            
            <div class="search-container">
                <form method="GET" action="publications.php">
                    <?php if ($category): ?>
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                    <?php endif; ?>
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" name="search" class="search-input" placeholder="Search publications..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
            </div>
        </div>
    </section>

    <div class="container" style="padding: 2rem;">
        
        <!-- Featured Publications -->
        <?php if (!empty($featured) && !$category && !$search): ?>
        <section class="featured-section">
            <h2 class="section-title">Featured Publications</h2>
            <div class="section-divider"></div>
            <div class="featured-grid">
                <?php foreach ($featured as $pub): ?>
                <div class="featured-card" onclick="openPublication(<?php echo $pub['id']; ?>)">
                    <?php if ($pub['featured_image']): ?>
                    <img src="<?php echo htmlspecialchars($pub['featured_image']); ?>" alt="<?php echo htmlspecialchars($pub['title']); ?>" class="publication-image">
                    <?php else: ?>
                    <div class="publication-image" style="display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                        <i class="fas fa-newspaper" style="font-size: 3rem;"></i>
                    </div>
                    <?php endif; ?>
                    
                    <div class="publication-content">
                        <div class="publication-meta">
                            <span class="category-badge"><?php echo ucfirst($pub['category']); ?></span>
                            <span><?php echo date('M j, Y', strtotime($pub['created_at'])); ?></span>
                        </div>
                        
                        <h3 class="publication-title"><?php echo htmlspecialchars($pub['title']); ?></h3>
                        <p class="publication-excerpt"><?php echo htmlspecialchars(substr($pub['excerpt'] ?: $pub['content'], 0, 150)) . '...'; ?></p>
                        <div class="publication-author">By <?php echo htmlspecialchars($pub['author']); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- All Publications -->
        <section>
            <?php if (!empty($featured) && !$category && !$search): ?>
            <h2 class="section-title">Latest Publications</h2>
            <div class="section-divider"></div>
            <?php endif; ?>
            
            <?php if (empty($publications)): ?>
            <div class="empty-state">
                <i class="fas fa-newspaper" style="font-size: 4rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                <h3>No Publications Found</h3>
                <p>There are no publications available at the moment.</p>
                <?php if ($search || $category): ?>
                <a href="publications.php" class="btn-primary" style="margin-top: 1rem; display: inline-block; padding: 0.75rem 1.5rem; background: #667eea; color: white; text-decoration: none; border-radius: 6px;">View All Publications</a>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="publications-grid">
                <?php 
                $displayedPubs = array_filter($publications, function($pub) use ($category, $search) {
                    return !$pub['is_featured'] || $category || $search;
                });
                foreach ($displayedPubs as $pub): 
                ?>
                <div class="publication-card" onclick="openPublication(<?php echo $pub['id']; ?>)">
                    <?php if ($pub['featured_image']): ?>
                    <img src="<?php echo htmlspecialchars($pub['featured_image']); ?>" alt="<?php echo htmlspecialchars($pub['title']); ?>" class="publication-image">
                    <?php else: ?>
                    <div class="publication-image" style="display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                        <i class="fas fa-newspaper" style="font-size: 2.5rem;"></i>
                    </div>
                    <?php endif; ?>
                    
                    <div class="publication-content">
                        <div class="publication-meta">
                            <span class="category-badge"><?php echo ucfirst($pub['category']); ?></span>
                            <span><?php echo date('M j, Y', strtotime($pub['created_at'])); ?></span>
                        </div>
                        
                        <h3 class="publication-title"><?php echo htmlspecialchars($pub['title']); ?></h3>
                        <p class="publication-excerpt"><?php echo htmlspecialchars(substr($pub['excerpt'] ?: $pub['content'], 0, 120)) . '...'; ?></p>
                        <div class="publication-author">By <?php echo htmlspecialchars($pub['author']); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
    function openPublication(id) {
        window.location.href = 'publication-detail.php?id=' + id;
    }
    </script>
</body>
</html>