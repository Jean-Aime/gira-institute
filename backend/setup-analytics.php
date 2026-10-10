<?php
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Create analytics table
$conn->exec("CREATE TABLE IF NOT EXISTS site_analytics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(50) NOT NULL,
    page_url VARCHAR(500),
    page_title VARCHAR(255),
    search_query VARCHAR(255),
    user_id INT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    referrer VARCHAR(500),
    session_id VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event_type (event_type),
    INDEX idx_created_at (created_at),
    INDEX idx_user_id (user_id)
)");

echo "✅ Analytics table created successfully!<br><br>";
echo "Event types tracked:<br>";
echo "- page_view<br>";
echo "- search<br>";
echo "- click<br>";
echo "- course_view<br>";
echo "- enrollment<br>";
echo "- download<br><br>";
echo "<a href='admin/dashboard.php'>Go to Dashboard</a>";
?>
