<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/email.php';

$error = '';
$success = '';
$step = $_SESSION['registration_step'] ?? 1;

if ($_POST) {
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($step == 1) {
        // Step 1: Initial registration
        $full_name = $_POST['full_name'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if ($full_name && $email && $password && $confirm_password) {
            if ($password !== $confirm_password) {
                $error = 'Passwords do not match';
            } else {
                // Check if email exists
                $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                
                if ($stmt->fetch()) {
                    $error = 'Email already exists';
                } else {
                    // Generate OTP and store registration data
                    $otp = generateOTP();
                    $otp_expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                    
                    $_SESSION['registration_data'] = [
                        'full_name' => $full_name,
                        'email' => $email,
                        'password' => password_hash($password, PASSWORD_DEFAULT),
                        'otp' => $otp,
                        'otp_expires' => $otp_expires
                    ];
                    
                    // Send OTP email
                    if (sendOTPEmail($email, $otp, $full_name)) {
                        $_SESSION['registration_step'] = 2;
                        $step = 2;
                        $success = 'Verification code sent to your email!';
                    } else {
                        $_SESSION['registration_step'] = 2;
                        $step = 2;
                        $success = 'Email delivery failed. Your verification code is: <strong>' . $otp . '</strong>';
                    }
                }
            }
        } else {
            $error = 'Please fill in all fields';
        }
    } elseif ($step == 2) {
        // Step 2: OTP verification
        $otp = $_POST['otp'] ?? '';
        $reg_data = $_SESSION['registration_data'] ?? null;
        
        if ($otp && $reg_data) {
            if (time() > strtotime($reg_data['otp_expires'])) {
                $error = 'Verification code expired. Please register again.';
                unset($_SESSION['registration_data'], $_SESSION['registration_step']);
                $step = 1;
            } elseif ($otp == $reg_data['otp']) {
                // Create user account
                $username = strtolower(str_replace(' ', '', $reg_data['full_name'])) . rand(100, 999);
                $stmt = $conn->prepare("INSERT INTO users (full_name, email, username, password, role, is_active, email_verified, created_at) VALUES (?, ?, ?, ?, 'student', 1, 1, NOW())");
                
                if ($stmt->execute([$reg_data['full_name'], $reg_data['email'], $username, $reg_data['password']])) {
                    // Auto-login
                    $user_id = $conn->lastInsertId();
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['email'] = $reg_data['email'];
                    $_SESSION['full_name'] = $reg_data['full_name'];
                    $_SESSION['role'] = 'student';
                    
                    unset($_SESSION['registration_data'], $_SESSION['registration_step']);
                    header('Location: student/dashboard.php');
                    exit;
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            } else {
                $error = 'Invalid verification code';
            }
        } else {
            $error = 'Please enter verification code';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign up - GIRA Learning</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
    
    .auth-container {
        min-height: 100vh;
        background: linear-gradient(135deg, #1e3a8a 0%, #3730a3 50%, #581c87 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        position: relative;
        overflow: hidden;
    }
    
    .auth-container::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="%23ffffff" opacity="0.05"/><circle cx="75" cy="75" r="1" fill="%23ffffff" opacity="0.05"/><circle cx="50" cy="10" r="0.5" fill="%23ffffff" opacity="0.03"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
    }
    
    .auth-card {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 24px;
        box-shadow: 0 32px 64px rgba(0, 0, 0, 0.15), 0 0 0 1px rgba(255, 255, 255, 0.1);
        padding: 3rem;
        width: 100%;
        max-width: 480px;
        position: relative;
        z-index: 2;
    }
    
    .brand-header {
        text-align: center;
        margin-bottom: 3rem;
    }
    
    .brand-logo {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.5rem;
        box-shadow: 0 8px 32px rgba(59, 130, 246, 0.3);
    }
    
    .brand-logo i {
        font-size: 2.5rem;
        color: white;
    }
    
    .brand-title {
        font-size: 2.5rem;
        font-weight: 800;
        background: linear-gradient(135deg, #1e40af 0%, #7c3aed 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin-bottom: 0.5rem;
    }
    
    .brand-subtitle {
        color: #64748b;
        font-size: 1.1rem;
        font-weight: 500;
    }
    
    .form-section {
        margin-bottom: 2rem;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
        position: relative;
    }
    
    .form-label {
        display: block;
        margin-bottom: 0.75rem;
        font-weight: 600;
        color: #1e293b;
        font-size: 0.95rem;
    }
    
    .form-input {
        width: 100%;
        padding: 1.25rem 1.5rem;
        border: 2px solid #e2e8f0;
        border-radius: 16px;
        font-size: 1rem;
        font-weight: 500;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        background: #fafafa;
    }
    
    .form-input:focus {
        outline: none;
        border-color: #3b82f6;
        background: white;
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        transform: translateY(-1px);
    }
    
    .btn-auth {
        width: 100%;
        background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
        color: white;
        padding: 1.25rem 2rem;
        border: none;
        border-radius: 16px;
        font-size: 1.1rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 8px 32px rgba(59, 130, 246, 0.3);
        margin-bottom: 1.5rem;
    }
    
    .btn-auth:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 40px rgba(59, 130, 246, 0.4);
    }
    
    .btn-auth:active {
        transform: translateY(0);
    }
    
    .alert {
        padding: 1.25rem 1.5rem;
        border-radius: 16px;
        margin-bottom: 2rem;
        font-weight: 500;
        border: 1px solid;
    }
    
    .alert-error {
        background: linear-gradient(135deg, #fef2f2 0%, #fde8e8 100%);
        color: #dc2626;
        border-color: #fca5a5;
    }
    
    .alert-success {
        background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
        color: #16a34a;
        border-color: #86efac;
    }
    
    .otp-section {
        text-align: center;
        margin-bottom: 2rem;
    }
    
    .otp-display {
        background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
        color: white;
        padding: 2rem;
        border-radius: 20px;
        margin: 2rem 0;
        box-shadow: 0 8px 32px rgba(59, 130, 246, 0.3);
    }
    
    .otp-code {
        font-size: 3rem;
        font-weight: 900;
        letter-spacing: 0.5rem;
        margin: 1rem 0;
        text-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .otp-input {
        text-align: center;
        font-size: 2rem;
        letter-spacing: 1rem;
        font-weight: 700;
        padding: 1.5rem;
    }
    
    .auth-footer {
        text-align: center;
        padding-top: 2rem;
        border-top: 1px solid #e2e8f0;
    }
    
    .auth-footer a {
        color: #3b82f6;
        text-decoration: none;
        font-weight: 600;
        transition: color 0.3s ease;
    }
    
    .auth-footer a:hover {
        color: #1d4ed8;
    }
    
    .resend-section {
        text-align: center;
        margin-top: 2rem;
        padding: 1.5rem;
        background: #f8fafc;
        border-radius: 16px;
    }
    
    .resend-section a {
        color: #3b82f6;
        text-decoration: none;
        font-weight: 600;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    
    .resend-section a:hover {
        background: #e0f2fe;
    }
    
    @media (max-width: 640px) {
        .auth-card { padding: 2rem 1.5rem; margin: 1rem; }
        .brand-title { font-size: 2rem; }
        .otp-code { font-size: 2.5rem; }
    }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="brand-header">
                <div class="brand-logo">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <h1 class="brand-title">GIRA</h1>
                <p class="brand-subtitle">Global Institute of Research & Advisory</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle" style="margin-right: 0.5rem;"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle" style="margin-right: 0.5rem;"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($step == 1): ?>
            <div class="form-section">
                <h2 style="font-size: 1.5rem; font-weight: 700; color: #1e293b; margin-bottom: 2rem; text-align: center;">Create Your Account</h2>
                
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label" for="full_name">
                            <i class="fas fa-user" style="margin-right: 0.5rem; color: #3b82f6;"></i>
                            Full Name
                        </label>
                        <input type="text" id="full_name" name="full_name" class="form-input" placeholder="Enter your full name" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="email">
                            <i class="fas fa-envelope" style="margin-right: 0.5rem; color: #3b82f6;"></i>
                            Email Address
                        </label>
                        <input type="email" id="email" name="email" class="form-input" placeholder="Enter your email" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="password">
                            <i class="fas fa-lock" style="margin-right: 0.5rem; color: #3b82f6;"></i>
                            Password
                        </label>
                        <input type="password" id="password" name="password" class="form-input" placeholder="Create a strong password" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="confirm_password">
                            <i class="fas fa-lock" style="margin-right: 0.5rem; color: #3b82f6;"></i>
                            Confirm Password
                        </label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="Confirm your password" required>
                    </div>
                    
                    <button type="submit" class="btn-auth">
                        <i class="fas fa-user-plus" style="margin-right: 0.75rem;"></i>
                        Create Account
                    </button>
                </form>
            </div>
            <?php else: ?>
            <div class="otp-section">
                <h2 style="font-size: 1.5rem; font-weight: 700; color: #1e293b; margin-bottom: 1rem;">Verify Your Email</h2>
                <p style="color: #64748b; margin-bottom: 2rem;">We sent a verification code to<br><strong style="color: #1e293b;"><?php echo htmlspecialchars($_SESSION['registration_data']['email'] ?? ''); ?></strong></p>
                
                
                
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label" for="otp">
                            <i class="fas fa-key" style="margin-right: 0.5rem; color: #3b82f6;"></i>
                            Verification Code
                        </label>
                        <input type="text" id="otp" name="otp" class="form-input otp-input" placeholder="000000" maxlength="6" required>
                    </div>
                    
                    <button type="submit" class="btn-auth">
                        <i class="fas fa-check-circle" style="margin-right: 0.75rem;"></i>
                        Verify & Continue
                    </button>
                </form>
                
                <div class="resend-section">
                    <p style="margin-bottom: 1rem; color: #64748b;">Didn't receive the code?</p>
                    <a href="?resend=1"><i class="fas fa-redo" style="margin-right: 0.5rem;"></i>Resend Code</a>
                    <span style="margin: 0 1rem; color: #cbd5e1;">|</span>
                    <a href="?"><i class="fas fa-arrow-left" style="margin-right: 0.5rem;"></i>Back to Registration</a>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="auth-footer">
                <p style="color: #64748b;">Already have an account? <a href="login.php">Sign in here</a></p>
            </div>
        </div>
    </div>
    
    <script src="assets/js/main.js"></script>
</body>
</html>