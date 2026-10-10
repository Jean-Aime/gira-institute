<?php
require_once '../includes/session.php';
require_once '../config/database.php';
checkAdmin();

$database = new Database();
$conn = $database->getConnection();

// Get analytics data
$analytics = [];

// Revenue analytics
$query = "SELECT 
    DATE(created_at) as date,
    SUM(amount) as daily_revenue,
    COUNT(*) as daily_orders
    FROM orders 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$revenue_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Course performance
$query = "SELECT 
    c.title,
    c.price,
    COUNT(e.id) as enrollments,
    COUNT(CASE WHEN e.status = 'completed' THEN 1 END) as completions,
    SUM(o.amount) as revenue
    FROM courses c
    LEFT JOIN enrollments e ON c.id = e.course_id
    LEFT JOIN orders o ON c.id = o.course_id
    GROUP BY c.id
    ORDER BY enrollments DESC
    LIMIT 10";
$stmt = $conn->prepare($query);
$stmt->execute();
$course_performance = $stmt->fetchAll(PDO::FETCH_ASSOC);

// User growth
$query = "SELECT 
    DATE(created_at) as date,
    COUNT(*) as new_users
    FROM users 
    WHERE user_type = 'client' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$user_growth = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Overall statistics
$query = "SELECT 
    (SELECT COUNT(*) FROM users WHERE user_type = 'client') as total_users,
    (SELECT COUNT(*) FROM courses) as total_courses,
    (SELECT COUNT(*) FROM enrollments) as total_enrollments,
    (SELECT SUM(amount) FROM orders) as total_revenue,
    (SELECT COUNT(*) FROM orders) as completed_orders,
    (SELECT COUNT(*) FROM enrollments WHERE status = 'completed') as completed_courses";
$stmt = $conn->prepare($query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - GIRA Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="dashboard">
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <h1 style="color: #1e40af; margin-bottom: 2rem;">Analytics Dashboard</h1>

            <!-- Key Metrics -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 2rem; margin-bottom: 3rem;">
                <div class="card" style="text-align: center; background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: white;">
                    <h3 style="margin-bottom: 1rem;">Total Revenue</h3>
                    <div style="font-size: 2.5rem; font-weight: bold;">$<?php echo number_format($stats['total_revenue'] ?? 0, 2); ?></div>
                    <p style="margin-top: 0.5rem; opacity: 0.8;">From <?php echo $stats['completed_orders']; ?> orders</p>
                </div>
                
                <div class="card" style="text-align: center; background: linear-gradient(135deg, #059669 0%, #10b981 100%); color: white;">
                    <h3 style="margin-bottom: 1rem;">Total Users</h3>
                    <div style="font-size: 2.5rem; font-weight: bold;"><?php echo $stats['total_users']; ?></div>
                    <p style="margin-top: 0.5rem; opacity: 0.8;">Registered students</p>
                </div>
                
                <div class="card" style="text-align: center; background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%); color: white;">
                    <h3 style="margin-bottom: 1rem;">Total Enrollments</h3>
                    <div style="font-size: 2.5rem; font-weight: bold;"><?php echo $stats['total_enrollments']; ?></div>
                    <p style="margin-top: 0.5rem; opacity: 0.8;"><?php echo $stats['completed_courses']; ?> completed</p>
                </div>
                
                <div class="card" style="text-align: center; background: linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%); color: white;">
                    <h3 style="margin-bottom: 1rem;">Completion Rate</h3>
                    <div style="font-size: 2.5rem; font-weight: bold;">
                        <?php echo $stats['total_enrollments'] > 0 ? round(($stats['completed_courses'] / $stats['total_enrollments']) * 100) : 0; ?>%
                    </div>
                    <p style="margin-top: 0.5rem; opacity: 0.8;">Course completion</p>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; margin-bottom: 3rem;">
                <!-- Revenue Chart -->
                <div class="card">
                    <h2 style="color: #1e40af; margin-bottom: 2rem;">Revenue Trend (Last 30 Days)</h2>
                    <canvas id="revenueChart" width="400" height="200"></canvas>
                </div>

                <!-- User Growth Chart -->
                <div class="card">
                    <h2 style="color: #1e40af; margin-bottom: 2rem;">User Growth (Last 30 Days)</h2>
                    <canvas id="userChart" width="400" height="200"></canvas>
                </div>
            </div>

            <!-- Course Performance -->
            <div class="card">
                <h2 style="color: #1e40af; margin-bottom: 2rem;">Top Performing Courses</h2>
                
                <?php if (empty($course_performance)): ?>
                <p style="text-align: center; color: #666; padding: 2rem;">No course data available</p>
                <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Price</th>
                                <th>Enrollments</th>
                                <th>Completions</th>
                                <th>Completion Rate</th>
                                <th>Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($course_performance as $course): ?>
                            <tr>
                                <td style="font-weight: 600;"><?php echo htmlspecialchars($course['title']); ?></td>
                                <td>$<?php echo number_format($course['price'], 2); ?></td>
                                <td>
                                    <span style="background: #e3f2fd; color: #1e40af; padding: 0.25rem 0.5rem; border-radius: 4px; font-weight: 600;">
                                        <?php echo $course['enrollments']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="background: #d1fae5; color: #059669; padding: 0.25rem 0.5rem; border-radius: 4px; font-weight: 600;">
                                        <?php echo $course['completions']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php $completion_rate = $course['enrollments'] > 0 ? round(($course['completions'] / $course['enrollments']) * 100) : 0;
                                    $color = $completion_rate >= 70 ? '#059669' : ($completion_rate >= 40 ? '#f59e0b' : '#dc2626');
                                    ?>
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <div class="progress" style="flex: 1; height: 6px;">
                                            <div class="progress-bar" style="width: <?php echo $completion_rate; ?>%; background: <?php echo $color; ?>"></div>
                                        </div>
                                        <span style="font-size: 0.8rem; font-weight: 600; color: <?php echo $color; ?>;">
                                            <?php echo $completion_rate; ?>%
                                        </span>
                                    </div>
                                </td>
                                <td style="color: #059669; font-weight: 600;">
                                    $<?php echo number_format($course['revenue'] ?? 0, 2); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
    // Revenue Chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    const revenueData = <?php echo json_encode(array_reverse($revenue_data)); ?>;
    
    new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: revenueData.map(item => item.date),
            datasets: [{
                label: 'Daily Revenue',
                data: revenueData.map(item => item.daily_revenue),
                borderColor: '#1e40af',
                backgroundColor: 'rgba(30, 64, 175, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value;
                        }
                    }
                }
            }
        }
    });

    // User Growth Chart
    const userCtx = document.getElementById('userChart').getContext('2d');
    const userData = <?php echo json_encode(array_reverse($user_growth)); ?>;
    
    new Chart(userCtx, {
        type: 'bar',
        data: {
            labels: userData.map(item => item.date),
            datasets: [{
                label: 'New Users',
                data: userData.map(item => item.new_users),
                backgroundColor: '#059669',
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
    </script>
</body>
</html>