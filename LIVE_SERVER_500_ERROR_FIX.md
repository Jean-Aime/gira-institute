# 🔧 LIVE SERVER 500 ERROR - TROUBLESHOOTING GUIDE

## Issue: HTTP 500 Error on https://gira-institute.com/admin/

---

## ✅ What I Fixed

### **1. Updated admin/index.php**
**Problem:** Old index.php was trying to load non-existent classes  
**Solution:** Changed it to redirect to dashboard.php

**Before:**
```php
require_once '../classes/User.php';  // ❌ File doesn't exist
require_once '../classes/Course.php'; // ❌ File doesn't exist
```

**After:**
```php
header('Location: dashboard.php'); // ✅ Simple redirect
exit();
```

---

## 🔍 Common Causes of 500 Error

### **1. Missing Files**
- Old code references files that don't exist
- Classes not uploaded to server
- Incorrect file paths

### **2. PHP Version Issues**
- Code uses PHP 8+ features on PHP 7 server
- Deprecated functions
- Syntax errors

### **3. File Permissions**
- Incorrect file permissions (should be 644 for files, 755 for folders)
- Server can't read/write files

### **4. .htaccess Issues**
- Syntax errors in .htaccess
- Incompatible directives

### **5. PHP Errors**
- Fatal errors in code
- Missing extensions
- Memory limit exceeded

---

## 📋 Steps to Fix on Live Server

### **Step 1: Enable Error Display (Temporarily)**

Create a file `admin/debug.php`:
```php
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "PHP Version: " . phpversion() . "<br>";
echo "Server: " . $_SERVER['SERVER_SOFTWARE'] . "<br>";

// Test database connection
try {
    require_once '../config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    echo "Database: ✅ Connected<br>";
} catch (Exception $e) {
    echo "Database: ❌ Error - " . $e->getMessage() . "<br>";
}

// Check if files exist
$files = [
    '../config/database.php',
    '../includes/session.php',
    '../includes/manager_permissions.php',
    'dashboard.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "$file: ✅ Exists<br>";
    } else {
        echo "$file: ❌ Missing<br>";
    }
}
?>
```

**Visit:** `https://gira-institute.com/admin/debug.php`  
**This will show:** Exact error messages

---

### **Step 2: Check File Permissions**

**Via FTP/cPanel:**
```
Files should be: 644
Folders should be: 755
```

**Fix permissions:**
```bash
# Via SSH
find /path/to/admin -type f -exec chmod 644 {} \;
find /path/to/admin -type d -exec chmod 755 {} \;
```

---

### **Step 3: Check PHP Version**

**Create:** `admin/phpinfo.php`
```php
<?php
phpinfo();
?>
```

**Visit:** `https://gira-institute.com/admin/phpinfo.php`  
**Check:** PHP version should be 7.4 or higher

**⚠️ Delete this file after checking!**

---

### **Step 4: Check .htaccess**

**Look for .htaccess in admin folder**

**If it exists, temporarily rename it:**
```
.htaccess → .htaccess.bak
```

**Then test:** `https://gira-institute.com/admin/`

**If it works:** .htaccess was the problem

---

### **Step 5: Check Error Logs**

**Via cPanel:**
1. Go to cPanel
2. Click "Error Log" or "Errors"
3. Look for recent 500 errors
4. Check the exact error message

**Via SSH:**
```bash
tail -f /var/log/apache2/error.log
# or
tail -f /home/username/logs/error_log
```

---

### **Step 6: Verify File Upload**

**Check these files exist on live server:**
```
✅ admin/dashboard.php
✅ admin/index.php (updated version)
✅ config/database.php
✅ includes/session.php
✅ includes/manager_permissions.php
```

**Missing files?** Re-upload from local

---

## 🎯 Quick Fix Checklist

### **Fix 1: Update index.php** ✅ (Already done)
```php
<?php
header('Location: dashboard.php');
exit();
?>
```

### **Fix 2: Check database.php**
```php
// Make sure config/database.php has correct credentials
$host = "localhost"; // or your DB host
$db_name = "your_database_name";
$username = "your_db_username";
$password = "your_db_password";
```

### **Fix 3: Check session.php**
```php
// Make sure includes/session.php exists and is correct
<?php
session_start();
// ... rest of code
?>
```

---

## 🔍 Debugging Steps

### **Test 1: Simple PHP File**

**Create:** `admin/test.php`
```php
<?php
echo "PHP is working!";
?>
```

**Visit:** `https://gira-institute.com/admin/test.php`

**If this works:** PHP is fine, issue is in your code  
**If this fails:** Server configuration issue

---

### **Test 2: Database Connection**

**Create:** `admin/test-db.php`
```php
<?php
try {
    require_once '../config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    echo "Database connected successfully!";
} catch (Exception $e) {
    echo "Database error: " . $e->getMessage();
}
?>
```

**Visit:** `https://gira-institute.com/admin/test-db.php`

---

### **Test 3: Session Test**

**Create:** `admin/test-session.php`
```php
<?php
session_start();
echo "Session started successfully!";
echo "<br>Session ID: " . session_id();
?>
```

**Visit:** `https://gira-institute.com/admin/test-session.php`

---

## 📊 Common Error Messages & Solutions

### **Error: "Class 'Database' not found"**
**Solution:** Check config/database.php exists and is uploaded

### **Error: "Call to undefined function"**
**Solution:** Missing PHP extension, contact hosting provider

### **Error: "Permission denied"**
**Solution:** Fix file permissions (644 for files, 755 for folders)

### **Error: "Failed to open stream"**
**Solution:** File path is wrong or file doesn't exist

### **Error: "Headers already sent"**
**Solution:** Remove any output before header() calls

---

## 🎯 Most Likely Causes

### **1. Old index.php (FIXED)**
✅ Updated to redirect to dashboard.php

### **2. Missing Files**
Check if all files are uploaded:
- config/database.php
- includes/session.php
- admin/dashboard.php

### **3. Wrong Database Credentials**
Update config/database.php with live server credentials

### **4. File Permissions**
Set correct permissions via FTP/cPanel

---

## 📞 Next Steps

### **Step 1: Upload Updated Files**
```
1. Upload the updated admin/index.php
2. Make sure all required files are uploaded
3. Check file permissions
```

### **Step 2: Test**
```
Visit: https://gira-institute.com/admin/
Should redirect to: https://gira-institute.com/admin/dashboard.php
```

### **Step 3: If Still 500 Error**
```
1. Create admin/debug.php (code above)
2. Visit it to see exact error
3. Share the error message for specific fix
```

---

## ✅ Files to Check on Live Server

```
✅ admin/index.php (updated - redirects to dashboard)
✅ admin/dashboard.php
✅ config/database.php (correct credentials)
✅ includes/session.php
✅ includes/manager_permissions.php
✅ assets/css/style.css
```

---

## 🔐 Security Note

**After fixing, remove these test files:**
```
❌ admin/debug.php
❌ admin/phpinfo.php
❌ admin/test.php
❌ admin/test-db.php
❌ admin/test-session.php
```

**These files expose sensitive information!**

---

## 📋 Summary

**What was fixed:**
✅ Updated admin/index.php to simple redirect

**What to do next:**
1. Upload updated admin/index.php to live server
2. Test: https://gira-institute.com/admin/
3. If still error, create debug.php and check error message
4. Verify database credentials in config/database.php
5. Check file permissions (644/755)

---

**Most likely the updated index.php will fix the issue!** 🎉

If not, use the debug.php file to see the exact error message.

---

**Created by:** Cascade AI Assistant  
**Date:** November 8, 2025  
**Time:** 1:34 PM UTC+02:00
