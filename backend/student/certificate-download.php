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

// Simple HTML to PDF conversion (for demonstration)
// In production, you would use a proper PDF library like TCPDF or FPDF

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="GIRA_Certificate_' . $certificate['certificate_number'] . '.pdf"');

// For now, we'll create a simple HTML version that browsers can save as PDF
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Certificate - <?php echo htmlspecialchars($certificate['course_title']); ?></title>
    <style>
    body {
        font-family: Arial, sans-serif;
        margin: 0;
        padding: 20px;
        background: white;
    }
    .certificate {
        max-width: 800px;
        margin: 0 auto;
        border: 3px solid #1e40af;
        border-radius: 15px;
        padding: 40px;
        text-align: center;
        position: relative;
    }
    .inner-border {
        position: absolute;
        top: 20px;
        left: 20px;
        right: 20px;
        bottom: 20px;
        border: 2px solid #059669;
        border-radius: 10px;
    }
    .content {
        position: relative;
        z-index: 2;
    }
    .logo {
        font-size: 48px;
        color: #1e40af;
        margin-bottom: 20px;
    }
    .title {
        font-size: 36px;
        color: #1e40af;
        margin-bottom: 30px;
        font-weight: bold;
    }
    .subtitle {
        font-size: 18px;
        color: #666;
        margin-bottom: 30px;
    }
    .name {
        font-size: 32px;
        color: #059669;
        margin-bottom: 30px;
        font-weight: bold;
        text-decoration: underline;
    }
    .course {
        font-size: 24px;
        color: #1e40af;
        margin-bottom: 30px;
        font-weight: bold;
    }
    .date {
        font-size: 16px;
        color: #666;
        margin-bottom: 40px;
    }
    .footer {
        display: flex;
        justify-content: space-between;
        align-items: end;
        margin-top: 50px;
    }
    .signature {
        text-align: left;
    }
    .seal {
        text-align: center;
    }
    .issue-date {
        text-align: right;
    }
    .cert-number {
        font-size: 12px;
        color: #999;
        font-family: monospace;
        margin-top: 30px;
    }
    </style>
</head>
<body>
    <div class="certificate">
        <div class="inner-border"></div>
        <div class="content">
            <div class="logo">🏆</div>
            
            <h1 class="title">CERTIFICATE OF COMPLETION</h1>
            
            <p class="subtitle">This is to certify that</p>
            
            <h2 class="name"><?php echo htmlspecialchars($certificate['full_name']); ?></h2>
            
            <p class="subtitle">has successfully completed the course</p>
            
            <h3 class="course"><?php echo htmlspecialchars($certificate['course_title']); ?></h3>
            
            <p class="date">
                Completed on <?php echo date('F j, Y', strtotime($certificate['completion_date'])); ?>
            </p>
            
            <div class="footer">
                <div class="signature">
                    <div style="border-top: 2px solid #1e40af; width: 200px; margin-bottom: 10px;"></div>
                    <p style="margin: 0; font-weight: bold; color: #1e40af;">GIRA E-Learning</p>
                    <p style="margin: 0; font-size: 14px; color: #666;">Authorized Signature</p>
                </div>
                
                <div class="seal">
                    <div style="width: 80px; height: 80px; background: #1e40af; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 24px; font-weight: bold; margin: 0 auto 10px auto;">
                        GIRA
                    </div>
                    <p style="margin: 0; font-size: 14px; color: #666;">Official Seal</p>
                </div>
                
                <div class="issue-date">
                    <div style="border-top: 2px solid #059669; width: 200px; margin-bottom: 10px;"></div>
                    <p style="margin: 0; font-weight: bold; color: #059669;">Issue Date</p>
                    <p style="margin: 0; font-size: 14px; color: #666;"><?php echo date('F j, Y', strtotime($certificate['issue_date'])); ?></p>
                </div>
            </div>
            
            <div class="cert-number">
                Certificate ID: <?php echo htmlspecialchars($certificate['certificate_number']); ?>
            </div>
        </div>
    </div>

    <script>
    // Auto-trigger print dialog for PDF generation
    window.onload = function() {
        window.print();
    }
    </script>
</body>
</html>