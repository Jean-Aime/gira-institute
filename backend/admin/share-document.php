<?php
/**
 * Legacy: an admin shares a document or video with one student.
 *
 * This screen was written against `shared_documents`, a table the live schema
 * does not have — opening it fataled on the very first query. The deployed
 * model is the 1:1 `shared_resources` table (admin_id, student_id, title,
 * description, resource_type, file_path, file_name, is_read), which is also
 * what student/resources.php and the React resource screens use, so the page
 * now writes and reads that. The React equivalent is /admin/resources.
 *
 * Rewritten because the file had also been mangled by an old automated edit:
 * `<?php echo` had been split into separate PHP/HTML fragments, so the page
 * printed PHP source instead of the values.
 */
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
checkAdmin();

$database = new Database();
$db = $database->getConnection();

$message = '';

$stmt = $db->prepare("SELECT id, full_name, email FROM users WHERE role = 'student' AND is_active = 1 ORDER BY full_name");
$stmt->execute();
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $title = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));

    $studentOk = false;
    foreach ($students as $student) {
        if ((int)$student['id'] === $student_id) {
            $studentOk = true;
            break;
        }
    }

    if (!$studentOk || $title === '') {
        $message = '<div class="alert alert-danger">Choose a student and give the document a title.</div>';
    } elseif (!isset($_FILES['document']) || $_FILES['document']['error'] !== 0) {
        $message = '<div class="alert alert-danger">Select a file to share.</div>';
    } else {
        $file = $_FILES['document'];
        $allowed_types = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'mp4', 'avi', 'mov', 'jpg', 'jpeg', 'png'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($file_ext, $allowed_types, true)) {
            $message = '<div class="alert alert-danger">Invalid file type. Allowed: PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, TXT, MP4, AVI, MOV, JPG, PNG</div>';
        } elseif ($file['size'] > 50 * 1024 * 1024) {
            $message = '<div class="alert alert-danger">That file is larger than 50 MB.</div>';
        } else {
            $upload_dir = __DIR__ . '/../uploads/resources/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $stored_name = 'admin_resource_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_ext;

            if (move_uploaded_file($file['tmp_name'], $upload_dir . $stored_name)) {
                $resource_type = in_array($file_ext, ['mp4', 'avi', 'mov'], true) ? 'video' : 'document';
                $relative_path = 'uploads/resources/' . $stored_name;

                try {
                    $stmt = $db->prepare("
                        INSERT INTO shared_resources (admin_id, student_id, title, description, resource_type, file_path, file_name)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $_SESSION['user_id'],
                        $student_id,
                        $title,
                        $description,
                        $resource_type,
                        $relative_path,
                        basename($file['name']),
                    ]);

                    // Give the student a chat notification, using the columns
                    // chat_messages actually has.
                    $stmt = $db->prepare("
                        INSERT INTO chat_messages (sender_id, receiver_id, message, attachment_path, attachment_name)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $_SESSION['user_id'],
                        $student_id,
                        'Document shared: ' . $title,
                        $relative_path,
                        basename($file['name']),
                    ]);

                    $message = '<div class="alert alert-success">Document shared successfully.</div>';
                } catch (PDOException $e) {
                    error_log('share-document insert failed: ' . $e->getMessage());
                    @unlink($upload_dir . $stored_name);
                    $message = '<div class="alert alert-danger">The document could not be saved. Please try again.</div>';
                }
            } else {
                $message = '<div class="alert alert-danger">Failed to upload file.</div>';
            }
        }
    }
}

$stmt = $db->prepare("
    SELECT sr.*, u.full_name AS student_name, u.email AS student_email
    FROM shared_resources sr
    JOIN users u ON u.id = sr.student_id
    WHERE sr.admin_id IS NOT NULL
    ORDER BY sr.created_at DESC
    LIMIT 100
");
$stmt->execute();
$shared_docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Share Documents - GIRA Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
<?php include __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <div class="main-content">
            <div class="admin-header">
                <h1>Share Documents &amp; Videos</h1>
            </div>

            <?php echo $message; ?>

            <div class="card">
                <div class="card-content-large">
                    <h2>Share New Document/Video</h2>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(gira_csrf_token()); ?>">
                        <div class="form-group">
                            <label for="student_id">Select Student *</label>
                            <select id="student_id" name="student_id" class="form-control" required>
                                <option value="">Choose a student</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?php echo (int)$student['id']; ?>">
                                        <?php echo htmlspecialchars($student['full_name'] . ' (' . $student['email'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="title">Document Title *</label>
                            <input type="text" id="title" name="title" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                        </div>

                        <div class="form-group">
                            <label for="document">Select File *</label>
                            <input type="file" id="document" name="document" class="form-control"
                                   accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.mp4,.avi,.mov,.jpg,.jpeg,.png" required>
                            <small>Allowed: PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, TXT, MP4, AVI, MOV, JPG, PNG (Max 50MB)</small>
                        </div>

                        <button type="submit" class="btn btn-primary">Share Document</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-content-large">
                    <h2>Shared Documents History</h2>
                    <?php if (empty($shared_docs)): ?>
                        <p>No documents have been shared yet.</p>
                    <?php else: ?>
                    <div class="admin-table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Student</th>
                                    <th>Type</th>
                                    <th>Shared Date</th>
                                    <th>Read</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($shared_docs as $doc): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($doc['title']); ?></td>
                                        <td><?php echo htmlspecialchars($doc['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars(strtoupper((string)$doc['resource_type'])); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($doc['created_at'])); ?></td>
                                        <td>
                                            <?php if (!empty($doc['is_read'])): ?>
                                                <span class="status-badge status-completed">Yes</span>
                                            <?php else: ?>
                                                <span class="status-badge status-pending">No</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($doc['file_path'])): ?>
                                                <a href="../<?php echo htmlspecialchars($doc['file_path']); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline">View</a>
                                            <?php else: ?>
                                                <a href="<?php echo htmlspecialchars((string)$doc['external_link']); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline">Open</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
