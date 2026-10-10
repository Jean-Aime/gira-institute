<?php
session_start();
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

$id = $_GET['id'] ?? 0;

// Get publication details
$publication = null;
try {
    $query = "SELECT * FROM publications WHERE id = ? AND is_published = 1";
    $stmt = $conn->prepare($query);
    $stmt->execute([$id]);
    $publication = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($publication) {
        // Update view count
        $stmt = $conn->prepare("UPDATE publications SET views_count = views_count + 1 WHERE id = ?");
        $stmt->execute([$id]);
    }
} catch (PDOException $e) {
    // Handle error
}

// Get additional images
$images = [];
try {
    $query = "SELECT * FROM publication_images WHERE publication_id = ? ORDER BY display_order";
    $stmt = $conn->prepare($query);
    $stmt->execute([$id]);
    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Handle error
}

// Get related publications
$related = [];
try {
    $query = "SELECT * FROM publications WHERE category = ? AND id != ? AND is_published = 1 ORDER BY created_at DESC LIMIT 3";
    $stmt = $conn->prepare($query);
    $stmt->execute([$publication['category'], $id]);
    $related = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Handle error
}

if (!$publication) {
    header('Location: publications.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($publication['title']); ?> - GIRA Learning</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    .publication-hero {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 3rem 0;
    }
    
    .publication-content {
        max-width: 800px;
        margin: 0 auto;
        padding: 2rem;
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        margin-top: -2rem;
        position: relative;
        z-index: 10;
    }
    
    .publication-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e2e8f0;
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .category-badge {
        background: #667eea;
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.9rem;
        font-weight: 500;
        text-transform: uppercase;
    }
    
    .publication-stats {
        display: flex;
        gap: 1rem;
        color: #718096;
        font-size: 0.9rem;
    }
    
    .publication-body {
        line-height: 1.8;
        font-size: 1.1rem;
        color: #2d3748;
    }
    
    .publication-body p {
        margin-bottom: 1.5rem;
    }
    
    .publication-images {
        margin: 2rem 0;
    }
    
    .images-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
        margin-top: 1rem;
    }
    
    .publication-image {
        width: 100%;
        border-radius: 8px;
        cursor: pointer;
        transition: transform 0.2s;
    }
    
    .publication-image:hover {
        transform: scale(1.05);
    }
    
    .attachment-section {
        background: #f7fafc;
        padding: 1.5rem;
        border-radius: 8px;
        margin: 2rem 0;
        border-left: 4px solid #667eea;
    }
    
    .attachment-link {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: #667eea;
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: 6px;
        text-decoration: none;
        font-weight: 500;
        transition: background 0.2s;
    }
    
    .attachment-link:hover {
        background: #5a67d8;
    }
    
    .related-section {
        margin-top: 3rem;
        padding-top: 2rem;
        border-top: 1px solid #e2e8f0;
    }
    
    .related-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-top: 1.5rem;
    }
    
    .related-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        overflow: hidden;
        transition: transform 0.2s;
        cursor: pointer;
    }
    
    .related-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    
    .related-image {
        width: 100%;
        height: 120px;
        object-fit: cover;
        background: #f7fafc;
    }
    
    .related-content {
        padding: 1rem;
    }
    
    .related-title {
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: #2d3748;
    }
    
    .related-date {
        color: #718096;
        font-size: 0.9rem;
    }
    
    .back-button {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        color: #667eea;
        text-decoration: none;
        font-weight: 500;
        margin-bottom: 2rem;
        transition: color 0.2s;
    }
    
    .back-button:hover {
        color: #5a67d8;
    }
    
    @media (max-width: 768px) {
        .publication-content { padding: 1rem; margin-top: -1rem; }
        .publication-meta { flex-direction: column; align-items: flex-start; }
        .images-grid { grid-template-columns: 1fr; }
        .related-grid { grid-template-columns: 1fr; }
    }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="publication-hero">
        <div class="container">
            <div style="max-width: 800px; margin: 0 auto; text-align: center;">
                <h1 style="font-size: 2.5rem; margin-bottom: 1rem; line-height: 1.2;"><?php echo htmlspecialchars($publication['title']); ?></h1>
                <p style="font-size: 1.2rem; opacity: 0.9;">By <?php echo htmlspecialchars($publication['author']); ?> • <?php echo date('F j, Y', strtotime($publication['created_at'])); ?></p>
            </div>
        </div>
    </section>

    <div class="container" style="padding: 0 2rem 2rem;">
        <div class="publication-content">
            <a href="publications.php" class="back-button">
                <i class="fas fa-arrow-left"></i> Back to Publications
            </a>
            
            <div class="publication-meta">
                <div>
                    <span class="category-badge"><?php echo ucfirst($publication['category']); ?></span>
                </div>
                <div class="publication-stats">
                    <span><i class="fas fa-eye"></i> <?php echo number_format($publication['views_count']); ?> views</span>
                    <span><i class="fas fa-calendar"></i> <?php echo date('M j, Y', strtotime($publication['created_at'])); ?></span>
                </div>
            </div>

            <?php if ($publication['featured_image']): ?>
            <div style="margin-bottom: 2rem;">
                <img src="<?php echo htmlspecialchars($publication['featured_image']); ?>" alt="<?php echo htmlspecialchars($publication['title']); ?>" style="width: 100%; border-radius: 8px;">
            </div>
            <?php endif; ?>

            <?php if ($publication['excerpt']): ?>
            <div style="font-size: 1.2rem; color: #4a5568; font-style: italic; margin-bottom: 2rem; padding: 1rem; background: #f7fafc; border-left: 4px solid #667eea; border-radius: 4px;">
                <?php echo nl2br(htmlspecialchars($publication['excerpt'])); ?>
            </div>
            <?php endif; ?>

            <div class="publication-body">
                <?php echo nl2br(htmlspecialchars($publication['content'])); ?>
            </div>

            <?php if (!empty($images)): ?>
            <div class="publication-images">
                <h3 style="margin-bottom: 1rem; color: #2d3748;">Additional Images</h3>
                <div class="images-grid">
                    <?php foreach ($images as $image): ?>
                    <img src="<?php echo htmlspecialchars($image['image_path']); ?>" alt="Publication Image" class="publication-image" onclick="openImageModal('<?php echo htmlspecialchars($image['image_path']); ?>')">
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($publication['attachment_path']): ?>
            <div class="attachment-section">
                <h4 style="margin-bottom: 1rem; color: #2d3748;"><i class="fas fa-paperclip"></i> Document Attachment</h4>
                <p style="color: #718096; margin-bottom: 1rem;">Download the attached document for additional information.</p>
                <a href="<?php echo htmlspecialchars($publication['attachment_path']); ?>" class="attachment-link" target="_blank">
                    <i class="fas fa-download"></i>
                    Download Document
                </a>
            </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($related)): ?>
        <div class="related-section">
            <h3 style="text-align: center; margin-bottom: 1.5rem; color: #2d3748;">Related Publications</h3>
            <div class="related-grid">
                <?php foreach ($related as $rel): ?>
                <div class="related-card" onclick="location.href='publication-detail.php?id=<?php echo $rel['id']; ?>'">
                    <?php if ($rel['featured_image']): ?>
                    <img src="<?php echo htmlspecialchars($rel['featured_image']); ?>" alt="<?php echo htmlspecialchars($rel['title']); ?>" class="related-image">
                    <?php else: ?>
                    <div class="related-image" style="display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                        <i class="fas fa-newspaper" style="font-size: 2rem;"></i>
                    </div>
                    <?php endif; ?>
                    
                    <div class="related-content">
                        <div class="related-title"><?php echo htmlspecialchars($rel['title']); ?></div>
                        <div class="related-date"><?php echo date('M j, Y', strtotime($rel['created_at'])); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Image Modal -->
    <div id="imageModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 10000; cursor: pointer;" onclick="closeImageModal()">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); max-width: 90%; max-height: 90%;">
            <img id="modalImage" style="max-width: 100%; max-height: 100%; border-radius: 8px;">
        </div>
        <button onclick="closeImageModal()" style="position: absolute; top: 2rem; right: 2rem; background: rgba(255,255,255,0.2); border: none; color: white; font-size: 2rem; cursor: pointer; border-radius: 50%; width: 50px; height: 50px;">&times;</button>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
    function openImageModal(imageSrc) {
        document.getElementById('modalImage').src = imageSrc;
        document.getElementById('imageModal').style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    function closeImageModal() {
        document.getElementById('imageModal').style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    </script>
</body>
</html>