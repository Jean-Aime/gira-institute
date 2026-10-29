<?php
require_once '../includes/session.php';
require_once '../config/database.php';

// Reject a stale or forged submission before anything is written.
gira_csrf_require(true);
checkAdmin();


$database = new Database();
$db = $database->getConnection();

$admin_id = $_SESSION['user_id'];
$selected_student = isset($_GET['student']) ? $_GET['student'] : null;

// Handle message sending
if ($_POST && isset($_POST['message']) && $selected_student) {
    $message = trim($_POST['message']);
    if (!empty($message)) {
        // Ensure users exist (skip validation for now)
        // Auto-create if needed in production
        
        // Insert message
        $query = "INSERT INTO chat_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([$admin_id, $selected_student, $message]);
        
        $message_id = $db->lastInsertId();
        
        // Update conversation
        $query = "INSERT INTO chat_conversations (student_id, admin_id, last_message_id) 
                  VALUES (?, ?, ?) 
                  ON DUPLICATE KEY UPDATE last_message_id = ?, updated_at = NOW()";
        $stmt = $db->prepare($query);
        $stmt->execute([$selected_student, $admin_id, $message_id, $message_id]);
        
        header('Location: chat.php?student=' . $selected_student);
        exit();
    }
}

// Get conversations
$query = "SELECT cc.*, u.full_name as student_name, u.email,
          (SELECT COUNT(*) FROM chat_messages WHERE sender_id = cc.student_id AND receiver_id = cc.admin_id AND is_read = 0) as unread_count
          FROM chat_conversations cc 
          JOIN users u ON cc.student_id = u.id 
          WHERE cc.admin_id = ? 
          ORDER BY cc.updated_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$admin_id]);
$conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get messages for selected student
$messages = [];
if ($selected_student) {
    $query = "SELECT cm.*, u.full_name as sender_name 
              FROM chat_messages cm 
              JOIN users u ON cm.sender_id = u.id 
              WHERE (cm.sender_id = ? AND cm.receiver_id = ?) OR (cm.sender_id = ? AND cm.receiver_id = ?)
              ORDER BY cm.created_at ASC";
    $stmt = $db->prepare($query);
    $stmt->execute([$admin_id, $selected_student, $selected_student, $admin_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Mark messages as read
    $query = "UPDATE chat_messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$admin_id, $selected_student]);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Chat - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<?php require_once __DIR__ . '/../includes/csrf-assets.php'; ?>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="admin-header">
                <h1 class="admin-title">💬 Student Chat Management</h1>
            </div>

            <div class="chat-admin-wrapper">
                <div class="conversations-panel">
                    <div class="panel-header">
                        <h3>Conversations</h3>
                        <span class="conversation-count"><?php echo count($conversations); ?> active</span>
                    </div>
                    
                    <div class="conversations-list">
                        <?php if (empty($conversations)): ?>
                            <div class="empty-conversations">
                                <div class="empty-icon">💬</div>
                                <p>No conversations yet</p>
                                <small>Students will appear here when they start chatting</small>
                            </div>
                        <?php else: ?>
                            <?php foreach ($conversations as $conv): ?>
                                <div class="conversation-item <?php echo $selected_student == $conv['student_id'] ? 'active' : ''; ?>" 
                                     onclick="location.href='?student=<?php echo $conv['student_id']; ?>'">
                                    <div class="conversation-avatar">
                                        <?php echo strtoupper(substr($conv['student_name'], 0, 1)); ?>
                                    </div>
                                    <div class="conversation-info">
                                        <div class="conversation-name">
                                            <?php echo htmlspecialchars($conv['student_name']); ?>
                                            <?php if ($conv['unread_count'] > 0): ?>
                                                <span class="unread-badge"><?php echo $conv['unread_count']; ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="conversation-email"><?php echo htmlspecialchars($conv['email']); ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="chat-panel">
                    <?php if ($selected_student): ?>
                        <?php $student_name = '';
                        foreach ($conversations as $conv) {
                            if ($conv['student_id'] == $selected_student) {
                                $student_name = $conv['student_name'];
                                break;
                            }
                        }
                        ?>
                        <div class="chat-header">
                            <div class="chat-user-info">
                                <div class="chat-avatar">
                                    <?php echo strtoupper(substr($student_name, 0, 1)); ?>
                                </div>
                                <div>
                                    <h3><?php echo htmlspecialchars($student_name); ?></h3>
                                    <span class="status-indicator">Online</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="chat-messages" id="chatContainer">
                            <?php if (empty($messages)): ?>
                                <div class="chat-empty">
                                    <div class="empty-icon">💬</div>
                                    <p>No messages yet</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($messages as $message): ?>
                                    <div class="message <?php echo $message['sender_id'] == $admin_id ? 'sent' : 'received'; ?>">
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
                    <?php else: ?>
                        <div class="chat-placeholder">
                            <div class="placeholder-icon">💬</div>
                            <h3>Select a conversation</h3>
                            <p>Choose a student from the left panel to start chatting</p>
                        </div>
                    <?php endif; ?>
                </div>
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
        <?php if ($selected_student): ?>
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
        <?php endif; ?>
    </script>

    <style>
        .chat-admin-wrapper {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 0;
            height: calc(100vh - 200px);
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .conversations-panel {
            border-right: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        
        .panel-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            background: white;
        }
        
        .panel-header h3 {
            margin: 0 0 0.25rem 0;
            font-size: 1.125rem;
            font-weight: 600;
            color: #1e293b;
        }
        
        .conversation-count {
            font-size: 0.875rem;
            color: #64748b;
        }
        
        .conversations-list {
            height: calc(100% - 80px);
            overflow-y: auto;
        }
        
        .empty-conversations {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            text-align: center;
            color: #64748b;
            padding: 2rem;
        }
        
        .empty-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .conversation-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 1rem 1.5rem;
            cursor: pointer;
            transition: background-color 0.2s;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .conversation-item:hover {
            background: #f1f5f9;
        }
        
        .conversation-item.active {
            background: #dbeafe;
            border-right: 3px solid #3b82f6;
        }
        
        .conversation-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.875rem;
        }
        
        .conversation-info {
            flex: 1;
            min-width: 0;
        }
        
        .conversation-name {
            font-weight: 500;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 2px;
        }
        
        .conversation-email {
            font-size: 0.75rem;
            color: #64748b;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .unread-badge {
            background: #ef4444;
            color: white;
            font-size: 0.75rem;
            padding: 2px 6px;
            border-radius: 10px;
            font-weight: 600;
        }
        
        .chat-panel {
            display: flex;
            flex-direction: column;
        }
        
        .chat-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            background: white;
        }
        
        .chat-user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .chat-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        .chat-header h3 {
            margin: 0;
            font-size: 1.125rem;
            font-weight: 600;
            color: #1e293b;
        }
        
        .status-indicator {
            font-size: 0.75rem;
            color: #10b981;
            font-weight: 500;
        }
        
        .chat-messages {
            flex: 1;
            padding: 1.5rem;
            overflow-y: auto;
            background: #f8fafc;
        }
        
        .chat-empty, .chat-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            text-align: center;
            color: #64748b;
        }
        
        .placeholder-icon {
            font-size: 4rem;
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
        
        /* Custom scrollbar */
        .conversations-list::-webkit-scrollbar,
        .chat-messages::-webkit-scrollbar {
            width: 6px;
        }
        
        .conversations-list::-webkit-scrollbar-track,
        .chat-messages::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        
        .conversations-list::-webkit-scrollbar-thumb,
        .chat-messages::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }
    </style>
</body>
</html>