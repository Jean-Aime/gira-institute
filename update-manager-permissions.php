<?php
// Update specific admin pages to allow manager access

$pages_to_update = [
    'admin/services.php',
    'admin/service-add.php', 
    'admin/service-edit.php',
    'admin/service-requests.php',
    'admin/service-payments.php',
    'admin/publications.php',
    'admin/courses.php',
    'admin/course-add.php',
    'admin/course-edit.php',
    'admin/banners.php',
    'admin/categories.php'
];

$updated_count = 0;

foreach ($pages_to_update as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        
        // Replace checkAdmin() with checkAdminOrManager()
        if (strpos($content, 'checkAdmin()') !== false) {
            $content = str_replace('checkAdmin();', 'checkAdminOrManager();', $content);
            file_put_contents($file, $content);
            $updated_count++;
            echo "Updated: $file<br>";
        }
    }
}

echo "<br><strong>Total files updated for manager access: $updated_count</strong>";
?>