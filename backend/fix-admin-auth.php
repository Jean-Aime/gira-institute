<?php
$admin_files = [
    'admin/add_course.php',
    'admin/analytics.php', 
    'admin/banners.php',
    'admin/categories.php',
    'admin/chat.php',
    'admin/course-add.php',
    'admin/course-builder-advanced.php',
    'admin/course-builder.php',
    'admin/course-completion-handler.php',
    'admin/course-content-modals.php',
    'admin/course-content-pro.php',
    'admin/course-content.php',
    'admin/course-edit.php',
    'admin/course-progress-dashboard.php',
    'admin/courses.php',
    'admin/enrollments.php',
    'admin/get-course-students.php',
    'admin/get-lesson-content.php',
    'admin/index.php',
    'admin/manage-resources.php',
    'admin/managers.php',
    'admin/orders.php',
    'admin/publications.php',
    'admin/resources.php',
    'admin/service-add.php',
    'admin/service-edit.php',
    'admin/service-payments.php',
    'admin/service-requests.php',
    'admin/service-resources.php',
    'admin/services.php',
    'admin/settings.php',
    'admin/share-admin-resource.php',
    'admin/share-document.php',
    'admin/share-resources.php',
    'admin/simple-content-extractor.php',
    'admin/students.php',
    'admin/team.php',
    'admin/videos.php',
    'admin/zoom-scheduler.php'
];

$auth_code = "<?php\nrequire_once '../includes/session.php';\ncheckAdmin();\n?>\n";

$fixed_count = 0;

foreach ($admin_files as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        
        // Skip if already has authentication
        if (strpos($content, 'checkAdmin()') !== false) {
            continue;
        }
        
        // Add authentication at the beginning
        if (strpos($content, '<?php') === 0) {
            $content = str_replace('<?php', $auth_code, $content);
        } else {
            $content = $auth_code . $content;
        }
        
        file_put_contents($file, $content);
        $fixed_count++;
        echo "Fixed: $file<br>";
    }
}

echo "<br><strong>Total files fixed: $fixed_count</strong>";
?>