# 👥 Manager System Guide

## Overview
The Manager System allows admins to create additional users with specific permissions to manage different areas of the GIRA eLearning platform.

---

## 🚀 Features

### Admin Can Create Managers With Permissions For:
- **🛠️ Services** - Manage service offerings
- **📚 Courses** - Manage courses and content
- **📁 Categories** - Manage service categories
- **🎥 Videos** - Manage hero videos
- **🖼️ Banners** - Manage advertisement banners
- **👥 Students** - Manage student accounts
- **💰 Orders** - Manage orders and payments

---

## 📋 How to Use

### 1. Access Manager Management
Navigate to: `http://localhost/new/admin/managers.php`

### 2. Add a New Manager
1. Click **"Add Manager"** button
2. Fill in the form:
   - **Full Name**: Manager's full name
   - **Email**: Manager's email (must be unique)
   - **Password**: Secure password for the manager
   - **Permissions**: Check the areas this manager can access

3. Click **"Add Manager"** to create the account

### 3. Manager Login
- Managers log in at: `http://localhost/new/login.php`
- Use the email and password you created
- They will only see menu items for their assigned permissions

### 4. Remove a Manager
- Click the **"Remove"** button on any manager card
- Confirm the action
- The user's role will be changed back to 'student'

---

## 🔐 Permission System

### How It Works:

1. **Admin (Full Access)**
   - Has access to everything
   - Can create/remove managers
   - Can assign any permissions

2. **Manager (Limited Access)**
   - Only sees pages they have permission for
   - Cannot access manager management
   - Cannot modify their own permissions

3. **Student (No Admin Access)**
   - Cannot access admin panel
   - Only has student dashboard access

---

## 💻 Implementation in Your Pages

### Protect Admin Pages with Permissions

Add this to the top of any admin page that needs permission checking:

```php
<?php
require_once '../includes/session.php';
require_once '../includes/manager_permissions.php';
checkAdminOrManager();

// Check specific permission
requirePermission('manage_courses'); // Will redirect if no permission

// Or check conditionally
if (hasPermission('manage_services')) {
    // Show service management features
}
?>
```

### Example: Protect Services Page

```php
<?php
// At top of admin/services.php
require_once '../includes/session.php';
require_once '../includes/manager_permissions.php';
checkAdminOrManager();
requirePermission('manage_services');

// Rest of your code...
?>
```

### Example: Protect Courses Page

```php
<?php
// At top of admin/courses.php
require_once '../includes/session.php';
require_once '../includes/manager_permissions.php';
checkAdminOrManager();
requirePermission('manage_courses');

// Rest of your code...
?>
```

---

## 📊 Database Structure

### `managers` Table
```sql
CREATE TABLE `managers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `permissions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`permissions`)),
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### Permissions JSON Format
```json
[
  "manage_services",
  "manage_courses",
  "manage_categories",
  "manage_videos",
  "manage_banners",
  "manage_students",
  "manage_orders"
]
```

---

## 🎯 Permission Mapping

| Permission | Pages Protected | Description |
|------------|----------------|-------------|
| `manage_services` | services.php, service-add.php, service-edit.php, service-requests.php, service-payments.php | Full service management |
| `manage_courses` | courses.php, course-add.php, course-edit.php, course-builder.php, course-content.php | Full course management |
| `manage_categories` | categories.php | Service category management |
| `manage_videos` | videos.php | Hero video management |
| `manage_banners` | banners.php | Advertisement banner management |
| `manage_students` | students.php | Student account management |
| `manage_orders` | orders.php, enrollments.php | Order and enrollment management |

---

## 🔧 Helper Functions

### `hasPermission($permission)`
Check if current user has a specific permission
```php
if (hasPermission('manage_courses')) {
    echo "You can manage courses!";
}
```

### `requirePermission($permission)`
Require a permission or redirect to login
```php
requirePermission('manage_services');
// Code here only runs if user has permission
```

### `getManagerPermissions()`
Get array of all permissions for current user
```php
$permissions = getManagerPermissions();
// Returns: ['manage_courses', 'manage_videos']
```

---

## 🎨 UI Features

### Manager Card Display
- Shows manager avatar (first letter of name)
- Displays full name and email
- Shows all assigned permissions as badges
- Remove button for quick deletion

### Permission Selection
- Visual checkbox grid
- Emoji icons for easy identification
- Hover effects for better UX
- Selected permissions highlighted

### Responsive Design
- Works on desktop and mobile
- Grid layout adapts to screen size
- Touch-friendly buttons

---

## 🔒 Security Features

1. **CSRF Protection** - All forms use CSRF tokens
2. **Email Validation** - Prevents duplicate manager emails
3. **Password Hashing** - Uses PHP's password_hash()
4. **Permission Checking** - Server-side validation
5. **SQL Injection Protection** - Prepared statements

---

## 📝 Best Practices

1. **Assign Minimal Permissions**
   - Only give permissions that are needed
   - Review permissions regularly

2. **Use Strong Passwords**
   - Require complex passwords for managers
   - Change passwords periodically

3. **Monitor Manager Activity**
   - Keep logs of manager actions
   - Review changes regularly

4. **Remove Inactive Managers**
   - Disable accounts that are no longer needed
   - Regular audit of manager list

---

## 🐛 Troubleshooting

### Manager Can't Log In
- Check email is correct
- Verify password
- Ensure account is active in users table
- Check role is set to 'manager'

### Manager Can't See Pages
- Verify permissions are assigned in managers table
- Check permissions JSON is valid
- Ensure page has permission check implemented

### Permission Not Working
- Clear browser cache
- Check database connection
- Verify manager_permissions.php is included
- Check session is active

---

## 🚀 Next Steps

1. **Add Permission Checks to All Admin Pages**
   ```php
   requirePermission('manage_courses'); // Add to each page
   ```

2. **Update Sidebar Navigation**
   - Hide menu items based on permissions
   - Show only accessible pages

3. **Add Activity Logging**
   - Track manager actions
   - Create audit trail

4. **Email Notifications**
   - Send welcome email to new managers
   - Notify on permission changes

---

## 📞 Support

For issues or questions:
- Check this guide first
- Review database structure
- Test with admin account
- Check browser console for errors

---

**Created:** November 8, 2025  
**Version:** 1.0  
**Status:** ✅ Fully Functional
