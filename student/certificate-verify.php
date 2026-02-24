<?php
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

$cert_number = $_GET['cert'] ?? '';
$certificate = null;

if ($cert_number) {
    try {
        $query = "SELECT e.*, c.title as course_title, e.completion_date, u.full_name,
                         CONCAT('CERT-', YEAR(e.completion_date), '-', LPAD(e.id, 6, '0')) as certificate_number,
                         e.completion_date as issue_date
                  FROM enrollments e 
                  JOIN courses c ON e.course_id = c.id
                  JOIN users u ON e.user_id = u.id
                  WHERE CONCAT('CERT-', YEAR(e.completion_date), '-', LPAD(e.id, 6, '0')) = ?
                  AND e.status = 'completed' AND e.certificate_issued = 1";
        $stmt = $conn->prepare($query);
        $stmt->execute([$cert_number]);
        $certificate = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $certificate = null;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Verification - GIRA E-Learning</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
    .verification-container {
        max-width: 600px;
        margin: 3rem auto;
        padding: 2rem;
        text-align: center;
    }
    .verification-result {
        background: white;
        border-radius: 16px;
        padding: 3rem 2rem;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        border: 1px solid #e5e7eb;
    }
    .verification-success {
        border-left: 4px solid #059669;
    }
    .verification-error {
        border-left: 4px solid #dc2626;
    }
    .verification-icon {
        font-size: 4rem;
        margin-bottom: 1.5rem;
    }
    .success-icon {
        color: #059669;
    }
    .error-icon {
        color: #dc2626;
    }
    </style>
</head>
<body>
    <div class="container">
        <div class="verification-container">
            <h1 style="color: #1e40af; margin-bottom: 2rem;">Certificate Verification</h1>
            
            <?php if (!$cert_number): ?>
            <div class="verification-result verification-error">
                <div class="verification-icon error-icon">❌</div>
                <h2 style="color: #dc2626; margin-bottom: 1rem;">No Certificate Number Provided</h2>
                <p style="color: #666;">Please provide a valid certificate number to verify.</p>
            </div>
            
            <?php elseif (!$certificate): ?>
            <div class="verification-result verification-error">
                <div class="verification-icon error-icon">❌</div>
                <h2 style="color: #dc2626; margin-bottom: 1rem;">Certificate Not Found</h2>
                <p style="color: #666; margin-bottom: 1rem;">
                    Certificate number <strong><?php echo htmlspecialchars($cert_number); ?></strong> could not be verified.
                </p>
                <p style="color: #999; font-size: 0.9rem;">
                    This certificate may not exist or may have been revoked.
                </p>
            </div>
            
            <?php else: ?>
            <div class="verification-result verification-success">
                <div class="verification-icon success-icon">✅</div>
                <h2 style="color: #059669; margin-bottom: 2rem;">Certificate Verified Successfully</h2>
                
                <div style="background: #f8f9fa; padding: 2rem; border-radius: 12px; margin-bottom: 2rem;">
                    <h3 style="color: #1e40af; margin-bottom: 1rem;">Certificate Details</h3>
                    
                    <div style="display: grid; gap: 1rem; text-align: left;">
                        <div>
                            <strong>Student Name:</strong><br>
                            <span style="color: #666;"><?php echo htmlspecialchars($certificate['full_name']); ?></span>
                        </div>
                        
                        <div>
                            <strong>Course Title:</strong><br>
                            <span style="color: #666;"><?php echo htmlspecialchars($certificate['course_title']); ?></span>
                        </div>
                        
                        <div>
                            <strong>Completion Date:</strong><br>
                            <span style="color: #666;"><?php echo date('F j, Y', strtotime($certificate['completion_date'])); ?></span>
                        </div>
                        
                        <div>
                            <strong>Issue Date:</strong><br>
                            <span style="color: #666;"><?php echo date('F j, Y', strtotime($certificate['issue_date'])); ?></span>
                        </div>
                        
                        <div>
                            <strong>Certificate Number:</strong><br>
                            <span style="color: #666; font-family: monospace;"><?php echo htmlspecialchars($certificate['certificate_number']); ?></span>
                        </div>
                    </div>
                </div>
                
                <div style="background: #e3f2fd; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
                    <p style="margin: 0; color: #1e40af; font-weight: 600;">
                        🏆 This certificate is authentic and has been issued by GIRA E-Learning Platform
                    </p>
                </div>
            </div>
            <?php endif; ?>
            
            <div style="margin-top: 2rem;">
                <a href="../index.php" class="btn btn-outline">← Back to Home</a>
                <a href="../courses.php" class="btn">Browse Courses</a>
            </div>
        </div>
    </div>
</body>
</html>