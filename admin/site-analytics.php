<?php
require_once '../includes/session.php';
require_once '../config/database.php';
checkAdmin();

$database = new Database();
$conn = $database->getConnection();

// Total stats
$stmt = $conn->query("SELECT 
    COUNT(*) as total_events,
    COUNT(DISTINCT session_id) as unique_visitors,
    COUNT(DISTINCT ip_address) as unique_ips,
    COUNT(CASE WHEN event_type = 'page_view' THEN 1 END) as page_views,
    COUNT(CASE WHEN event_type = 'search' THEN 1 END) as searches,
    COUNT(CASE WHEN event_type = 'click' THEN 1 END) as clicks
    FROM site_analytics 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Daily visitors
$stmt = $conn->query("SELECT DATE(created_at) as date, COUNT(DISTINCT session_id) as visitors 
    FROM site_analytics 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(created_at) 
    ORDER BY date DESC");
$daily_visitors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top pages
$stmt = $conn->query("SELECT page_url, COUNT(*) as views 
    FROM site_analytics 
    WHERE event_type = 'page_view' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY page_url 
    ORDER BY views DESC 
    LIMIT 10");
$top_pages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top searches
$stmt = $conn->query("SELECT search_query, COUNT(*) as count 
    FROM site_analytics 
    WHERE event_type = 'search' AND search_query IS NOT NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY search_query 
    ORDER BY count DESC 
    LIMIT 10");
$top_searches = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent activity
$stmt = $conn->query("SELECT * FROM site_analytics ORDER BY created_at DESC LIMIT 20");
$recent_activity = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website Analytics - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <h1 style="color: #1e40af; margin-bottom: 2rem;">Website Analytics</h1>

            <!-- Stats Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 3rem;">
                <div class="card" style="text-align: center; background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%); color: white;">
                    <h3>Unique Visitors</h3>
                    <div style="font-size: 2.5rem; font-weight: bold;"><?php echo number_format($stats['unique_visitors']); ?></div>
                    <p style="opacity: 0.8;">Last 30 days</p>
                </div>
                
                <div class="card" style="text-align: center; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white;">
                    <h3>Page Views</h3>
                    <div style="font-size: 2.5rem; font-weight: bold;"><?php echo number_format($stats['page_views']); ?></div>
                    <p style="opacity: 0.8;">Total views</p>
                </div>
                
                <div class="card" style="text-align: center; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white;">
                    <h3>Searches</h3>
                    <div style="font-size: 2.5rem; font-weight: bold;"><?php echo number_format($stats['searches']); ?></div>
                    <p style="opacity: 0.8;">Search queries</p>
                </div>
                
                <div class="card" style="text-align: center; background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white;">
                    <h3>Clicks</h3>
                    <div style="font-size: 2.5rem; font-weight: bold;"><?php echo number_format($stats['clicks']); ?></div>
                    <p style="opacity: 0.8;">Total clicks</p>
                </div>
            </div>

            <!-- Visitor Chart -->
            <div class="card" style="margin-bottom: 2rem;">
                <h2 style="color: #1e40af; margin-bottom: 1.5rem;">Daily Visitors (Last 30 Days)</h2>
                <canvas id="visitorChart" height="80"></canvas>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem;">
                <!-- Top Pages -->
                <div class="card">
                    <h2 style="color: #1e40af; margin-bottom: 1.5rem;">Top Pages</h2>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Page URL</th>
                                <th>Views</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_pages as $page): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($page['page_url']); ?></td>
                                <td><strong><?php echo number_format($page['views']); ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Top Searches -->
                <div class="card">
                    <h2 style="color: #1e40af; margin-bottom: 1.5rem;">Top Searches</h2>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Search Query</th>
                                <th>Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($top_searches)): ?>
                            <tr><td colspan="2" style="text-align: center; color: #666;">No search data yet</td></tr>
                            <?php else: ?>
                            <?php foreach ($top_searches as $search): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($search['search_query']); ?></td>
                                <td><strong><?php echo number_format($search['count']); ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="card">
                <h2 style="color: #1e40af; margin-bottom: 1.5rem;">Recent Activity</h2>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Event</th>
                                <th>Page/Query</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_activity as $activity): ?>
                            <tr>
                                <td><?php echo date('M d, H:i', strtotime($activity['created_at'])); ?></td>
                                <td><span style="background: #e0e7ff; color: #3730a3; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.85rem;"><?php echo $activity['event_type']; ?></span></td>
                                <td><?php echo htmlspecialchars($activity['search_query'] ?? $activity['page_url'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($activity['ip_address']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
    const ctx = document.getElementById('visitorChart').getContext('2d');
    const data = <?php echo json_encode(array_reverse($daily_visitors)); ?>;
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.map(item => item.date),
            datasets: [{
                label: 'Visitors',
                data: data.map(item => item.visitors),
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });
    </script>
</body>
</html>
