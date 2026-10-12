<?php
require_once '../includes/session.php';
require_once '../config/database.php';
checkAdmin();

$database = new Database();
$conn = $database->getConnection();

// Total stats (Last 30 days)
$stmt = $conn->query("SELECT 
    COUNT(*) as total_events,
    COUNT(DISTINCT session_id) as unique_visitors,
    COUNT(DISTINCT ip_address) as unique_ips,
    COUNT(CASE WHEN event_type = 'page_view' THEN 1 END) as page_views,
    COUNT(CASE WHEN event_type = 'click' THEN 1 END) as clicks
    FROM site_analytics 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Today's stats
$stmt = $conn->query("SELECT 
    COUNT(DISTINCT session_id) as today_visitors,
    COUNT(CASE WHEN event_type = 'page_view' THEN 1 END) as today_views
    FROM site_analytics 
    WHERE DATE(created_at) = CURDATE()");
$today_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Daily visitors trend
$stmt = $conn->query("SELECT 
    DATE(created_at) as date, 
    COUNT(DISTINCT session_id) as visitors,
    COUNT(CASE WHEN event_type = 'page_view' THEN 1 END) as page_views
    FROM site_analytics 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(created_at) 
    ORDER BY date ASC");
$daily_visitors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top pages by views
$stmt = $conn->query("SELECT 
    page_url, 
    COUNT(*) as views,
    COUNT(DISTINCT session_id) as unique_visitors
    FROM site_analytics 
    WHERE event_type = 'page_view' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY page_url 
    ORDER BY views DESC 
    LIMIT 15");
$top_pages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hourly traffic (Today)
$stmt = $conn->query("SELECT 
    HOUR(created_at) as hour,
    COUNT(DISTINCT session_id) as visitors
    FROM site_analytics 
    WHERE DATE(created_at) = CURDATE()
    GROUP BY HOUR(created_at)
    ORDER BY hour ASC");
$hourly_traffic = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent page views
$stmt = $conn->query("SELECT 
    page_url,
    ip_address,
    session_id,
    created_at
    FROM site_analytics 
    WHERE event_type = 'page_view'
    ORDER BY created_at DESC 
    LIMIT 30");
$recent_views = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Average pages per visitor
$avg_pages = $stats['unique_visitors'] > 0 ? round($stats['page_views'] / $stats['unique_visitors'], 2) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website Visitor Analytics - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .metric-card { padding: 1.5rem; border-radius: 8px; text-align: center; }
        .metric-value { font-size: 2.5rem; font-weight: bold; margin: 0.5rem 0; }
        .metric-label { font-size: 0.9rem; opacity: 0.9; }
        .page-item { padding: 0.75rem; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; }
        .page-item:hover { background: #f9fafb; }
        .badge { padding: 0.25rem 0.75rem; border-radius: 12px; font-size: 0.85rem; font-weight: 600; }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <h1 style="color: #1e40af; margin-bottom: 2rem;">📊 Website Visitor Analytics</h1>

            <!-- Stats Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; margin-bottom: 3rem;">
                <div class="metric-card" style="background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%); color: white;">
                    <div class="metric-label">👥 Unique Visitors</div>
                    <div class="metric-value"><?php echo number_format($stats['unique_visitors']); ?></div>
                    <div class="metric-label">Last 30 days</div>
                </div>
                
                <div class="metric-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white;">
                    <div class="metric-label">📄 Total Page Views</div>
                    <div class="metric-value"><?php echo number_format($stats['page_views']); ?></div>
                    <div class="metric-label"><?php echo number_format($today_stats['today_views']); ?> today</div>
                </div>
                
                <div class="metric-card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white;">
                    <div class="metric-label">🖱️ Total Clicks</div>
                    <div class="metric-value"><?php echo number_format($stats['clicks']); ?></div>
                    <div class="metric-label">User interactions</div>
                </div>
                
                <div class="metric-card" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white;">
                    <div class="metric-label">📈 Avg Pages/Visitor</div>
                    <div class="metric-value"><?php echo $avg_pages; ?></div>
                    <div class="metric-label">Engagement rate</div>
                </div>

                <div class="metric-card" style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%); color: white;">
                    <div class="metric-label">🌐 Unique IPs</div>
                    <div class="metric-value"><?php echo number_format($stats['unique_ips']); ?></div>
                    <div class="metric-label">Different locations</div>
                </div>

                <div class="metric-card" style="background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%); color: white;">
                    <div class="metric-label">🕐 Today's Visitors</div>
                    <div class="metric-value"><?php echo number_format($today_stats['today_visitors']); ?></div>
                    <div class="metric-label">Active today</div>
                </div>
            </div>

            <!-- Visitor Trend Chart -->
            <div class="card" style="margin-bottom: 2rem;">
                <h2 style="color: #1e40af; margin-bottom: 1.5rem;">📈 Visitor Trend (Last 30 Days)</h2>
                <canvas id="visitorChart" height="80"></canvas>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem;">
                <!-- Hourly Traffic -->
                <div class="card">
                    <h2 style="color: #1e40af; margin-bottom: 1.5rem;">🕐 Hourly Traffic (Today)</h2>
                    <canvas id="hourlyChart" height="200"></canvas>
                </div>

                <!-- Top Pages -->
                <div class="card">
                    <h2 style="color: #1e40af; margin-bottom: 1.5rem;">🔥 Most Visited Pages</h2>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php if (empty($top_pages)): ?>
                        <p style="text-align: center; color: #666; padding: 2rem;">No page view data yet</p>
                        <?php else: ?>
                        <?php foreach ($top_pages as $index => $page): ?>
                        <div class="page-item">
                            <div style="flex: 1;">
                                <div style="font-weight: 600; color: #1e40af; margin-bottom: 0.25rem;">
                                    <?php echo ($index + 1); ?>. <?php echo htmlspecialchars($page['page_url']); ?>
                                </div>
                                <div style="font-size: 0.85rem; color: #666;">
                                    <?php echo number_format($page['unique_visitors']); ?> unique visitors
                                </div>
                            </div>
                            <span class="badge" style="background: #dbeafe; color: #1e40af;">
                                <?php echo number_format($page['views']); ?> views
                            </span>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Page Views -->
            <div class="card">
                <h2 style="color: #1e40af; margin-bottom: 1.5rem;">🔄 Recent Page Views</h2>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Page URL</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_views)): ?>
                            <tr><td colspan="3" style="text-align: center; color: #666; padding: 2rem;">No recent activity</td></tr>
                            <?php else: ?>
                            <?php foreach ($recent_views as $view): ?>
                            <tr>
                                <td style="white-space: nowrap;"><?php echo date('M d, H:i:s', strtotime($view['created_at'])); ?></td>
                                <td style="color: #1e40af; font-weight: 500;"><?php echo htmlspecialchars($view['page_url']); ?></td>
                                <td><span class="badge" style="background: #f3f4f6; color: #374151;"><?php echo htmlspecialchars($view['ip_address']); ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
    // Visitor Trend Chart
    const visitorCtx = document.getElementById('visitorChart').getContext('2d');
    const visitorData = <?php echo json_encode($daily_visitors); ?>;
    
    new Chart(visitorCtx, {
        type: 'line',
        data: {
            labels: visitorData.map(item => item.date),
            datasets: [
                {
                    label: 'Visitors',
                    data: visitorData.map(item => item.visitors),
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y'
                },
                {
                    label: 'Page Views',
                    data: visitorData.map(item => item.page_views),
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y'
                }
            ]
        },
        options: {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            plugins: { 
                legend: { display: true, position: 'top' },
                tooltip: { mode: 'index' }
            },
            scales: {
                y: { beginAtZero: true, position: 'left' }
            }
        }
    });

    // Hourly Traffic Chart
    const hourlyCtx = document.getElementById('hourlyChart').getContext('2d');
    const hourlyData = <?php echo json_encode($hourly_traffic); ?>;
    
    // Create array for all 24 hours
    const hours = Array.from({length: 24}, (_, i) => i);
    const hourlyVisitors = hours.map(hour => {
        const found = hourlyData.find(item => parseInt(item.hour) === hour);
        return found ? parseInt(found.visitors) : 0;
    });
    
    new Chart(hourlyCtx, {
        type: 'bar',
        data: {
            labels: hours.map(h => h + ':00'),
            datasets: [{
                label: 'Visitors',
                data: hourlyVisitors,
                backgroundColor: '#3b82f6',
                borderRadius: 4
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
