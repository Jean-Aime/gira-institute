<?php
// Redirect to professional version
header('Location: certificates-pro.php');
exit();

// OLD CODE BELOW - KEPT FOR REFERENCE
/*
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

// Get user's certificates (simplified for existing database structure)
$certificates = [];
try {
    // Check if certificates table exists and has proper structure
    $query = "SELECT e.*, c.title as course_title, e.completion_date, e.id as cert_id,
                     CONCAT('CERT-', YEAR(e.completion_date), '-', LPAD(e.id, 6, '0')) as certificate_number,
                     e.completion_date as issue_date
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Certificates - GIRA E-Learning</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/student-dashboard.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div style="padding: 0 2rem; margin-bottom: 2rem;">
                <h3 style="color: white;">Student Portal</h3>
                <p style="color: #bdc3c7;"><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="my-courses.php">My Courses</a></li>
                <li><a href="my-services.php">My Services</a></li>
                <li><a href="certificates.php" class="active">Certificates</a></li>
                <li><a href="orders.php">Orders</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="../courses.php">Browse Courses</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <h1 style="color: #1e40af; margin-bottom: 2rem;">My Certificates</h1>

            <?php if (empty($certificates)): ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <div style="font-size: 4rem; margin-bottom: 1rem;">🏆</div>
                <h3 style="color: #666; margin-bottom: 1rem;">No certificates earned yet</h3>
                <p style="color: #999; margin-bottom: 2rem;">Complete courses to earn certificates and showcase your achievements</p>
                <a href="../courses.php" class="btn">Browse Courses</a>
            </div>
            <?php else: ?>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 2rem;">
                <?php foreach ($certificates as $cert): ?>
                <div class="certificate-card">
                    <div class="certificate-preview">
                        <div style="background: linear-gradient(135deg, #1e40af 0%, #059669 100%); color: white; padding: 2rem; text-align: center; border-radius: 12px; position: relative; overflow: hidden;">
                            <!-- Decorative elements -->
                            <div style="position: absolute; top: -20px; right: -20px; width: 80px; height: 80px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
                            <div style="position: absolute; bottom: -30px; left: -30px; width: 100px; height: 100px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
                            
                            <div style="position: relative; z-index: 2;">
                                <div style="font-size: 2rem; margin-bottom: 1rem;">🏆</div>
                                <h3 style="margin-bottom: 0.5rem; font-size: 1.1rem;">Certificate of Completion</h3>
                                <h2 style="margin-bottom: 1rem; font-size: 1.3rem; font-weight: bold;"><?php echo htmlspecialchars($cert['course_title']); ?></h2>
                                <p style="margin-bottom: 1rem; opacity: 0.9;">Awarded to</p>
                                <h3 style="margin-bottom: 1rem; font-size: 1.2rem;"><?php echo htmlspecialchars($_SESSION['full_name']); ?></h3>
                                <p style="font-size: 0.9rem; opacity: 0.8;">
                                    Completed on <?php echo date('F j, Y', strtotime($cert['completion_date'])); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div style="padding: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                            <div>
                                <p style="margin: 0; color: #666; font-size: 0.9rem;">Certificate ID</p>
                                <p style="margin: 0; font-family: monospace; font-weight: bold;"><?php echo $cert['certificate_number']; ?></p>
                            </div>
                            <div style="text-align: right;">
                                <p style="margin: 0; color: #666; font-size: 0.9rem;">Issued</p>
                                <p style="margin: 0; font-weight: bold;"><?php echo date('M j, Y', strtotime($cert['issue_date'])); ?></p>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 0.5rem;">
                            <a href="certificate-view.php?id=<?php echo $cert['cert_id']; ?>" class="btn" style="flex: 1; text-align: center;">View Full</a>
                            <a href="certificate-download.php?id=<?php echo $cert['cert_id']; ?>" class="btn btn-outline" style="flex: 1; text-align: center;">Download</a>
                        </div>
                        
                        <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #eee;">
                            <button class="btn btn-outline" style="width: 100%;" onclick="shareCertificate('<?php echo $cert['certificate_number']; ?>')">
                                Share Certificate
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Achievement Stats -->
            <div class="card" style="margin-top: 3rem;">
                <h2 style="color: #1e40af; margin-bottom: 2rem;">Achievement Summary</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 2rem; text-align: center;">
                    <div>
                        <div style="font-size: 3rem; color: #059669; margin-bottom: 0.5rem;"><?php echo count($certificates); ?></div>
                        <p style="color: #666; margin: 0;">Certificates Earned</p>
                    </div>
                    <div>
                        <div style="font-size: 3rem; color: #1e40af; margin-bottom: 0.5rem;">
                            <?php 
                            $first_cert = end($certificates);
                            echo $first_cert ? date('Y', strtotime($first_cert['issue_date'])) : date('Y'); 
                            ?>
                        </div>
                        <p style="color: #666; margin: 0;">Learning Since</p>
                    </div>
                    <div>
                        <div style="font-size: 3rem; color: #f59e0b; margin-bottom: 0.5rem;">
                            <?php 
                            $latest_cert = reset($certificates);
                            echo $latest_cert ? date('M Y', strtotime($latest_cert['issue_date'])) : 'N/A'; 
                            ?>
                        </div>
                        <p style="color: #666; margin: 0;">Latest Achievement</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
    function shareCertificate(certNumber) {
        const url = window.location.origin + '/student/certificate-verify.php?cert=' + certNumber;
        
        if (navigator.share) {
            navigator.share({
                title: 'My GIRA Certificate',
                text: 'Check out my certificate from GIRA E-Learning!',
                url: url
            });
        } else {
            // Fallback - copy to clipboard
            navigator.clipboard.writeText(url).then(() => {
                alert('Certificate verification link copied to clipboard!');
            });
        }
    }
    </script>
</body>
</html>