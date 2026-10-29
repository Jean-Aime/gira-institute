<?php
/**
 * Retired reader — kept only as a redirect to the canonical lesson player.
 *
 * This module viewer was written against `user_module_progress`, a table that
 * was never created: progress is recorded per section in
 * `user_section_progress`. It also *invented* five placeholder modules
 * ("Introduction", "Module 1" …) on first open, writing junk `course_modules`
 * rows into every course it touched. Modules were never part of the
 * curriculum, and no table replaced module-level progress.
 *
 * Nothing links here. `student/course-pro.php` and the React `/learn/:id`
 * player are the supported readers, so this URL survives as a redirect rather
 * than as a second, empty progress model:
 *
 *   ?id=<course>&module=N  →  course-pro.php?id=<course>     (module is dropped)
 */

session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($course_id <= 0) {
    header('Location: my-courses-pro.php');
    exit;
}

// 303 after a POST so the browser follows with a GET instead of re-posting.
header('Location: course-pro.php?id=' . $course_id, true, $_SERVER['REQUEST_METHOD'] === 'POST' ? 303 : 302);
exit;
