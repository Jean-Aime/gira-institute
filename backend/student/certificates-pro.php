<?php
session_start();
require_once '../includes/auth.php';
require_once '../config/database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Get user's certificates with enhanced details
$certificates = [];
try {
    $query = "SELECT e.*, c.title as course_title, c.image_url, c.price, c.duration,
                     CONCAT('CERT-', YEAR(e.completion_date), '-', LPAD(e.id, 6, '0')) as certificate_number,
                     e.completion_date as issue_date,
                     (SELECT COUNT(*) FROM course_lessons cl 
                      JOIN course_chapters cc ON cl.chapter_id = cc.id 
                      WHERE cc.course_id = c.id) as total_lessons,
                     (SELECT COUNT(*) FROM user_section_progress usp 
                      JOIN course_lessons cl ON usp.section_id = cl.id 
                      JOIN course_chapters cc ON cl.chapter_id = cc.id 
                      WHERE cc.course_id = c.id AND usp.user_id = e.user_id) as completed_lessons
              FROM enrollments e 
              JOIN courses c ON e.course_id = c.id
              WHERE e.user_id = ? AND e.status = 'completed' AND e.certificate_issued = 1
              ORDER BY e.completion_date DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $certificates = [];
}

// Calculate certificate statistics
$stats = [
    'total_certificates' => count($certificates),
    'this_year' => 0,
    'this_month' => 0,
    'total_hours' => 0
];

$current_year = date('Y');
$current_month = date('Y-m');

foreach ($certificates as $cert) {
    if (date('Y', strtotime($cert['issue_date'])) == $current_year) {
        $stats['this_year']++;
    }
    if (date('Y-m', strtotime($cert['issue_date'])) == $current_month) {
        $stats['this_month']++;
    }
    
    // Extract hours from duration (assuming format like "4 weeks" or "30 hours")
    if ($cert['duration']) {
        preg_match('/(\d+)/', $cert['duration'], $matches);
        if (!empty($matches)) {
            $stats['total_hours'] += (int)$matches[0];
        }
    }
}

