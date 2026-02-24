# Email Setup Instructions

## 1. Install PHPMailer
Run this command in the project root directory:
```bash
composer install
```

## 2. Configure Email Settings
Edit `includes/email.php` and update these settings:

```php
$mail->Host       = 'smtp.gmail.com';           // Your SMTP server
$mail->Username   = 'baraime450@gmail.com';     // Your email
$mail->Password   = 'cdnw tccy usaz bqld';        // Your app password
```

## 3. Gmail Setup (if using Gmail)
1. Enable 2-Factor Authentication on your Gmail account
2. Generate an App Password:
   - Go to Google Account settings
   - Security → 2-Step Verification → App passwords
   - Generate password for "Mail"
3. Use the generated password in the configuration

## 4. Alternative SMTP Providers
- **SendGrid**: smtp.sendgrid.net (Port 587)
- **Mailgun**: smtp.mailgun.org (Port 587)  
- **Amazon SES**: email-smtp.region.amazonaws.com (Port 587)

## 5. Enable PHPMailer
Uncomment this line in `includes/email.php`:
```php
require_once __DIR__ . '/../vendor/autoload.php';
```

## 6. Test Email
The system will automatically send OTP emails during:
- User registration
- User login (for security)