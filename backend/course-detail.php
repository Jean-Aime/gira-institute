<?php
session_start();
require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$course_id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get course details
$query = "SELECT c.*, sc.name as category_name FROM courses c 
          LEFT JOIN service_categories sc ON c.category_id = sc.id 
          WHERE c.id = ? AND c.is_active = 1";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: courses.php');
    exit();
}

// Check if user is enrolled
$is_enrolled = false;
if (isset($_SESSION['user_id'])) {
    $query = "SELECT id FROM enrollments WHERE user_id = ? AND course_id = ? AND status = 'active'";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id'], $course_id]);
    $is_enrolled = $stmt->fetch() ? true : false;
}

// Get course chapters and lessons
$query = "SELECT c.*, COUNT(l.id) as lesson_count FROM course_chapters c
          LEFT JOIN course_lessons l ON c.id = l.chapter_id
          WHERE c.course_id = ? AND c.is_active = 1
          GROUP BY c.id ORDER BY c.display_order, c.chapter_number";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$chapters = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['title']); ?> - GIRA E-Learning</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="course-detail-main">
        <div class="container">
            <div class="course-detail-grid">
                <!-- Course Content -->
                <div>
                    <div class="card">
                        <?php if ($course['image_url']): ?>
                        <img src="<?php echo htmlspecialchars($course['image_url']); ?>" alt="<?php echo htmlspecialchars($course['title']); ?>" class="course-detail-image">
                        <?php endif; ?>
                        
                        <div class="course-detail-category">
                            <?php echo htmlspecialchars($course['category_name']); ?>
                        </div>
                        
                        <h1 class="course-detail-title"><?php echo htmlspecialchars($course['title']); ?></h1>
                        
                        <p class="course-detail-description">
                            <?php echo htmlspecialchars($course['description']); ?>
                        </p>
                        
                        <?php if ($course['detailed_description']): ?>
                        <div class="course-detail-section">
                            <h3>Course Description</h3>
                            <p style="line-height: 1.8;"><?php echo nl2br(htmlspecialchars($course['detailed_description'])); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($course['learning_objectives']): ?>
                        <div class="course-detail-section">
                            <h3>Learning Objectives</h3>
                            <ul class="course-detail-objectives">
                                <?php 
                                $objectives = json_decode($course['learning_objectives'], true);
                                if ($objectives) {
                                    foreach ($objectives as $objective) {
                                        echo '<li>' . htmlspecialchars($objective) . '</li>';
                                    }
                                }
                                ?>
                            </ul>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($course['prerequisites']): ?>
                        <div class="course-detail-section">
                            <h3>Prerequisites</h3>
                            <p><?php echo nl2br(htmlspecialchars($course['prerequisites'])); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($course['target_audience']): ?>
                        <div class="course-detail-section">
                            <h3>Target Audience</h3>
                            <p><?php echo nl2br(htmlspecialchars($course['target_audience'])); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Course Curriculum -->
                    <?php if (!empty($chapters)): ?>
                    <div class="card">
                        <h3 class="course-curriculum">Course Curriculum</h3>
                        <?php foreach ($chapters as $chapter): ?>
                        <div class="chapter-item">
                            <h4 class="chapter-title">
                                Chapter <?php echo $chapter['chapter_number']; ?>: <?php echo htmlspecialchars($chapter['title']); ?>
                            </h4>
                            <p class="chapter-description"><?php echo htmlspecialchars($chapter['description'] ?? ''); ?></p>
                            <small class="chapter-lessons"><?php echo $chapter['lesson_count']; ?> lessons</small>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Sidebar -->
                <div>
                    <div class="card course-sidebar">
                        <div class="course-price-section">
                            <div class="course-price-amount">
                                RWF <?php echo number_format($course['price']); ?>
                            </div>
                            
                            <?php if ($is_enrolled): ?>
                            <a href="course-learning-pro.php?id=<?php echo $course['id']; ?>" class="btn btn-success course-enroll-button">
                                Continue Learning
                            </a>
                            <?php elseif (isset($_SESSION['user_id'])): ?>
                            <a href="checkout.php?course_id=<?php echo $course['id']; ?>" class="btn course-enroll-button">
                                Enroll Now
                            </a>
                            <?php else: ?>
                            <a href="login.php" class="btn course-enroll-button">
                                Login to Enroll
                            </a>
                            <?php endif; ?>
                        </div>
                        
                        <div class="course-details-list">
                            <div class="course-detail-item">
                                <span>Duration:</span>
                                <strong><?php echo htmlspecialchars($course['duration']); ?></strong>
                            </div>
                            <div class="course-detail-item">
                                <span>Level:</span>
                                <strong><?php echo ucfirst(htmlspecialchars($course['course_level'])); ?></strong>
                            </div>
                            <div class="course-detail-item">
                                <span>Delivery:</span>
                                <strong><?php echo ucfirst(htmlspecialchars($course['delivery_mode'])); ?></strong>
                            </div>
                            <?php if ($course['max_students']): ?>
                            <div class="course-detail-item">
                                <span>Max Students:</span>
                                <strong><?php echo $course['max_students']; ?></strong>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
