<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

require_once __DIR__ . '/../includes/csrf.php';
gira_csrf_require(true);

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get admin user
$query = "SELECT id, full_name, username FROM users WHERE user_type = 'admin' OR role = 'admin' LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute();
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    // Create conversation with user ID 1 (assuming admin)
    $admin_id = 1;
} else {
    $admin_id = $admin['id'];
}
$student_id = $_SESSION['user_id'];

// Get or create user record
$query = "SELECT id FROM users WHERE id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$student_id]);
if (!$stmt->fetch()) {
    // Create user record if missing
    $query = "INSERT INTO users (id, username, user_type, full_name) VALUES (?, ?, 'client', ?)";
    $stmt = $db->prepare($query);
    $stmt->execute([$student_id, $_SESSION['username'] ?? 'student', $_SESSION['full_name'] ?? 'Student']);
}

// Handle message sending
if ($_POST && isset($_POST['message'])) {
    $message = trim($_POST['message']);
    if (!empty($message)) {
        // Ensure admin exists
        $query = "SELECT id FROM users WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$admin_id]);
        if (!$stmt->fetch()) {
            $query = "INSERT INTO users (id, username, user_type, full_name) VALUES (?, 'admin', 'admin', 'Administrator')";
            $stmt = $db->prepare($query);
            $stmt->execute([$admin_id]);
        }
        
        // Insert message
        $query = "INSERT INTO chat_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([$student_id, $admin_id, $message]);
        
        $message_id = $db->lastInsertId();
        
        // Update or create conversation
        $query = "INSERT INTO chat_conversations (student_id, admin_id, last_message_id) 
                  VALUES (?, ?, ?) 
                  ON DUPLICATE KEY UPDATE last_message_id = ?, updated_at = NOW()";
        $stmt = $db->prepare($query);
        $stmt->execute([$student_id, $admin_id, $message_id, $message_id]);
        
        header('Location: chat.php');
        exit();
    }
}

// Get messages
$query = "SELECT cm.*, u.full_name as sender_name 
          FROM chat_messages cm 
          JOIN users u ON cm.sender_id = u.id 
          WHERE (cm.sender_id = ? AND cm.receiver_id = ?) OR (cm.sender_id = ? AND cm.receiver_id = ?)
          ORDER BY cm.created_at ASC";
$stmt = $db->prepare($query);
$stmt->execute([$student_id, $admin_id, $admin_id, $student_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mark messages as read
$query = "UPDATE chat_messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$student_id, $admin_id]);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Chat with Admin - GIRA</title>
    <link rel="stylesheet" href="../assets/css/student-portal-pro.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3>Student Portal</h3>
                <p><?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Student'); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard-pro.php">📊 Dashboard</a></li>
                <li><a href="my-courses-pro.php">📚 My Courses</a></li>
                <li><a href="my-services-pro.php">🛠️ My Services</a></li>
                <li><a href="certificates-pro.php">🏆 Certificates</a></li>
                <li><a href="orders-pro.php">📋 Orders</a></li>
                <li><a href="shared-resources.php">📁 Shared Resources</a></li>
                <li><a href="chat.php" class="active">💬 Chat with Admin</a></li>
                <li><a href="profile-pro.php">👤 Profile</a></li>
                <li><a href="../courses.php">🔍 Browse Courses</a></li>
                <li><a href="../logout.php">🚪 Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="chat-header">
                <h1>💬 Chat with Admin</h1>
                <p>Get instant support and guidance from our team</p>
            </div>

            <div class="chat-wrapper">
                <div class="chat-container" id="chatContainer">
                    <?php if (empty($messages)): ?>
                        <div class="chat-empty">
                            <div class="empty-icon">💬</div>
                            <h3>Start a conversation</h3>
                            <p>Send your first message to get help from our admin team</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $message): ?>
                            <div class="message <?php echo $message['sender_id'] == $student_id ? 'sent' : 'received'; ?>">
                                <div class="message-bubble">
                                    <div class="message-content">
                                        <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                                    </div>
                                    <div class="message-time">
                                        <?php echo date('M j, g:i A', strtotime($message['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <form method="POST" class="chat-input-form">
                    <div class="chat-input-wrapper">
                        <textarea name="message" class="chat-input" placeholder="Type your message..." rows="1" required></textarea>
                        <button type="submit" class="chat-send-btn">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                                <path d="M2 21L23 12L2 3V10L17 12L2 14V21Z" fill="currentColor"/>
                            </svg>
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <script>
        // Auto-scroll to bottom
        const chatContainer = document.getElementById('chatContainer');
        if (chatContainer) {
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }
        
        // Auto-resize textarea
        const textarea = document.querySelector('.chat-input');
        if (textarea) {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 120) + 'px';
            });
        }
        
        // Check for new messages every 3 seconds
        setInterval(() => {
            fetch('../api/chat_check.php')
                .then(response => response.json())
                .then(data => {
                    if (data.new_messages > 0) {
                        location.reload();
                    }
                })
                .catch(error => console.log('Chat check error:', error));
        }, 3000);
    </script>

    <style>
        .chat-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
        }
        
        .chat-header h1 {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .chat-header p {
            opacity: 0.9;
            margin: 0;
        }
        
        .chat-wrapper {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .chat-container {
            height: 500px;
            overflow-y: auto;
            padding: 1.5rem;
            background: #f8fafc;
        }
        
        .chat-empty {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            text-align: center;
            color: #64748b;
        }
        
        .empty-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .message {
            margin-bottom: 1rem;
            display: flex;
        }
        
        .message.sent {
            justify-content: flex-end;
        }
        
        .message.received {
            justify-content: flex-start;
        }
        
        .message-bubble {
            max-width: 70%;
            min-width: 100px;
        }
        
        .sent .message-bubble {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 18px 18px 4px 18px;
        }
        
        .received .message-bubble {
            background: white;
            color: #1e293b;
            border-radius: 18px 18px 18px 4px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .message-content {
            padding: 12px 16px 8px 16px;
            line-height: 1.4;
        }
        
        .message-time {
            padding: 0 16px 8px 16px;
            font-size: 0.75rem;
            opacity: 0.7;
        }
        
        .chat-input-form {
            padding: 1.5rem;
            background: white;
            border-top: 1px solid #e2e8f0;
        }
        
        .chat-input-wrapper {
            display: flex;
            align-items: flex-end;
            gap: 12px;
        }
        
        .chat-input {
            flex: 1;
            border: 2px solid #e2e8f0;
            border-radius: 24px;
            padding: 12px 20px;
            font-family: inherit;
            font-size: 14px;
            resize: none;
            outline: none;
            transition: border-color 0.2s;
            min-height: 44px;
            max-height: 120px;
        }
        
        .chat-input:focus {
            border-color: #667eea;
        }
        
        .chat-send-btn {
            width: 44px;
            height: 44px;
            border: none;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .chat-send-btn:hover {
            transform: scale(1.05);
        }
        
        .chat-send-btn:active {
            transform: scale(0.95);
        }
        
        /* Custom scrollbar */
        .chat-container::-webkit-scrollbar {
            width: 6px;
        }
        
        .chat-container::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        
        .chat-container::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }
        
        .chat-container::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</body>
</html>