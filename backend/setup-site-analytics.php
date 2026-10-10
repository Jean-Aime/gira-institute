<?php
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

try {
    $sql = "CREATE TABLE IF NOT EXISTS `site_analytics` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `session_id` varchar(255) DEFAULT NULL,
      `ip_address` varchar(45) DEFAULT NULL,
      `event_type` varchar(50) DEFAULT NULL,
      `page_url` varchar(500) DEFAULT NULL,
      `search_query` varchar(255) DEFAULT NULL,
      `user_agent` text,
      `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `idx_session` (`session_id`),
      KEY `idx_event_type` (`event_type`),
      KEY `idx_created_at` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $conn->exec($sql);
    
    echo "✅ <strong>Success!</strong> The site_analytics table has been created.<br><br>";
    echo "You can now:<br>";
    echo "1. <a href='test-analytics.php'>Test the tracking system</a><br>";
    echo "2. <a href='admin/site-analytics.php'>View the analytics dashboard</a><br>";
    echo "3. Visit any page on your site to start tracking visitors<br><br>";
    echo "<strong>Note:</strong> Delete this file after running it for security.";
    
} catch (PDOException $e) {
    echo "❌ <strong>Error:</strong> " . $e->getMessage();
}
?>
