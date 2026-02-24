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

$cert_id = $_GET['id'] ?? 0;

// Get certificate details
$certificate = null;
try {
    $query = "SELECT e.*, c.title as course_title, e.completion_date, u.full_name,
                     CONCAT('CERT-', YEAR(e.completion_date), '-', LPAD(e.id, 6, '0')) as certificate_number,
                     e.completion_date as issue_date
              FROM enrollments e 
              JOIN courses c ON e.course_id = c.id
              JOIN users u ON e.user_id = u.id
              WHERE e.id = ? AND e.user_id = ? AND e.status = 'completed' AND e.certificate_issued = 1";
    $stmt = $conn->prepare($query);
    $stmt->execute([$cert_id, $_SESSION['user_id']]);
    $certificate = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $certificate = null;
}

if (!$certificate) {
    header('Location: certificates.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate - <?php echo htmlspecialchars($certificate['course_title']); ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
    .certificate-container {
        max-width: 800px;
        margin: 2rem auto;
        background: white;
        border: 2px solid #1e40af;
        border-radius: 15px;
        padding: 3rem;
        text-align: center;
        position: relative;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    .certificate-border {
        position: absolute;
        top: 20px;
        left: 20px;
        right: 20px;
        bottom: 20px;
        border: 3px solid #059669;
        border-radius: 10px;
    }
    .certificate-content {
        position: relative;
        z-index: 2;
    }
    .certificate-logo {
        font-size: 3rem;
        color: #1e40af;
        margin-bottom: 1rem;
    }
    .certificate-title {
        font-size: 2.5rem;
        color: #1e40af;
        margin-bottom: 2rem;
        font-weight: bold;
    }
    .certificate-subtitle {
        font-size: 1.2rem;
        color: #666;
        margin-bottom: 2rem;
    }
    .certificate-name {
        font-size: 2rem;
        color: #059669;
        margin-bottom: 2rem;
        font-weight: bold;
        text-decoration: underline;
    }
    .certificate-course {
        font-size: 1.5rem;
        color: #1e40af;
        margin-bottom: 2rem;
        font-weight: bold;
    }
    .certificate-date {
        font-size: 1.1rem;
        color: #666;
        margin-bottom: 2rem;
    }
    .certificate-number {
        font-size: 0.9rem;
        color: #999;
        font-family: monospace;
    }
    @media print {
        body { margin: 0; }
        .no-print { display: none; }
        .certificate-container { 
            margin: 0; 
            box-shadow: none; 
            border: 2px solid #1e40af;
        }
    }
    </style>
</head>
<body>
    <div class="no-print" style="padding: 1rem; background: #f8f9fa; text-align: center;">
        <a href="certificates.php" class="btn btn-outline">← Back to Certificates</a>
        <button onclick="window.print()" class="btn">Print Certificate</button>
        <a href="certificate-download.php?id=<?php echo $cert_id; ?>" class="btn btn-success">Download PDF</a>
    </div>

    <div class="certificate-container">
        <div class="certificate-border"></div>
        <div class="certificate-content">
            <div class="certificate-logo">🏆</div>
            
            <h1 class="certificate-title">CERTIFICATE OF COMPLETION</h1>
            
            <p class="certificate-subtitle">This is to certify that</p>
            
            <h2 class="certificate-name"><?php echo htmlspecialchars($certificate['full_name']); ?></h2>
            
            <p class="certificate-subtitle">has successfully completed the course</p>
            
            <h3 class="certificate-course"><?php echo htmlspecialchars($certificate['course_title']); ?></h3>
            
            <p class="certificate-date">
                Completed on <?php echo date('F j, Y', strtotime($certificate['completion_date'])); ?>
            </p>
            
            <div style="display: flex; justify-content: space-between; align-items: end; margin-top: 3rem;">
                <div style="text-align: left;">
                    <div style="border-top: 2px solid #1e40af; width: 200px; margin-bottom: 0.5rem;"></div>
                    <p style="margin: 0; font-weight: bold; color: #1e40af;">GIRA E-Learning</p>
                    <p style="margin: 0; font-size: 0.9rem; color: #666;">Authorized Signature</p>
                </div>
                
                <div style="text-align: center;">
                    <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #1e40af 0%, #059669 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; font-weight: bold; margin: 0 auto 1rem auto;">
                        GIRA
                    </div>
                    <p style="margin: 0; font-size: 0.9rem; color: #666;">Official Seal</p>
                </div>
                
                <div style="text-align: right;">
                    <div style="border-top: 2px solid #059669; width: 200px; margin-bottom: 0.5rem;"></div>
                    <p style="margin: 0; font-weight: bold; color: #059669;">Issue Date</p>
                    <p style="margin: 0; font-size: 0.9rem; color: #666;"><?php echo date('F j, Y', strtotime($certificate['issue_date'])); ?></p>
                </div>
            </div>
            
            <div class="certificate-number" style="margin-top: 2rem;">
                Certificate ID: <?php echo htmlspecialchars($certificate['certificate_number']); ?>
            </div>
        </div>
    </div>

    <div class="no-print" style="padding: 2rem; text-align: center; background: #f8f9fa;">
        <p style="color: #666; margin-bottom: 1rem;">
            This certificate can be verified at: 
            <strong><?php echo $_SERVER['HTTP_HOST']; ?>/student/certificate-verify.php?cert=<?php echo $certificate['certificate_number']; ?></strong>
        </p>
        <button onclick="shareCertificate()" class="btn btn-outline">Share Certificate</button>
    </div>

    <script>
    function shareCertificate() {
        const url = window.location.origin + '/student/certificate-verify.php?cert=<?php echo $certificate['certificate_number']; ?>';
        
        if (navigator.share) {
            navigator.share({
                title: 'My GIRA Certificate - <?php echo htmlspecialchars($certificate['course_title']); ?>',
                text: 'Check out my certificate from GIRA E-Learning!',
                url: url
            });
        } else {
            navigator.clipboard.writeText(url).then(() => {
                alert('Certificate verification link copied to clipboard!');
            });
        }
    }
    </script>
</body>
</html>