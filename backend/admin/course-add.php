<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
require_once '../includes/manager_permissions.php';
checkAdminOrManager();
requirePermission('manage_courses');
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
    $title = $_POST['title'];
    $description = $_POST['description'];
    $detailed_description = $_POST['detailed_description'];
    $category_id = $_POST['category_id'];
    $price = $_POST['price'];
    $duration = $_POST['duration'];
    $course_level = $_POST['course_level'];
    $delivery_mode = $_POST['delivery_mode'];
    $prerequisites = $_POST['prerequisites'];
    $target_audience = $_POST['target_audience'];
    $max_students = $_POST['max_students'] ?: null;
    
    // Handle learning objectives
    $objectives = array_filter(array_map('trim', explode("\n", $_POST['learning_objectives'])));
    $learning_objectives = json_encode($objectives);
    
    // Handle image upload
    $image_url = null;
    if (isset($_FILES['course_image']) && $_FILES['course_image']['error'] == 0) {
        $upload_dir = '../uploads/courses/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['course_image']['name'], PATHINFO_EXTENSION);
        $filename = 'course_' . time() . '_' . uniqid() . '.' . $file_extension;
        $upload_path = $upload_dir . $filename;
        
        if (move_uploaded_file($_FILES['course_image']['tmp_name'], $upload_path)) {
            $image_url = 'uploads/courses/' . $filename;
        }
    }
    
    try {
        $query = "INSERT INTO courses (title, description, detailed_description, category_id, price, duration, 
                  course_level, delivery_mode, prerequisites, target_audience, max_students, learning_objectives, 
                  image_url, created_by, is_active) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";
        
        $stmt = $conn->prepare($query);
        $result = $stmt->execute([
            $title, $description, $detailed_description, $category_id, $price, $duration,
            $course_level, $delivery_mode, $prerequisites, $target_audience, $max_students,
            $learning_objectives, $image_url, $_SESSION['user_id']
        ]);
        
        if ($result) {
            $course_id = $conn->lastInsertId();
            $success = "Course created successfully!";
            header("refresh:2;url=course-builder-advanced.php?id=$course_id");
        } else {
            $error = "Failed to create course.";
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
    <title>Add New Course - GIRA Learning</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 style="color: #1c1d1f;">Add New Course</h1>
                <a href="courses.php" class="btn btn-outline">← Back to Courses</a>
            </div>
            
            <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="card">
                <form method="POST" enctype="multipart/form-data">
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
                        <!-- Main Course Info -->
                        <div>
                            <div class="form-group">
                                <label for="title">Course Title *</label>
                                <input type="text" id="title" name="title" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Short Description *</label>
                                <textarea id="description" name="description" class="form-control" rows="3" required placeholder="Brief description for course cards"></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="detailed_description">Detailed Description</label>
                                <textarea id="detailed_description" name="detailed_description" class="form-control" rows="6" placeholder="Comprehensive course description"></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="learning_objectives">Learning Objectives (one per line)</label>
                                <textarea id="learning_objectives" name="learning_objectives" class="form-control" rows="5" placeholder="What students will learn&#10;Key skills they'll gain&#10;Outcomes they can expect"></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="prerequisites">Prerequisites</label>
                                <textarea id="prerequisites" name="prerequisites" class="form-control" rows="3" placeholder="What students need to know before taking this course"></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="target_audience">Target Audience</label>
                                <textarea id="target_audience" name="target_audience" class="form-control" rows="3" placeholder="Who this course is designed for"></textarea>
                            </div>
                        </div>
                        
                        <!-- Course Settings -->
                        <div>
                            <div class="form-group">
                                <label for="course_image">Course Image</label>
                                <input type="file" id="course_image" name="course_image" class="form-control" accept="image/*">
                            </div>
                            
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
                                <label for="price">Price (RWF) *</label>
                                <input type="number" id="price" name="price" class="form-control" min="0" step="1000" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="duration">Duration *</label>
                                <input type="text" id="duration" name="duration" class="form-control" required placeholder="e.g., 4 weeks, 20 hours">
                            </div>
                            
                            <div class="form-group">
                                <label for="course_level">Course Level *</label>
                                <select id="course_level" name="course_level" class="form-control" required>
                                    <option value="">Select Level</option>
                                    <option value="beginner">Beginner</option>
                                    <option value="intermediate">Intermediate</option>
                                    <option value="advanced">Advanced</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="delivery_mode">Delivery Mode *</label>
                                <select id="delivery_mode" name="delivery_mode" class="form-control" required>
                                    <option value="">Select Mode</option>
                                    <option value="online">Online</option>
                                    <option value="in-person">In-Person</option>
                                    <option value="hybrid">Hybrid</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="max_students">Max Students (optional)</label>
                                <input type="number" id="max_students" name="max_students" class="form-control" min="1">
                            </div>
                        </div>
                    </div>
                    
                    <div style="border-top: 1px solid #d1d7dc; padding-top: 2rem; margin-top: 2rem;">
                        <button type="submit" class="btn" style="padding: 1rem 2rem;">Create Course</button>
                        <a href="courses.php" class="btn btn-outline" style="margin-left: 1rem;">Cancel</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>