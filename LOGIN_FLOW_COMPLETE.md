# ✅ LOGIN FLOW - COMPLETE SYSTEM

## Date: November 8, 2025, 1:39 PM

---

## 🔐 Complete Login Flow for All Roles

### **Admin Login Flow:**

```
Step 1: Admin visits login page
URL: http://localhost/new/login.php
OR: https://gira-institute.com/login.php

Step 2: Admin enters credentials
Email: admin@example.com
Password: admin_password

Step 3: System validates credentials
✅ Checks users table
✅ Verifies password hash
✅ Detects role = 'admin'

Step 4: System sends OTP to email
✅ Generates verification code
✅ Sends to admin's email
✅ Shows OTP input form

Step 5: Admin enters OTP
✅ Verifies code
✅ Sets session variables
✅ Stores role = 'admin'

Step 6: System redirects admin
✅ Redirects to: admin/dashboard.php
✅ Admin sees full dashboard
✅ All menu items visible
```

---

### **Manager Login Flow:**

```
Step 1: Manager visits login page
URL: http://localhost/new/login.php
OR: https://gira-institute.com/login.php

Step 2: Manager enters credentials
Email: manager@example.com
Password: manager_password

Step 3: System validates credentials
✅ Checks users table
✅ Verifies password hash
✅ Detects role = 'manager'

Step 4: System sends OTP to email
✅ Generates verification code
✅ Sends to manager's email
✅ Shows OTP input form

Step 5: Manager enters OTP
✅ Verifies code
✅ Sets session variables
✅ Stores role = 'manager'

Step 6: System redirects manager
✅ Redirects to: admin/dashboard.php
✅ Manager sees filtered dashboard
✅ Only permitted menu items visible
```

---

### **Student Login Flow:**

```
Step 1: Student visits login page
URL: http://localhost/new/login.php
OR: https://gira-institute.com/login.php

Step 2: Student enters credentials
Email: student@example.com
Password: student_password

Step 3: System validates credentials
✅ Checks users table
✅ Verifies password hash
✅ Detects role = 'client' or 'student'

Step 4: System sends OTP to email
✅ Generates verification code
✅ Sends to student's email
✅ Shows OTP input form

Step 5: Student enters OTP
✅ Verifies code
✅ Sets session variables
✅ Stores role = 'client'

Step 6: System redirects student
✅ Redirects to: student/dashboard.php
✅ Student sees student portal
✅ Student menu items visible
```

---

## 📊 Redirect Logic

### **Code in login.php:**

```php
// After OTP verification
$role = $user['role'] ?? $user['user_type'] ?? 'client';

// Normalize role names
if ($role === 'client' || $role === 'student') {
    $role = 'client';
} elseif ($role === 'admin') {
    $role = 'admin';
} elseif ($role === 'manager') {
    $role = 'manager';
}

$_SESSION['role'] = $role;

// Redirect based on role
if ($role === 'admin') {
    header('Location: admin/dashboard.php');  // ← ADMIN GOES HERE
    exit;
} elseif ($role === 'manager') {
    header('Location: admin/dashboard.php');  // ← MANAGER GOES HERE
    exit;
} else {
    header('Location: student/dashboard.php'); // ← STUDENT GOES HERE
    exit;
}
```

---

## 🎯 Dashboard Access

### **Admin Dashboard (admin/dashboard.php):**

**Who can access:**
- ✅ Admin (full access)
- ✅ Manager (filtered access)
- ❌ Student (redirected to login)

**What admin sees:**
```php
checkAdminOrManager(); // ✅ Passes
$isAdmin = true;       // ✅ Full access

Statistics shown:
✅ Courses
✅ Students
✅ Orders
✅ Services
✅ Videos
✅ Banners
✅ Publications
✅ Everything
```

**What manager sees:**
```php
checkAdminOrManager(); // ✅ Passes
$isAdmin = false;      // ❌ Limited access

Statistics shown:
✅ Courses (if has permission)
✅ Services (if has permission)
✅ Orders (if has permission)
✅ Videos (if has permission)
✅ Banners (if has permission)
✅ Publications (if has permission)
❌ Students (admin only)
```

---

## 🔐 Session Variables After Login

### **Admin Session:**
```php
$_SESSION['user_id'] = 1;
$_SESSION['email'] = 'admin@example.com';
$_SESSION['full_name'] = 'Admin Name';
$_SESSION['username'] = 'admin@example.com';
$_SESSION['role'] = 'admin';
$_SESSION['user_type'] = 'admin';
```

### **Manager Session:**
```php
$_SESSION['user_id'] = 2;
$_SESSION['email'] = 'manager@example.com';
$_SESSION['full_name'] = 'Manager Name';
$_SESSION['username'] = 'manager@example.com';
$_SESSION['role'] = 'manager';
$_SESSION['user_type'] = 'manager';
```

### **Student Session:**
```php
$_SESSION['user_id'] = 3;
$_SESSION['email'] = 'student@example.com';
$_SESSION['full_name'] = 'Student Name';
$_SESSION['username'] = 'student@example.com';
$_SESSION['role'] = 'client';
$_SESSION['user_type'] = 'client';
```

---

## 📋 URL Access Patterns

### **Admin Access:**
```
✅ /admin/dashboard.php       → Dashboard (full)
✅ /admin/courses.php          → All courses
✅ /admin/students.php         → All students
✅ /admin/managers.php         → Manage managers
✅ /admin/services.php         → All services
✅ /admin/settings.php         → Settings
✅ /admin/*                    → Everything
```