// Get achievement milestones
$milestones = [];
if ($stats['total_certificates'] >= 1) $milestones[] = ['icon' => '🎯', 'title' => 'First Certificate', 'desc' => 'Completed your first course'];
if ($stats['total_certificates'] >= 3) $milestones[] = ['icon' => '🚀', 'title' => 'Learning Momentum', 'desc' => 'Earned 3 certificates'];
if ($stats['total_certificates'] >= 5) $milestones[] = ['icon' => '⭐', 'title' => 'Learning Star', 'desc' => 'Earned 5 certificates'];
if ($stats['total_certificates'] >= 10) $milestones[] = ['icon' => '👑', 'title' => 'Learning Champion', 'desc' => 'Earned 10 certificates'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Certificates - GIRA E-Learning</title>
    <link rel="stylesheet" href="../assets/css/student-portal-pro.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" onclick="toggleSidebar()">☰</button>
    
    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3>Student Portal</h3>
                <p><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard-pro.php">📊 Dashboard</a></li>
                <li><a href="my-courses-pro.php">📚 My Courses</a></li>
                <li><a href="my-services-pro.php">🛠️ My Services</a></li>
                <li><a href="certificates-pro.php" class="active">🏆 Certificates</a></li>
                <li><a href="orders-pro.php">📋 Orders</a></li>
                <li><a href="shared-resources.php">📁 Shared Resources</a></li>
                <li><a href="chat.php">💬 Chat with Admin</a></li>
                <li><a href="profile-pro.php">👤 Profile</a></li>
                <li><a href="../courses.php">🔍 Browse Courses</a></li>
                <li><a href="../logout.php">🚪 Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1>My Certificates</h1>
                <div class="header-actions">
                    <button class="btn btn-outline" onclick="shareAchievements()">
                        <span>📤</span> Share Achievements
                    </button>
                </div>
            </div>

            <!-- Certificate Statistics -->
            <div class="dashboard-stats-grid">
                <div class="stat-card stat-primary">
                    <div class="stat-card-content">
                        <div class="stat-icon">🏆</div>
                        <div class="stat-content">
                            <h3>Total Certificates</h3>
                            <div class="stat-number"><?php echo $stats['total_certificates']; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-success">
                    <div class="stat-card-content">
                        <div class="stat-icon">📅</div>
                        <div class="stat-content">
                            <h3>This Year</h3>
                            <div class="stat-number"><?php echo $stats['this_year']; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-info">
                    <div class="stat-card-content">
                        <div class="stat-icon">🗓️</div>
                        <div class="stat-content">
                            <h3>This Month</h3>
                            <div class="stat-number"><?php echo $stats['this_month']; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card stat-warning">
                    <div class="stat-card-content">
                        <div class="stat-icon">⏱️</div>
                        <div class="stat-content">
                            <h3>Learning Hours</h3>
                            <div class="stat-number"><?php echo $stats['total_hours']; ?>+</div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (empty($certificates)): ?>
            <!-- Empty State -->
            <div class="empty-state">
                <div class="empty-icon">🏆</div>
                <h3>Start Earning Certificates</h3>
                <p>Complete courses to earn professional certificates and showcase your achievements to the world!</p>
                <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 2rem;">
                    <a href="../courses.php" class="btn">Browse Courses</a>
                    <a href="my-courses-pro.php" class="btn btn-outline">Continue Learning</a>
                </div>
            </div>
            <?php else: ?>
            
            <!-- Achievement Milestones -->
            <?php if (!empty($milestones)): ?>
            <div class="milestones-section">
                <div class="card">
                    <div class="card-header">
                        <h3>🎉 Achievement Milestones</h3>
                        <p>Celebrate your learning journey milestones</p>
                    </div>
                    
                    <div class="milestones-grid">
                        <?php foreach ($milestones as $milestone): ?>
                        <div class="milestone-card achieved">
                            <div class="milestone-icon"><?php echo $milestone['icon']; ?></div>
                            <div class="milestone-content">
                                <h4><?php echo $milestone['title']; ?></h4>
                                <p><?php echo $milestone['desc']; ?></p>
                            </div>
                            <div class="milestone-badge">✓</div>
                        </div>
                        <?php endforeach; ?>
                        
                        <!-- Next milestone -->
                        <?php if ($stats['total_certificates'] < 10): ?>
                        <div class="milestone-card next">
                            <div class="milestone-icon">
                                <?php 
                                if ($stats['total_certificates'] < 3) echo '🚀';
                                elseif ($stats['total_certificates'] < 5) echo '⭐';
                                elseif ($stats['total_certificates'] < 10) echo '👑';
                                ?>
                            </div>
                            <div class="milestone-content">
                                <h4>
                                    <?php 
                                    if ($stats['total_certificates'] < 3) echo 'Learning Momentum';
                                    elseif ($stats['total_certificates'] < 5) echo 'Learning Star';
                                    elseif ($stats['total_certificates'] < 10) echo 'Learning Champion';
                                    ?>
                                </h4>
                                <p>
                                    <?php 
                                    if ($stats['total_certificates'] < 3) echo 'Earn ' . (3 - $stats['total_certificates']) . ' more certificates';
                                    elseif ($stats['total_certificates'] < 5) echo 'Earn ' . (5 - $stats['total_certificates']) . ' more certificates';
                                    elseif ($stats['total_certificates'] < 10) echo 'Earn ' . (10 - $stats['total_certificates']) . ' more certificates';
                                    ?>
                                </p>
                            </div>
                            <div class="milestone-progress">
                                <?php 
                                if ($stats['total_certificates'] < 3) $progress = ($stats['total_certificates'] / 3) * 100;
                                elseif ($stats['total_certificates'] < 5) $progress = ($stats['total_certificates'] / 5) * 100;
                                elseif ($stats['total_certificates'] < 10) $progress = ($stats['total_certificates'] / 10) * 100;
                                ?>
                                <div class="progress">
                                    <div class="progress-bar" style="width: <?php echo $progress; ?>%"></div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Certificates Grid -->
            <div class="certificates-section">
                <div class="section-header">
                    <h2>🏆 Your Certificates</h2>
                    <div class="view-options">
                        <button class="view-btn active" onclick="switchView('grid')" data-view="grid">
                            <span>⊞</span> Grid
                        </button>
                        <button class="view-btn" onclick="switchView('list')" data-view="list">
                            <span>☰</span> List
                        </button>
                    </div>
                </div>
                
                <div class="certificates-container" id="certificatesContainer">
                    <div class="certificates-grid" id="certificatesGrid">
                        <?php foreach ($certificates as $cert): ?>
                        <div class="certificate-card fade-in">
                            <!-- Certificate Preview -->
                            <div class="certificate-preview">
                                <div class="certificate-design">
                                    <!-- Decorative border -->
                                    <div class="cert-border"></div>
                                    
                                    <!-- Certificate content -->
                                    <div class="cert-content">
                                        <div class="cert-header">
                                            <div class="cert-logo">🏆</div>
                                            <h3>Certificate of Completion</h3>
                                        </div>
                                        
                                        <div class="cert-body">
                                            <p class="cert-awarded">This certifies that</p>
                                            <h2 class="cert-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></h2>
                                            <p class="cert-course">has successfully completed</p>
                                            <h3 class="cert-title"><?php echo htmlspecialchars($cert['course_title']); ?></h3>
                                        </div>
                                        
                                        <div class="cert-footer">
                                            <div class="cert-date">
                                                <?php echo date('F j, Y', strtotime($cert['completion_date'])); ?>
                                            </div>
                                            <div class="cert-signature">
                                                <div class="signature-line"></div>
                                                <p>GIRA E-Learning</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Certificate Details -->
                            <div class="certificate-details">
                                <div class="cert-info">
                                    <h4><?php echo htmlspecialchars($cert['course_title']); ?></h4>
                                    <div class="cert-meta">
                                        <div class="meta-item">
                                            <span class="meta-label">Certificate ID:</span>
                                            <span class="meta-value"><?php echo $cert['certificate_number']; ?></span>
                                        </div>
                                        <div class="meta-item">
                                            <span class="meta-label">Issued:</span>
                                            <span class="meta-value"><?php echo date('M j, Y', strtotime($cert['issue_date'])); ?></span>
                                        </div>
                                        <div class="meta-item">
                                            <span class="meta-label">Completion:</span>
                                            <span class="meta-value">
                                                <?php echo $cert['completed_lessons']; ?>/<?php echo $cert['total_lessons']; ?> lessons
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="cert-actions">
                                    <button class="btn cert-btn" onclick="viewCertificate('<?php echo $cert['certificate_number']; ?>')">
                                        <span>👁️</span> View Full
                                    </button>
                                    <button class="btn btn-outline cert-btn" onclick="downloadCertificate('<?php echo $cert['certificate_number']; ?>')">
                                        <span>📥</span> Download
                                    </button>
                                    <button class="btn btn-outline cert-btn" onclick="shareCertificate('<?php echo $cert['certificate_number']; ?>')">
                                        <span>📤</span> Share
                                    </button>
                                </div>
                                
                                <div class="verification-info">
                                    <div class="verification-link">
                                        <span class="verification-label">Verify at:</span>
                                        <code class="verification-url">
                                            <?php echo $_SERVER['HTTP_HOST']; ?>/verify/<?php echo $cert['certificate_number']; ?>
                                        </code>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Call to Action -->
            <div class="cta-section">
                <div class="card cta-card">
                    <div class="cta-content">
                        <h3>🚀 Keep Learning, Keep Growing</h3>
                        <p>Continue your professional development journey with more courses and earn additional certificates to showcase your expertise.</p>
                        <div class="cta-actions">
                            <a href="../courses.php" class="btn">Explore More Courses</a>
                            <a href="my-courses-pro.php" class="btn btn-outline">Continue Current Courses</a>
                        </div>
                    </div>
                    <div class="cta-visual">
                        <div class="achievement-stack">
                            <div class="achievement-item">🏆</div>
                            <div class="achievement-item">📜</div>
                            <div class="achievement-item">⭐</div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('active');
    }

    function switchView(view) {
        const buttons = document.querySelectorAll('.view-btn');
        const container = document.getElementById('certificatesContainer');
        
        buttons.forEach(btn => btn.classList.remove('active'));
        document.querySelector(`[data-view="${view}"]`).classList.add('active');
        
        if (view === 'list') {
            container.classList.add('list-view');
        } else {
            container.classList.remove('list-view');
        }
    }

    function viewCertificate(certId) {
        // Open certificate in modal or new window
        window.open(`certificate-view.php?cert=${certId}`, '_blank', 'width=800,height=600');
    }

    function downloadCertificate(certId) {
        // Trigger certificate download
        window.location.href = `certificate-download.php?cert=${certId}`;
    }

    function shareCertificate(certId) {
        const url = `${window.location.origin}/verify/${certId}`;
        
        if (navigator.share) {
            navigator.share({
                title: 'My GIRA Certificate',
                text: 'Check out my certificate from GIRA E-Learning!',
                url: url
            });
        } else {
            // Fallback - copy to clipboard
            navigator.clipboard.writeText(url).then(() => {
                showNotification('Certificate verification link copied to clipboard!');
            });
        }
    }

    function shareAchievements() {
        const totalCerts = <?php echo $stats['total_certificates']; ?>;
        const text = `I've earned ${totalCerts} professional certificate${totalCerts !== 1 ? 's' : ''} from GIRA E-Learning! 🏆`;
        
        if (navigator.share) {
            navigator.share({
                title: 'My Learning Achievements',
                text: text,
                url: window.location.origin
            });
        } else {
            navigator.clipboard.writeText(text).then(() => {
                showNotification('Achievement text copied to clipboard!');
            });
        }
    }

    function showNotification(message) {
        // Simple notification system
        const notification = document.createElement('div');
        notification.className = 'notification';
        notification.textContent = message;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--success-color);
            color: white;
            padding: 1rem 1.5rem;
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-lg);
            z-index: 1000;
            animation: slideIn 0.3s ease;
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(e) {
        const sidebar = document.getElementById('sidebar');
        const toggle = document.querySelector('.mobile-menu-toggle');
        
        if (window.innerWidth <= 768 && 
            !sidebar.contains(e.target) && 
            !toggle.contains(e.target) && 
            sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
        }
    });
    </script>

    <style>
    /* Additional styles for certificates page */
    .milestones-section {
        margin-bottom: 3rem;
    }

    .milestones-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
    }

    .milestone-card {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1.5rem;
        background: var(--bg-secondary);
        border: 2px solid var(--border-light);
        border-radius: var(--radius-lg);
        transition: var(--transition);
        position: relative;
    }

    .milestone-card.achieved {
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(16, 185, 129, 0.05) 100%);
        border-color: var(--success-color);
    }

    .milestone-card.next {
        background: linear-gradient(135deg, rgba(245, 158, 11, 0.1) 0%, rgba(245, 158, 11, 0.05) 100%);
        border-color: var(--warning-color);
        border-style: dashed;
    }

    .milestone-icon {
        font-size: 2.5rem;
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--bg-primary);
        border-radius: 50%;
        box-shadow: var(--shadow-sm);
    }

    .milestone-content h4 {
        font-size: 1.125rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 0.25rem;
    }

    .milestone-content p {
        color: var(--text-secondary);
        font-size: 0.875rem;
    }

    .milestone-badge {
        position: absolute;
        top: -8px;
        right: -8px;
        width: 24px;
        height: 24px;
        background: var(--success-color);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
        font-weight: bold;
    }

    .milestone-progress {
        margin-top: 0.5rem;
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }

    .section-header h2 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-primary);
    }

    .view-options {
        display: flex;
        gap: 0.5rem;
        background: var(--bg-primary);
        padding: 0.25rem;
        border-radius: var(--radius-md);
        border: 1px solid var(--border-color);
    }

    .view-btn {
        padding: 0.5rem 1rem;
        background: transparent;
        border: none;
        border-radius: var(--radius-sm);
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--text-secondary);
        cursor: pointer;
        transition: var(--transition);
    }

    .view-btn.active {
        background: var(--primary-color);
        color: white;
    }

    .certificates-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 2rem;
    }

    .certificate-card {
        background: var(--bg-primary);
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-md);
        border: 1px solid var(--border-color);
        transition: var(--transition);
    }

    .certificate-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-xl);
    }

    .certificate-preview {
        padding: 1.5rem;
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
    }

    .certificate-design {
        background: white;
        border-radius: var(--radius-md);
        padding: 2rem;
        position: relative;
        box-shadow: var(--shadow-lg);
        border: 4px solid #d4af37;
    }

    .cert-border {
        position: absolute;
        top: 8px;
        left: 8px;
        right: 8px;
        bottom: 8px;
        border: 2px solid #d4af37;
        border-radius: var(--radius-sm);
    }

    .cert-content {
        position: relative;
        z-index: 2;
        text-align: center;
    }

    .cert-header {
        margin-bottom: 1.5rem;
    }

    .cert-logo {
        font-size: 2rem;
        margin-bottom: 0.5rem;
    }

    .cert-header h3 {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--primary-color);
        margin: 0;
    }

    .cert-awarded {
        font-size: 0.875rem;
        color: var(--text-secondary);
        margin-bottom: 0.5rem;
    }

    .cert-name {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 1rem;
        border-bottom: 2px solid #d4af37;
        padding-bottom: 0.5rem;
        display: inline-block;
    }

    .cert-course {
        font-size: 0.875rem;
        color: var(--text-secondary);
        margin-bottom: 0.5rem;
    }

    .cert-title {
        font-size: 1.125rem;
        font-weight: 600;
        color: var(--primary-color);
        margin-bottom: 1.5rem;
    }

    .cert-footer {
        display: flex;
        justify-content: space-between;
        align-items: end;
        margin-top: 2rem;
    }

    .cert-date {
        font-size: 0.875rem;
        color: var(--text-secondary);
    }

    .signature-line {
        width: 100px;
        height: 1px;
        background: var(--text-secondary);
        margin-bottom: 0.25rem;
    }

    .cert-signature p {
        font-size: 0.75rem;
        color: var(--text-secondary);
        margin: 0;
    }

    .certificate-details {
        padding: 1.5rem;
    }

    .cert-info h4 {
        font-size: 1.125rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 1rem;
    }

    .cert-meta {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
    }

    .meta-item {
        display: flex;
        justify-content: space-between;
        font-size: 0.875rem;
    }

    .meta-label {
        color: var(--text-secondary);
        font-weight: 500;
    }

    .meta-value {
        color: var(--text-primary);
        font-weight: 600;
    }

    .cert-actions {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }

    .cert-btn {
        flex: 1;
        font-size: 0.8rem;
        padding: 0.5rem 0.75rem;
        justify-content: center;
    }

    .verification-info {
        padding-top: 1rem;
        border-top: 1px solid var(--border-light);
    }

    .verification-label {
        font-size: 0.75rem;
        color: var(--text-secondary);
        display: block;
        margin-bottom: 0.25rem;
    }

    .verification-url {
        font-size: 0.75rem;
        background: var(--bg-tertiary);
        padding: 0.25rem 0.5rem;
        border-radius: var(--radius-sm);
        color: var(--primary-color);
        font-family: monospace;
        word-break: break-all;
    }

    .cta-section {
        margin-top: 3rem;
    }

    .cta-card {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
        color: white;
        padding: 3rem;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .cta-content h3 {
        font-size: 1.75rem;
        font-weight: 700;
        margin-bottom: 1rem;
    }

    .cta-content p {
        font-size: 1.125rem;
        opacity: 0.9;
        margin-bottom: 2rem;
        max-width: 600px;
        margin-left: auto;
        margin-right: auto;
    }

    .cta-actions {
        display: flex;
        gap: 1rem;
        justify-content: center;
        flex-wrap: wrap;
    }

    .cta-actions .btn {
        background: white;
        color: var(--primary-color);
        border: 2px solid white;
    }

    .cta-actions .btn-outline {
        background: transparent;
        color: white;
        border-color: white;
    }

    .cta-actions .btn-outline:hover {
        background: white;
        color: var(--primary-color);
    }

    .achievement-stack {
        position: absolute;
        top: 50%;
        right: 2rem;
        transform: translateY(-50%);
        display: flex;
        flex-direction: column;
        gap: -10px;
    }

    .achievement-item {
        font-size: 2rem;
        opacity: 0.3;
        animation: float 3s ease-in-out infinite;
    }

    .achievement-item:nth-child(2) {
        animation-delay: 1s;
    }

    .achievement-item:nth-child(3) {
        animation-delay: 2s;
    }

    @keyframes float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }

    /* List view styles */
    .certificates-container.list-view .certificates-grid {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .certificates-container.list-view .certificate-card {
        display: flex;
        align-items: center;
        padding: 1.5rem;
    }

    .certificates-container.list-view .certificate-preview {
        flex: 0 0 200px;
        padding: 1rem;
    }

    .certificates-container.list-view .certificate-design {
        padding: 1rem;
        transform: scale(0.6);
        transform-origin: left center;
    }

    .certificates-container.list-view .certificate-details {
        flex: 1;
        padding: 0 1.5rem;
    }

    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }

    @media (max-width: 768px) {
        .certificates-grid {
            grid-template-columns: 1fr;
        }

        .section-header {
            flex-direction: column;
            gap: 1rem;
            align-items: stretch;
        }

        .cert-actions {
            flex-direction: column;
        }

        .cta-actions {
            flex-direction: column;
            align-items: center;
        }

        .achievement-stack {
            display: none;
        }

        .milestones-grid {
            grid-template-columns: 1fr;
        }

        .milestone-card {
            flex-direction: column;
            text-align: center;
        }
    }
    </style>
</body>
</html>