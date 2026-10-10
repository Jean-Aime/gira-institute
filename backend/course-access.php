<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$course_id = isset($_GET['id']) ? $_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

// Get course details
$query = "SELECT * FROM courses WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: courses.php');
    exit();
}

// Check enrollment and access
$query = "SELECT e.*, o.status as payment_status 
          FROM enrollments e 
          LEFT JOIN orders o ON e.order_id = o.id 
          WHERE e.course_id = ? AND e.user_id = ?";
$stmt = $conn->prepare($query);
$stmt->execute([$course_id, $user_id]);
$enrollment = $stmt->fetch(PDO::FETCH_ASSOC);

$has_access = false;
$message = '';

if (!$enrollment) {
    $message = 'You are not enrolled in this course. Please enroll first.';
} elseif ($enrollment['payment_status'] !== 'completed') {
    $message = 'Your payment is still pending. Please complete payment or wait for approval.';
} elseif (!$enrollment['access_granted']) {
    $message = 'Your enrollment is under review. Access will be granted once approved by admin.';
} else {
    $has_access = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['title']); ?> - Course Access</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main style="padding: 2rem 0;">
        <div class="container">
            <div class="card" style="max-width: 800px; margin: 0 auto;">
                <h1 style="color: var(--primary-blue); margin-bottom: 1rem;">
                    <?php echo htmlspecialchars($course['title']); ?>
                </h1>
                
                <?php if (!$has_access): ?>
                    <div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 1rem; border-radius: 8px; margin-bottom: 2rem;">
                        <h3 style="color: #856404; margin-bottom: 0.5rem;">Access Restricted</h3>
                        <p style="color: #856404; margin-bottom: 0;"><?php echo $message; ?></p>
                    </div>
                    
                    <?php if (!$enrollment): ?>
                        <div style="text-align: center;">
                            <a href="course-detail.php?id=<?php echo $course_id; ?>" class="btn btn-primary">
                                Enroll in Course
                            </a>
                        </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 1rem; border-radius: 8px; margin-bottom: 2rem;">
                        <h3 style="color: #155724; margin-bottom: 0.5rem;">✅ Access Granted</h3>
                        <p style="color: #155724; margin-bottom: 0;">You have full access to this course material.</p>
                    </div>
                    
                    <?php if ($course['file_path']): ?>
                        <div style="text-align: center; margin-bottom: 2rem;">
                            <a href="<?php echo htmlspecialchars($course['file_path']); ?>" 
                               target="_blank" 
                               class="btn btn-primary" 
                               style="font-size: 1.1rem; padding: 1rem 2rem;">
                                📄 Open Course Material (PDF)
                            </a>
                        </div>
                        
                        <div style="background: var(--bg-secondary); padding: 1.5rem; border-radius: 12px;">
                            <h3 style="color: var(--primary-blue); margin-bottom: 1rem;">Course Information</h3>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                                <div>
                                    <strong>Duration:</strong> <?php echo htmlspecialchars($course['duration']); ?>
                                </div>
                                <div>
                                    <strong>Level:</strong> <?php echo ucfirst($course['course_level']); ?>
                                </div>
                                <div>
                                    <strong>Mode:</strong> <?php echo ucfirst($course['delivery_mode']); ?>
                                </div>
                            </div>
                            
                            <?php if ($course['description']): ?>
                                <div style="margin-top: 1rem;">
                                    <strong>Description:</strong>
                                    <p style="margin-top: 0.5rem;"><?php echo htmlspecialchars($course['description']); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 1rem; border-radius: 8px;">
                            <p style="color: #721c24; margin-bottom: 0;">Course material is not yet available. Please check back later.</p>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                
                <div style="text-align: center; margin-top: 2rem;">
                    <a href="student/dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                </div>
            </div>
        </div>
    </main>
</body>
</html>