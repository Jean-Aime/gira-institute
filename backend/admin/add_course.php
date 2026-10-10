<?php
require_once '../includes/session.php';
checkAdmin();
?>

require_once '../config/database.php';
require_once '../classes/Course.php';
require_once '../includes/session.php';

requireRole('admin');

$message = ''; <?php if($_POST) {
    $database = new Database();
    $db = $database->getConnection();
    
    $course = new Course($db);
    $course->title = $_POST['title'];
    $course->description = $_POST['description'];
    $course->instructor_id = $_POST['instructor_id'];
    $course->price = $_POST['price'];
    
    // Handle file upload
    $image_name = ''; <?php if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../uploads/";
        $image_name = time() . "_" . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $image_name; <?php if(move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $course->image = $image_name;
        }
    } <?php if($course->create()) {
        header("Location: index.php");
        exit();
    } else {
        $message = "Failed to create course.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Course - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header>
        <nav class="container">
            <div class="logo">ELearn Admin</div>
            <ul class="nav-links">
                <li><a href="index.php">Admin Dashboard</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <main class="container">
        <div class="form-container">
            <h2>Add New Course</h2>
            
            <?php
require_once '../includes/session.php';
checkAdmin();
?> <?php if($message): ?>
                <div class="alert alert-danger"><?php
require_once '../includes/session.php';
checkAdmin();
?> <?php echo $message; ?></div>
            <?php
require_once '../includes/session.php';
checkAdmin();
?> <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Course Title:</label>
                    <input type="text" id="title" name="title" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description:</label>
                    <textarea id="description" name="description" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="price">Price:</label>
                    <input type="number" id="price" name="price" step="0.01" min="0" required>
                </div>
                
                <div class="form-group">
                    <label for="instructor_id">Instructor:</label>
                    <select id="instructor_id" name="instructor_id" required>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?>

                        $database = new Database();
                        $db = $database->getConnection();
                        $instructors_query = "SELECT id, username FROM users WHERE role IN ('instructor', 'admin')";
                        $instructors_stmt = $db->prepare($instructors_query);
                        $instructors_stmt->execute(); <?php while($instructor = $instructors_stmt->fetch(PDO::FETCH_ASSOC)):
                        ?>
                            <option value="<?php
require_once '../includes/session.php';
checkAdmin();
?> <?php echo $instructor['id']; ?>"><?php
require_once '../includes/session.php';
checkAdmin();
?> <?php echo htmlspecialchars($instructor['username']); ?></option>
                        <?php
require_once '../includes/session.php';
checkAdmin();
?> <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="image">Course Image:</label>
                    <input type="file" id="image" name="image" accept="image/*">
                </div>
                
                <button type="submit" class="btn btn-primary">Create Course</button>
                <a href="index.php" class="btn" style="margin-left: 10px;">Cancel</a>
            </form>
        </div>
    </main>
</body>
</html>