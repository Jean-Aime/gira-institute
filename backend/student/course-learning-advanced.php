<?php
/**
 * Retired reader — kept only as a redirect to the canonical lesson player.
 *
 * This page was written against a progress model the database does not have:
 * `user_lesson_progress` and `user_chapter_progress` no longer exist (progress
 * lives in `user_section_progress`), and `course_lessons` has no `course_id`,
 * `is_active` or `lesson_number` column. Every query below it raised a
 * PDOException, so the page was an uncaught 500 the moment a student opened it.
 *
 * Nothing links here. `student/course-pro.php` and the React `/learn/:id`
 * player are the supported readers, and both record lesson completion as a
 * `user_section_progress` row keyed on the lesson id. Rebuilding this page
 * would mean inventing a third progress model for an orphaned duplicate, so
 * the URL is kept alive as a redirect: old bookmarks, emails and certificate
 * links still land somewhere that works.
 *
 *   ?id=<course>  →  course-pro.php?id=<course>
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
