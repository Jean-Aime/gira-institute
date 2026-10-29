<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/database.php';

$database = new Database();
$conn = $database->getConnection();

$message = '';

// Writes a contact message: require the token from this session's form.
gira_csrf_require(true);

if ($_POST) {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message_text = $_POST['message'] ?? '';
    
    if ($name && $email && $subject && $message_text) {
        try {
            // Create table if it doesn't exist
            $conn->exec("CREATE TABLE IF NOT EXISTS contact_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL,
                subject VARCHAR(500) NOT NULL,
                message TEXT NOT NULL,
                status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
            
            // Insert message
            $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
            $result = $stmt->execute([$name, $email, $subject, $message_text]);
            
            if ($result) {
                $message = 'Thank you for your message! We will get back to you soon. (Message ID: ' . $conn->lastInsertId() . ')';
                // Clear form data after successful submission
                $_POST = [];
            } else {
                $message = 'Failed to save your message. Please try again.';
            }
        } catch (Exception $e) {
            $message = 'Database error: ' . $e->getMessage();
        }
    } else {
        $message = 'Please fill in all fields.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - GIRA Learning</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    .contact-hero {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 6rem 0;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    .contact-hero::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="20" cy="20" r="2" fill="%23ffffff" opacity="0.1"/><circle cx="80" cy="80" r="2" fill="%23ffffff" opacity="0.1"/><circle cx="40" cy="60" r="1" fill="%23ffffff" opacity="0.1"/></svg>');
    }
    .contact-hero h1 {
        font-size: 3.5rem;
        font-weight: 700;
        margin-bottom: 1rem;
        position: relative;
        z-index: 2;
    }
    .contact-hero p {
        font-size: 1.3rem;
        opacity: 0.9;
        max-width: 700px;
        margin: 0 auto;
        position: relative;
        z-index: 2;
    }
    .contact-info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
        margin: 4rem 0;
    }
    .contact-info-card {
        background: white;
        padding: 3rem 2rem;
        border-radius: 20px;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        transition: transform 0.3s ease;
        border: 1px solid #f1f5f9;
    }
    .contact-info-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.15);
    }
    .contact-icon {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.5rem;
        font-size: 2rem;
        color: white;
    }
    .contact-form-section {
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        padding: 4rem 0;
        margin: 4rem 0;
        border-radius: 30px;
    }
    .form-container {
        max-width: 700px;
        margin: 0 auto;
        background: white;
        padding: 3rem;
        border-radius: 20px;
        box-shadow: 0 15px 35px rgba(0,0,0,0.1);
    }
    .form-group {
        margin-bottom: 2rem;
    }
    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: #374151;
    }
    .form-control {
        width: 100%;
        padding: 1rem 1.5rem;
        border: 2px solid #e5e7eb;
        border-radius: 12px;
        font-size: 1rem;
        transition: all 0.3s ease;
    }
    .form-control:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    .btn-submit {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 1rem 2rem;
        border: none;
        border-radius: 12px;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        width: 100%;
    }
    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
    }
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
    }
    .contact-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 3rem;
        align-items: start;
    }
    .map-section {
        margin: 4rem 0;
        background: white;
        padding: 3rem;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    @media (max-width: 768px) {
        .contact-hero { padding: 4rem 0; }
        .contact-hero h1 { font-size: 2.5rem; }
        .contact-hero p { font-size: 1.1rem; }
        .contact-info-grid { grid-template-columns: 1fr; gap: 1.5rem; margin: 2rem 0; }
        .contact-info-card { padding: 2rem 1.5rem; }
        .contact-form-section { padding: 2rem 0; margin: 2rem 0; }
        .form-container { padding: 2rem; margin: 0 1rem; }
        .form-container > div:first-child { margin-bottom: 2rem; }
        .form-container h2 { font-size: 2rem; }
        .form-container p { font-size: 1rem; }
        .map-section { padding: 2rem; margin: 2rem 0; }
        .map-section h2 { font-size: 2rem; }
        .map-section iframe { height: 300px; }
    }
    
    @media (max-width: 600px) {
        .contact-hero h1 { font-size: 2rem; }
        .contact-hero p { font-size: 1rem; }
        .form-container { padding: 1.5rem; }
        .form-row { grid-template-columns: 1fr; gap: 1rem; }
        .contact-grid { grid-template-columns: 1fr; gap: 2rem; }
        .contact-grid > div:last-child iframe { height: 300px; }
        .contact-info-card h3 { font-size: 1.3rem; }
        .contact-info-card p { font-size: 1rem; }
        .map-section { padding: 1.5rem; }
        .map-section > div:last-child > div { flex-direction: column; gap: 1rem; }
    }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Contact Hero -->
    <section class="contact-hero">
        <div class="container">
            <h1><i class="fas fa-envelope" style="margin-right: 1rem;"></i>Get In Touch</h1>
            <p>We welcome your inquiries and look forward to collaborating with you on your next project</p>
        </div>
    </section>

    <main>
        <div class="container">

            <!-- Contact Information -->
            <section>
                <div class="contact-info-grid">
                    <div class="contact-info-card">
                        <div class="contact-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <h3 style="color: #374151; margin-bottom: 1rem; font-size: 1.5rem;">Email Us</h3>
                        <p style="font-size: 1.2rem; margin-bottom: 0.5rem; color: #667eea; font-weight: 600;">info@gira-institute.com</p>
                        <p style="color: #6b7280;">We'll respond within 24 hours</p>
                    </div>
                    
                    <div class="contact-info-card">
                        <div class="contact-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <h3 style="color: #374151; margin-bottom: 1rem; font-size: 1.5rem;">Call Us</h3>
                        <p style="font-size: 1.2rem; margin-bottom: 0.5rem; color: #667eea; font-weight: 600;">+250 788663754</p>
                        <p style="color: #6b7280;">Available Monday - Friday, 8AM - 6PM</p>
                    </div>
                    
                    <div class="contact-info-card">
                        <div class="contact-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <h3 style="color: #374151; margin-bottom: 1rem; font-size: 1.5rem;">Visit Us</h3>
                        <p style="font-size: 1.2rem; margin-bottom: 0.5rem; color: #667eea; font-weight: 600;">Kicukiro District</p>
                        <p style="color: #6b7280;">Kigali, Rwanda - Near Mount Kigali University</p>
                    </div>
                </div>
            </section>

            <!-- Contact Form & Map Section -->
            <section class="contact-form-section">
                <div class="container">
                    <div style="text-align: center; margin-bottom: 3rem;">
                        <h2 style="font-size: 2.5rem; color: #374151; margin-bottom: 1rem;">Get In Touch</h2>
                        <p style="color: #6b7280; font-size: 1.1rem;">Send us a message or visit our office in Kigali, Rwanda</p>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 3rem; align-items: start;" class="contact-grid">
                        <!-- Contact Form -->
                        <div class="form-container" style="margin: 0;">
                            <?php if ($message): ?>
                                <div style="background: #d1fae5; color: #065f46; padding: 1rem; border-radius: 12px; margin-bottom: 2rem; text-align: center;">
                                    <i class="fas fa-check-circle" style="margin-right: 0.5rem;"></i>
                                    <?php echo htmlspecialchars($message); ?>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST"><?php echo gira_csrf_field(); ?>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="name"><i class="fas fa-user" style="margin-right: 0.5rem;"></i>Full Name</label>
                                        <input type="text" id="name" name="name" class="form-control" placeholder="Enter your full name" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="email"><i class="fas fa-envelope" style="margin-right: 0.5rem;"></i>Email Address</label>
                                        <input type="email" id="email" name="email" class="form-control" placeholder="Enter your email" required>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="subject"><i class="fas fa-tag" style="margin-right: 0.5rem;"></i>Subject</label>
                                    <input type="text" id="subject" name="subject" class="form-control" placeholder="What is this about?" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="message"><i class="fas fa-comment" style="margin-right: 0.5rem;"></i>Message</label>
                                    <textarea id="message" name="message" class="form-control" rows="6" placeholder="Tell us more about your inquiry..." required></textarea>
                                </div>
                                
                                <button type="submit" class="btn-submit">
                                    <i class="fas fa-paper-plane" style="margin-right: 0.5rem;"></i>
                                    Send Message
                                </button>
                            </form>
                        </div>
                        
                        <!-- Map Section -->
                        <div>
                            <div style="border-radius: 20px; overflow: hidden; height: 400px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); margin-bottom: 2rem;">
                                <iframe 
                                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3987.5403737785!2d30.13263!3d-1.9441!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x19dca425e1a5c5b5%3A0x8b2f8b2f8b2f8b2f!2sMount%20Kigali%20University!5e0!3m2!1sen!2srw!4v1234567890123" 
                                    width="100%" 
                                    height="400" 
                                    style="border:0;" 
                                    allowfullscreen="" 
                                    loading="lazy" 
                                    referrerpolicy="no-referrer-when-downgrade">
                                </iframe>
                            </div>
                            <div style="padding: 2rem; background: #f8fafc; border-radius: 16px;">
                                <div style="display: flex; flex-direction: column; gap: 1rem;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <i class="fas fa-map-marker-alt" style="color: #667eea;"></i>
                                        <span style="color: #374151; font-weight: 500;">Kicukiro District, Kigali, Rwanda</span>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <i class="fas fa-university" style="color: #667eea;"></i>
                                        <span style="color: #374151; font-weight: 500;">Near Mount Kigali University</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
    
    <script src="assets/js/main.js"></script>
    <script>
    // Form animation
    document.querySelectorAll('.form-control').forEach(input => {
        input.addEventListener('focus', function() {
            this.style.transform = 'scale(1.02)';
        });
        input.addEventListener('blur', function() {
            this.style.transform = 'scale(1)';
        });
    });
    
    // Smooth scroll for contact cards
    document.querySelectorAll('.contact-info-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px) scale(1.02)';
        });
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
    </script>
</body>
</html>