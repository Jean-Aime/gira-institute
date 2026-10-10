<?php
session_start();
require_once 'config/database.php';

$message = '';
if ($_POST) {
    // Handle support request submission
    $name = htmlspecialchars($_POST['name'] ?? '');
    $email = htmlspecialchars($_POST['email'] ?? '');
    $subject = htmlspecialchars($_POST['subject'] ?? '');
    $message_text = htmlspecialchars($_POST['message'] ?? '');
    
    if ($name && $email && $subject && $message_text) {
        $message = '<div class="alert alert-success">Your support request has been submitted. We\'ll get back to you within 24 hours.</div>';
    } else {
        $message = '<div class="alert alert-danger">Please fill in all required fields.</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Support - GIRA E-Learning Platform</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="main-content">
        <div class="container">
            <div class="hero-section-center">
                <h1 class="hero-title">Student Support</h1>
                <p class="hero-subtitle">Get help with your learning journey</p>
            </div>

            <?php echo $message; ?>

            <div class="grid-mission-vision">
                <div class="card">
                    <div class="card-content-large">
                        <h2>Common Student Issues</h2>
                        
                        <div class="margin-bottom">
                            <h4 class="text-primary-blue-weight">Course Access</h4>
                            <p class="text-secondary-small">Having trouble accessing your enrolled courses? Check your enrollment status in your dashboard.</p>
                        </div>
                        
                        <div class="margin-bottom">
                            <h4 class="text-primary-blue-weight">Progress Tracking</h4>
                            <p class="text-secondary-small">Your progress is automatically saved. If you're not seeing updates, try refreshing the page.</p>
                        </div>
                        
                        <div class="margin-bottom">
                            <h4 class="text-primary-blue-weight">Video Playback</h4>
                            <p class="text-secondary-small">Ensure you have a stable internet connection. Try switching to a lower quality if videos are buffering.</p>
                        </div>
                        
                        <div class="margin-bottom">
                            <h4 class="text-primary-blue-weight">Certificate Issues</h4>
                            <p class="text-secondary-small">Certificates are generated after completing 100% of course content. Check your completion status.</p>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-content-large">
                        <h2>Submit Support Request</h2>
                        <form method="POST" class="form">
                            <div class="form-group">
                                <label for="name">Full Name *</label>
                                <input type="text" id="name" name="name" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email Address *</label>
                                <input type="email" id="email" name="email" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="subject">Subject *</label>
                                <select id="subject" name="subject" class="form-control" required>
                                    <option value="">Select an issue</option>
                                    <option value="course_access">Course Access Problem</option>
                                    <option value="progress_issue">Progress Not Updating</option>
                                    <option value="video_problem">Video Playback Issue</option>
                                    <option value="certificate_issue">Certificate Problem</option>
                                    <option value="payment_issue">Payment/Enrollment Issue</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="message">Describe Your Issue *</label>
                                <textarea id="message" name="message" class="form-control" rows="5" placeholder="Please provide as much detail as possible..." required></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Submit Request</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="card section-margin">
                <div class="card-content-large">
                    <h2 class="text-center-margin">Quick Actions</h2>
                    <div class="grid-values">
                        <div class="text-center">
                            <div class="avatar-small">📊</div>
                            <h4>Check Progress</h4>
                            <p class="text-secondary-small">View your course progress and completion status</p>
                            <a href="student/dashboard.php" class="btn btn-outline">Go to Dashboard</a>
                        </div>
                        <div class="text-center">
                            <div class="avatar-small">🎓</div>
                            <h4>Browse Courses</h4>
                            <p class="text-secondary-small">Explore available courses and enroll in new ones</p>
                            <a href="courses.php" class="btn btn-outline">View Courses</a>
                        </div>
                        <div class="text-center">
                            <div class="avatar-small">📜</div>
                            <h4>My Certificates</h4>
                            <p class="text-secondary-small">Download and verify your course certificates</p>
                            <a href="student/certificates.php" class="btn btn-outline">View Certificates</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>