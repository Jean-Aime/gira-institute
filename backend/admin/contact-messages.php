<?php
require_once '../includes/session.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
checkAdmin();
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Create table if it doesn't exist
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        subject VARCHAR(500) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) {
    // Table creation failed, continue anyway
}

// Handle status updates
if ($_POST && isset($_POST['update_status'])) {
    $message_id = $_POST['message_id'];
    $status = $_POST['status'];
    $stmt = $conn->prepare("UPDATE contact_messages SET status = ? WHERE id = ?");
    $stmt->execute([$status, $message_id]);
    $success = "Message status updated successfully!";
}

// Handle delete
if ($_POST && isset($_POST['delete_message'])) {
    $message_id = $_POST['message_id'];
    $stmt = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
    $stmt->execute([$message_id]);
    $success = "Message deleted successfully!";
}

// Get messages with filters
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$query = "SELECT * FROM contact_messages WHERE 1=1";
$params = [];

if ($status_filter) {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}

if ($search) {
    $query .= " AND (name LIKE ? OR email LIKE ? OR subject LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats = [];
$stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM contact_messages GROUP BY status");
$stmt->execute();
$status_counts = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($status_counts as $stat) {
    $stats[$stat['status']] = $stat['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="admin-header">
            <h1 class="admin-title">Contact Messages</h1>
        </div>

        <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Statistics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
            <div class="stat-card">
                <h3>Total Messages</h3>
                <div class="stat-number"><?php echo array_sum($stats); ?></div>
            </div>
            <div class="stat-card stat-warning">
                <h3>Unread</h3>
                <div class="stat-number"><?php echo $stats['unread'] ?? 0; ?></div>
            </div>
            <div class="stat-card stat-info">
                <h3>Read</h3>
                <div class="stat-number"><?php echo $stats['read'] ?? 0; ?></div>
            </div>
            <div class="stat-card stat-success">
                <h3>Replied</h3>
                <div class="stat-number"><?php echo $stats['replied'] ?? 0; ?></div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card" style="margin-bottom: 2rem;">
            <form method="GET" style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 1rem; align-items: end;">
                <div class="form-group" style="margin: 0;">
                    <label>Search Messages</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name, email, or subject...">
                </div>
                <div class="form-group" style="margin: 0;">
                    <label>Status</label>
                    <select name="status">
                        <option value="">All Status</option>
                        <option value="unread" <?php echo $status_filter === 'unread' ? 'selected' : ''; ?>>Unread</option>
                        <option value="read" <?php echo $status_filter === 'read' ? 'selected' : ''; ?>>Read</option>
                        <option value="replied" <?php echo $status_filter === 'replied' ? 'selected' : ''; ?>>Replied</option>
                    </select>
                </div>
                <button type="submit" class="btn">Filter</button>
            </form>
        </div>

        <!-- Messages List -->
        <div class="card">
            <?php if (empty($messages)): ?>
            <div style="text-align: center; padding: 3rem;">
                <i class="fas fa-inbox" style="font-size: 3rem; color: #ccc; margin-bottom: 1rem;"></i>
                <h3>No messages found</h3>
                <p>No contact messages match your current filters.</p>
            </div>
            <?php else: ?>
            
            <!-- Desktop View -->
            <div class="desktop-table">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($messages as $msg): ?>
                        <tr style="<?php echo $msg['status'] === 'unread' ? 'background: #fef3cd;' : ''; ?>">
                            <td><?php echo htmlspecialchars($msg['name']); ?></td>
                            <td><?php echo htmlspecialchars($msg['email']); ?></td>
                            <td><?php echo htmlspecialchars(substr($msg['subject'], 0, 50)) . (strlen($msg['subject']) > 50 ? '...' : ''); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $msg['status']; ?>">
                                    <?php echo ucfirst($msg['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M j, Y g:i A', strtotime($msg['created_at'])); ?></td>
                            <td>
                                <button onclick="viewMessage(<?php echo htmlspecialchars(json_encode($msg)); ?>)" class="btn btn-sm btn-outline">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this message?')">
                                    <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                    <button type="submit" name="delete_message" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile View -->
            <div class="mobile-cards" style="display: none;">
                <?php foreach ($messages as $msg): ?>
                <div class="mobile-card" style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem; margin-bottom: 1rem; <?php echo $msg['status'] === 'unread' ? 'background: #fef3cd;' : ''; ?>">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                        <div>
                            <h4 style="margin: 0 0 0.5rem 0;"><?php echo htmlspecialchars($msg['name']); ?></h4>
                            <p style="margin: 0; color: #666; font-size: 0.9rem;"><?php echo htmlspecialchars($msg['email']); ?></p>
                        </div>
                        <span class="status-badge status-<?php echo $msg['status']; ?>">
                            <?php echo ucfirst($msg['status']); ?>
                        </span>
                    </div>
                    <p style="margin-bottom: 1rem; font-weight: 600;"><?php echo htmlspecialchars($msg['subject']); ?></p>
                    <p style="margin-bottom: 1rem; color: #666; font-size: 0.9rem;"><?php echo date('M j, Y g:i A', strtotime($msg['created_at'])); ?></p>
                    <div style="display: flex; gap: 0.5rem;">
                        <button onclick="viewMessage(<?php echo htmlspecialchars(json_encode($msg)); ?>)" class="btn btn-sm btn-outline">
                            <i class="fas fa-eye"></i> View
                        </button>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this message?')">
                            <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                            <button type="submit" name="delete_message" class="btn btn-sm btn-danger">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- View Message Modal -->
    <div id="messageModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; overflow-y: auto;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; border-radius: 16px; width: 90%; max-width: 600px; max-height: 90vh; overflow-y: auto;">
            <div style="padding: 2rem; border-bottom: 1px solid #e2e8f0;">
                <h3 id="modalSubject" style="margin: 0;"></h3>
                <button onclick="closeModal()" style="position: absolute; top: 1rem; right: 1rem; background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <div style="padding: 2rem;">
                <div style="margin-bottom: 1rem;">
                    <strong>From:</strong> <span id="modalName"></span> (<span id="modalEmail"></span>)
                </div>
                <div style="margin-bottom: 1rem;">
                    <strong>Date:</strong> <span id="modalDate"></span>
                </div>
                <div style="margin-bottom: 2rem;">
                    <strong>Message:</strong>
                    <div id="modalMessage" style="background: #f8fafc; padding: 1rem; border-radius: 8px; margin-top: 0.5rem; white-space: pre-wrap;"></div>
                </div>
                <form method="POST" style="display: flex; gap: 1rem; align-items: center;">
                    <input type="hidden" name="message_id" id="modalMessageId">
                    <select name="status" class="form-control" style="flex: 1;">
                        <option value="unread">Unread</option>
                        <option value="read">Read</option>
                        <option value="replied">Replied</option>
                    </select>
                    <button type="submit" name="update_status" class="btn">Update Status</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function viewMessage(message) {
            document.getElementById('modalSubject').textContent = message.subject;
            document.getElementById('modalName').textContent = message.name;
            document.getElementById('modalEmail').textContent = message.email;
            document.getElementById('modalDate').textContent = new Date(message.created_at).toLocaleString();
            document.getElementById('modalMessage').textContent = message.message;
            document.getElementById('modalMessageId').value = message.id;
            document.querySelector('select[name="status"]').value = message.status;
            document.getElementById('messageModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('messageModal').style.display = 'none';
        }
        
        // Responsive toggle
        function toggleView() {
            const mobileCards = document.querySelector('.mobile-cards');
            const desktopTable = document.querySelector('.desktop-table');
            
            if (window.innerWidth <= 768) {
                mobileCards.style.display = 'block';
                desktopTable.style.display = 'none';
            } else {
                mobileCards.style.display = 'none';
                desktopTable.style.display = 'block';
            }
        }
        
        toggleView();
        window.addEventListener('resize', toggleView);
        
        // Close modal when clicking outside
        document.getElementById('messageModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>