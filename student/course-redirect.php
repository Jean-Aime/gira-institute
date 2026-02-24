<?php
// Redirect old course.php to new professional version
$course_id = isset($_GET['id']) ? $_GET['id'] : '';
$lesson_id = isset($_GET['lesson']) ? $_GET['lesson'] : '';

$redirect_url = '../course-learning-pro.php?id=' . $course_id;
if ($lesson_id) {
    $redirect_url .= '&lesson=' . $lesson_id;
}

header('Location: ' . $redirect_url);
exit();
?>