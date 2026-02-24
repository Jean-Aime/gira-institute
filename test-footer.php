<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Footer Test - GIRA Learning</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div style="min-height: 50vh; display: flex; align-items: center; justify-content: center; background: var(--bg-secondary);">
        <div style="text-align: center;">
            <h1 style="color: var(--text-primary); margin-bottom: 1rem;">Footer Design Test</h1>
            <p style="color: var(--text-secondary);">Scroll down to see the footer with enhanced social media icons</p>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script>
        // Test social media icon functionality
        document.addEventListener('DOMContentLoaded', function() {
            const socialLinks = document.querySelectorAll('.social-link');
            socialLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    // For testing purposes, prevent actual navigation
                    if (this.href.includes('#')) {
                        e.preventDefault();
                        console.log('Social media link clicked:', this.title);
                        alert('Social media link clicked: ' + this.title);
                    }
                });
            });
        });
    </script>
</body>
</html>
</html>