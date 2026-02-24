<?php
session_start();
require_once 'config/database.php';

$message = '';
if ($_POST) {
    // Handle technical support request
    $name = htmlspecialchars($_POST['name'] ?? '');
    $email = htmlspecialchars($_POST['email'] ?? '');
    $issue_type = htmlspecialchars($_POST['issue_type'] ?? '');
    $browser = htmlspecialchars($_POST['browser'] ?? '');
    $device = htmlspecialchars($_POST['device'] ?? '');
    $description = htmlspecialchars($_POST['description'] ?? '');
    
    if ($name && $email && $issue_type && $description) {
        $message = '<div class="alert alert-success">Your technical support request has been submitted. Our technical team will contact you within 4 hours.</div>';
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
    <title>Technical Support - GIRA E-Learning Platform</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="main-content">
        <div class="container">
            <div class="hero-section-center">
                <h1 class="hero-title">Technical Support</h1>
                <p class="hero-subtitle">Resolve technical issues and platform problems</p>
            </div>

            <?php echo $message; ?>

            <div class="card section-margin">
                <div class="card-content-large">
                    <h2>Common Technical Issues</h2>
                    <div class="grid-values">
                        <div class="bg-secondary-padding-small">
                            <h4 class="text-primary-blue-weight">Login Problems</h4>
                            <ul class="list-none">
                                <li class="list-margin">• Clear browser cache and cookies</li>
                                <li class="list-margin">• Try incognito/private browsing mode</li>
                                <li class="list-margin">• Reset your password if needed</li>
                                <li class="list-margin">• Disable browser extensions temporarily</li>
                            </ul>
                        </div>
                        
                        <div class="bg-secondary-padding-small">
                            <h4 class="text-primary-blue-weight">Video Issues</h4>
                            <ul class="list-none">
                                <li class="list-margin">• Check internet connection speed</li>
                                <li class="list-margin">• Update your browser to latest version</li>
                                <li class="list-margin">• Enable JavaScript in browser settings</li>
                                <li class="list-margin">• Try a different browser</li>
                            </ul>
                        </div>
                        
                        <div class="bg-secondary-padding-small">
                            <h4 class="text-primary-blue-weight">Page Loading</h4>
                            <ul class="list-none">
                                <li class="list-margin">• Refresh the page (Ctrl+F5)</li>
                                <li class="list-margin">• Check your internet connection</li>
                                <li class="list-margin">• Disable ad blockers temporarily</li>
                                <li class="list-margin">• Clear browser data</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid-mission-vision">
                <div class="card">
                    <div class="card-content-large">
                        <h2>System Requirements</h2>
                        
                        <div class="margin-bottom-large">
                            <h4 class="text-primary-blue-weight">Supported Browsers</h4>
                            <ul class="list-none">
                                <li class="list-margin">• Chrome 80+ (Recommended)</li>
                                <li class="list-margin">• Firefox 75+</li>
                                <li class="list-margin">• Safari 13+</li>
                                <li class="list-margin">• Edge 80+</li>
                            </ul>
                        </div>
                        
                        <div class="margin-bottom-large">
                            <h4 class="text-primary-blue-weight">Internet Speed</h4>
                            <ul class="list-none">
                                <li class="list-margin">• Minimum: 1 Mbps</li>
                                <li class="list-margin">• Recommended: 5+ Mbps</li>
                                <li class="list-margin">• For HD videos: 10+ Mbps</li>
                            </ul>
                        </div>
                        
                        <div class="margin-bottom-large">
                            <h4 class="text-primary-blue-weight">Device Requirements</h4>
                            <ul class="list-none">
                                <li class="list-margin">• Desktop/Laptop: Windows 10+, macOS 10.14+</li>
                                <li class="list-margin">• Mobile: iOS 12+, Android 8+</li>
                                <li class="list-margin">• RAM: 4GB minimum, 8GB recommended</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-content-large">
                        <h2>Report Technical Issue</h2>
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
                                <label for="issue_type">Issue Type *</label>
                                <select id="issue_type" name="issue_type" class="form-control" required>
                                    <option value="">Select issue type</option>
                                    <option value="login_problem">Login/Authentication Problem</option>
                                    <option value="video_issue">Video Playback Issue</option>
                                    <option value="page_loading">Page Loading Problem</option>
                                    <option value="payment_gateway">Payment Gateway Error</option>
                                    <option value="mobile_app">Mobile App Issue</option>
                                    <option value="browser_compatibility">Browser Compatibility</option>
                                    <option value="other">Other Technical Issue</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="browser">Browser & Version</label>
                                <input type="text" id="browser" name="browser" class="form-control" placeholder="e.g., Chrome 91.0.4472.124">
                            </div>
                            
                            <div class="form-group">
                                <label for="device">Device & OS</label>
                                <input type="text" id="device" name="device" class="form-control" placeholder="e.g., Windows 10, iPhone 12, Samsung Galaxy S21">
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Detailed Description *</label>
                                <textarea id="description" name="description" class="form-control" rows="5" placeholder="Please describe the issue in detail, including steps to reproduce..." required></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Submit Technical Request</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="card section-margin">
                <div class="card-content-large text-center">
                    <h3>Emergency Technical Support</h3>
                    <p class="margin-bottom">For urgent technical issues affecting your learning</p>
                    <div class="grid-values">
                        <div>
                            <h4>📧 Priority Email</h4>
                            <p>tech-support@gira.org</p>
                            <p class="text-light-small">Response within 2 hours</p>
                        </div>
                        <div>
                            <h4>📞 Technical Hotline</h4>
                            <p>+250 788 663 755</p>
                            <p class="text-light-small">Mon-Fri, 8AM-8PM EAT</p>
                        </div>
                        <div>
                            <h4>💬 Live Chat</h4>
                            <p>Available on platform</p>
                            <p class="text-light-small">Real-time assistance</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>