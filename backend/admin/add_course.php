<?php
/**
 * Legacy: create a course from the admin dashboard form.
 *
 * Kept for rollback only — the React screen at /admin/courses posts to
 * api/admin/courses.php. The file had been mangled by an earlier automated
 * edit (stray `<?php` tokens mid-statement, repeated auth guards) and fataled
 * on every request; this is the original behaviour, repaired.
 */

require_once '../includes/session.php';
gira_csrf_require(true);
checkAdmin();

require_once '../config/database.php';
require_once '../classes/Course.php';

$database = new Database();
$db = $database->getConnection();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course = new Course($db);
    $course->title = trim((string)($_POST['title'] ?? ''));
    $course->description = trim((string)($_POST['description'] ?? ''));
    $course->instructor_id = (int)($_POST['instructor_id'] ?? 0);
    $course->price = (float)($_POST['price'] ?? 0);
    $course->image = '';

    if ($course->title === '' || $course->description === '' || $course->instructor_id <= 0) {
        $message = 'Title, description and instructor are required.';
    } else {
        // Same allowlist the JSON API uses for course images.
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!empty($_FILES['image']['name']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $targetDir = '../uploads/courses/';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            if (!in_array($ext, $allowed, true) || @getimagesize($_FILES['image']['tmp_name']) === false) {
                $message = 'The course image must be a JPG, PNG, WEBP or GIF file.';
            } else {
                $filename = bin2hex(random_bytes(8)) . '.' . $ext;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $targetDir . $filename)) {
                    $course->image = 'uploads/courses/' . $filename;
                } else {
                    $message = 'The image could not be saved.';
                }
            }
        }

        if ($message === '' && $course->create()) {
            header('Location: index.php');
            exit();
        }
        if ($message === '') {
            $message = 'Failed to create course.';
        }
    }
}

$instructors = $db->query("SELECT id, username FROM users WHERE role IN ('instructor', 'admin') ORDER BY username");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Course - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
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

            <?php if ($message !== ''): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <?php echo gira_csrf_field(); ?>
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
                        <?php while ($instructor = $instructors->fetch(PDO::FETCH_ASSOC)): ?>
                            <option value="<?php echo (int)$instructor['id']; ?>"><?php echo htmlspecialchars($instructor['username'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endwhile; ?>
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
