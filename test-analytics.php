<?php
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Check if table exists
try {
    $stmt = $conn->query("SELECT COUNT(*) as count FROM site_analytics");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_records = $result['count'];
    
    // Get recent records
    $stmt = $conn->query("SELECT * FROM site_analytics ORDER BY created_at DESC LIMIT 10");
    $recent_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $table_exists = true;
} catch (PDOException $e) {
    $table_exists = false;
    $error_message = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Test Page - GIRA</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 { color: #1e40af; }
        .status {
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .success { background: #d1fae5; color: #059669; border: 1px solid #059669; }
        .error { background: #fee2e2; color: #dc2626; border: 1px solid #dc2626; }
        .info { background: #dbeafe; color: #1e40af; border: 1px solid #1e40af; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        th {
            background: #f3f4f6;
            font-weight: 600;
            color: #374151;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #1e40af;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 5px;
        }
        .btn:hover { background: #1e3a8a; }
        .test-buttons {
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Analytics Tracking Test Page</h1>
        
        <?php if ($table_exists): ?>
            <div class="status success">
                ✅ <strong>Table exists!</strong> The site_analytics table is ready.
            </div>
            
            <div class="status info">
                📊 <strong>Total Records:</strong> <?php echo number_format($total_records); ?> tracking events recorded
            </div>
            
            <div class="test-buttons">
                <h3>Test Tracking:</h3>
                <button class="btn" onclick="testClick()">Click Me to Test</button>
                <a href="index.php" class="btn">Go to Homepage</a>
                <a href="courses.php" class="btn">Go to Courses</a>
            </div>
            
            <h3>Recent Tracking Events:</h3>
            <?php if (empty($recent_records)): ?>
                <div class="status info">
                    ℹ️ No tracking data yet. Visit some pages to start tracking!
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Event Type</th>
                            <th>Page URL</th>
                            <th>IP Address</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_records as $record): ?>
                        <tr>
                            <td><?php echo $record['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($record['event_type']); ?></strong></td>
                            <td><?php echo htmlspecialchars($record['page_url']); ?></td>
                            <td><?php echo htmlspecialchars($record['ip_address']); ?></td>
                            <td><?php echo date('M d, H:i:s', strtotime($record['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            
            <div style="margin-top: 30px;">
                <a href="admin/site-analytics.php" class="btn">View Full Analytics Dashboard</a>
                <button class="btn" onclick="location.reload()">Refresh Page</button>
            </div>
            
        <?php else: ?>
            <div class="status error">
                ❌ <strong>Table not found!</strong> The site_analytics table doesn't exist.
                <br><br>
                <strong>Error:</strong> <?php echo htmlspecialchars($error_message); ?>
            </div>
            
            <div class="status info">
                <strong>To fix this:</strong>
                <ol>
                    <li>Open phpMyAdmin (http://localhost/phpmyadmin)</li>
                    <li>Select the 'gira_elearning' database</li>
                    <li>Go to the SQL tab</li>
                    <li>Run the SQL from create_site_analytics_table.sql</li>
                </ol>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        function testClick() {
            alert('Button clicked! This click should be tracked.');
        }
        
        // Show session ID
        console.log('Session ID:', sessionStorage.getItem('gira_session_id'));
        
        // Log when tracking fires
        console.log('Analytics tracker loaded on:', window.location.pathname);
    </script>
</body>
</html>
