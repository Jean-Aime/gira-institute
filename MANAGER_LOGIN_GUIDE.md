# 📘 MANAGER LOGIN & PERMISSIONS GUIDE

## Date: November 8, 2025, 12:49 PM

---

## ✅ How Managers Access the System

### **Important: Managers use the ADMIN panel, not a separate manager panel!**

---

## 🔐 Login Process

### **Step 1: Manager Logs In**
```
URL: http://localhost/new/login.php
Enter: Manager email and password
Result: Redirected to http://localhost/new/admin/dashboard.php
```

### **Step 2: Manager Sees Dashboard**
```
Manager sees ONLY the menu items for permissions they have
If no permissions assigned → Only sees Dashboard and Logout
```

---

## ⚠️ Common Issue: "Redirected to Login"

### **Problem:**
Manager clicks on "Content" or "Courses" → Redirected to login page

### **Cause:**
Manager account exists BUT has NO permissions assigned

### **Solution:**
Admin must assign permissions to the manager

---

## 🔧 How to Fix (Admin Steps)

### **Step 1: Login as Admin**
```
URL: http://localhost/new/login.php
Login with admin credentials
```

### **Step 2: Go to Managers Page**
```
URL: http://localhost/new/admin/managers.php
Or click "Managers" in sidebar
```

### **Step 3: Find the Manager**
```
Look for the manager's card
Shows: Name, Email, Role (Manager)
```

### **Step 4: Edit Permissions**
```
Click "Edit Permissions" button on manager card
Modal opens with permission checkboxes
```

### **Step 5: Assign Permissions**
```
Check the boxes for permissions you want to give:
☑ 🛠️ Manage Services
☑ 📚 Manage Courses
☑ 📁 Manage Categories
☑ 🎥 Manage Videos
☑ 🖼️ Manage Banners
☑ 💰 Manage Orders
☑ 📰 Manage Publications
```

### **Step 6: Save**
```
Click "Update Permissions" button
Success message appears
Manager now has access!
```

---

## 🧪 How to Test

### **Test 1: Check Manager Can Login**
```
1. Logout from admin
2. Login as manager
3. Should see: http://localhost/new/admin/dashboard.php
4. Should see: Sidebar with assigned permissions
```

### **Test 2: Check Manager Can Access Pages**
```
1. Login as manager
2. Click "Courses" in sidebar
3. Should see: Courses list (not login page)
4. Click "Content" on any course
5. Should see: Content page (not login page)
```

### **Test 3: Use Permission Checker**
```
1. Login as manager
2. Go to: http://localhost/new/admin/check-permissions.php
3. Should see: List of assigned permissions
4. Should see: Green ✅ for each permission
```

---

## 📊 What Managers See

### **Manager with NO Permissions:**
```
Sidebar:
📊 Dashboard
🚪 Logout

That's it! No other menu items.
```

### **Manager with Courses Permission:**
```
Sidebar:
📊 Dashboard
📚 Courses
📝 Course Content
🏗️ Course Builder
🚪 Logout
```

### **Manager with Courses + Services:**
```
Sidebar:
📊 Dashboard
📚 Courses
📝 Course Content
🏗️ Course Builder
🛠️ Services
🚪 Logout
```

---

## 🎯 Key Points

### **1. Managers Login to Admin Panel**
- ✅ URL: `http://localhost/new/admin/dashboard.php`
- ❌ NOT: `http://localhost/new/manager/dashboard.php`

### **2. Permissions Must Be Assigned**
- ✅ Admin assigns permissions via Managers page
- ❌ Managers don't automatically have permissions

### **3. Sidebar Shows Only Permitted Items**
- ✅ Manager sees only what they can access
- ❌ Hidden items are not accessible

### **4. No Permissions = Limited Access**
- ✅ Can see dashboard
- ❌ Cannot access any management pages

---

## 🔍 Troubleshooting Checklist

### **Issue: Manager redirected to login**

**Check 1:** Is manager logging in correctly?
```
✅ Using correct email/password
✅ Redirected to admin/dashboard.php after login
```

**Check 2:** Does manager have permissions?
```
✅ Admin has assigned at least one permission
✅ Permission saved successfully
```

**Check 3:** Is permission correct?
```
✅ For courses: needs "manage_courses"
✅ For services: needs "manage_services"
✅ For videos: needs "manage_videos"
```

**Check 4:** Test with permission checker
```
✅ Go to: admin/check-permissions.php
✅ See list of permissions
✅ Verify permission shows green ✅
```

---

## 📞 Quick Fix Steps

### **If Manager Can't Access Courses:**

**Step 1:** Login as admin

**Step 2:** Go to Managers page

**Step 3:** Click "Edit Permissions" on the manager

**Step 4:** Check "📚 Manage Courses"

**Step 5:** Click "Update Permissions"

**Step 6:** Manager logs out and back in

**Step 7:** Manager can now access courses! ✅

---

## ✅ System Architecture

```
Login Page (login.php)
    ↓
Check Role
    ↓
If Admin or Manager → admin/dashboard.php
If Student → student/dashboard.php
    ↓
Manager sees admin panel
    ↓
Sidebar shows only permitted items
    ↓
Permission checks on each page
    ↓
If has permission → Page loads
If no permission → Redirect to login
```

---

## 🎉 Summary

**Managers:**
- ✅ Login to admin panel (same as admin)
- ✅ See permission-based sidebar
- ✅ Can only access pages they have permission for
- ✅ Need permissions assigned by admin

**Admins:**
- ✅ Create manager accounts
- ✅ Assign permissions via Managers page
- ✅ Can edit permissions anytime
- ✅ Full control over manager access

---

**Created by:** Cascade AI Assistant  
**Date:** November 8, 2025  
**Time:** 12:49 PM UTC+02:00