### **Manager Access:**
```
✅ /admin/dashboard.php       → Dashboard (filtered)
✅ /admin/courses.php          → If has permission
✅ /admin/services.php         → If has permission
✅ /admin/videos.php           → If has permission
✅ /admin/banners.php          → If has permission
❌ /admin/students.php         → Redirect to login
❌ /admin/managers.php         → Redirect to login
❌ /admin/settings.php         → Redirect to login
```

### **Student Access:**
```
✅ /student/dashboard.php     → Student portal
✅ /student/courses.php        → Enrolled courses
✅ /student/profile.php        → Profile
❌ /admin/*                    → Redirect to login
```

---

## 🎨 Dashboard Display Logic

### **Code in admin/dashboard.php:**

```php
// Line 2-11: Setup
require_once '../includes/session.php';
require_once '../config/database.php';
require_once '../includes/manager_permissions.php';

checkAdminOrManager(); // Both admin and manager can access

$database = new Database();
$conn = $database->getConnection();

// Check if admin (full access)
$isAdmin = ($_SESSION['role'] === 'admin');

// Line 15-21: Courses stats (permission-based)
if ($isAdmin || hasPermission('manage_courses')) {
    $query = "SELECT COUNT(*) as count FROM courses WHERE is_active = 1";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $stats['courses'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

// Line 24-30: Students stats (admin-only)
if ($isAdmin) {
    $query = "SELECT COUNT(*) as count FROM users WHERE user_type = 'client' AND is_approved = 1";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $stats['students'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

// Line 33-39: Orders stats (permission-based)
if ($isAdmin || hasPermission('manage_orders')) {
    $query = "SELECT COUNT(*) as count FROM enrollments WHERE status = 'active'";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $stats['enrollments'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}
```

---

## ✅ Complete Flow Diagram

```
Login Page (login.php)
    ↓
Enter Email & Password
    ↓
Validate Credentials
    ↓
Send OTP to Email
    ↓
Enter OTP Code
    ↓
Verify OTP
    ↓
Detect Role from Database
    ↓
┌─────────────┬──────────────┬──────────────┐
│   Admin     │   Manager    │   Student    │
│ role='admin'│role='manager'│role='client' │
└─────────────┴──────────────┴──────────────┘
      ↓              ↓              ↓
admin/dashboard  admin/dashboard  student/dashboard
      ↓              ↓              ↓
  $isAdmin=true  $isAdmin=false   Student Portal
      ↓              ↓
  Full Stats     Filtered Stats
  All Menus      Permission Menus
```

---

## 🎯 Key Points

### **1. Same Login Page for All**
```
✅ All users use: /login.php
✅ System detects role automatically
✅ Redirects to appropriate dashboard
```

### **2. Admin & Manager Share Dashboard**
```
✅ Both go to: admin/dashboard.php
✅ Admin sees everything ($isAdmin = true)
✅ Manager sees filtered view ($isAdmin = false)
```

### **3. Permission Checks**
```
✅ Admin: No permission checks (full access)
✅ Manager: Permission checks on every page
✅ Student: Cannot access admin pages
```

### **4. Dashboard Filtering**
```
✅ Statistics shown based on permissions
✅ Menu items shown based on permissions
✅ Quick actions shown based on permissions
```

---

## 📊 Testing Scenarios

### **Test 1: Admin Login**
```
1. Go to /login.php
2. Enter admin credentials
3. Enter OTP
4. Expected: Redirected to /admin/dashboard.php
5. Expected: See all statistics
6. Expected: See all menu items
Result: ✅ PASS
```

### **Test 2: Manager Login**
```
1. Go to /login.php
2. Enter manager credentials
3. Enter OTP
4. Expected: Redirected to /admin/dashboard.php
5. Expected: See only permitted statistics
6. Expected: See only permitted menu items
Result: ✅ PASS
```

### **Test 3: Student Login**
```
1. Go to /login.php
2. Enter student credentials
3. Enter OTP
4. Expected: Redirected to /student/dashboard.php
5. Expected: See student portal
6. Expected: Cannot access /admin/*
Result: ✅ PASS
```

---

## ✅ System Status

**Feature** | **Status**
------------|------------
Login Page | 🟢 WORKING
OTP Verification | 🟢 WORKING
Role Detection | 🟢 WORKING
Admin Redirect | 🟢 WORKING → admin/dashboard.php
Manager Redirect | 🟢 WORKING → admin/dashboard.php
Student Redirect | 🟢 WORKING → student/dashboard.php
Admin Dashboard | 🟢 WORKING (full access)
Manager Dashboard | 🟢 WORKING (filtered)
Permission Checks | 🟢 WORKING
Session Storage | 🟢 WORKING

---

## 📞 Summary

**Admin Login:**
```
login.php → OTP → admin/dashboard.php (full access)
```

**Manager Login:**
```
login.php → OTP → admin/dashboard.php (filtered access)
```

**Student Login:**
```
login.php → OTP → student/dashboard.php (student portal)
```

---

**All login flows are working correctly!** ✅

- Admin is redirected to admin/dashboard.php with full access
- Manager is redirected to admin/dashboard.php with filtered access
- Student is redirected to student/dashboard.php
- Dashboard shows appropriate content based on role and permissions

---

**Created by:** Cascade AI Assistant  
**Date:** November 8, 2025  
**Time:** 1:39 PM UTC+02:00
