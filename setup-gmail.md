# Gmail SMTP Setup for GIRA Learning Platform

## Steps to Enable Email Sending:

### 1. Create/Use Gmail Account
- Use any Gmail account (e.g., your personal Gmail)
- This will be the sender account for all OTP emails

### 2. Enable 2-Factor Authentication
- Go to Google Account settings
- Security → 2-Step Verification → Turn On

### 3. Generate App Password
- Google Account → Security → App passwords
- Select "Mail" and generate password
- Copy the 16-character password

### 4. Update Email Configuration
Edit `config/email.php`:
```php
'smtp_username' => 'youremail@gmail.com',    // Your Gmail
'smtp_password' => 'abcd efgh ijkl mnop',    // Your App Password
```

### 5. How It Works
- Users register with THEIR email (e.g., user@gmail.com)
- System sends OTP FROM your Gmail TO user's email
- User receives OTP in THEIR inbox
- User enters OTP to verify account

### 6. Test
- Register with any email address
- Check that email's inbox for OTP
- Enter OTP to complete registration