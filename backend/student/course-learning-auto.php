<?php
/**
 * Retired reader — kept only as a redirect to the canonical lesson player.
 *
 * This page rendered a module → unit → header structure fetched from
 * `api/content-api.php`, an endpoint written against `course_units.module_id`,
 * `course_headers.unit_id` and `user_progress.content_type`, none of which
 * exist. It was linked from nowhere and is replaced by `course-pro.php` and the
 * React `/learn/:id` player, which read chapters and lessons.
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

header('Location: course-pro.php?id=' . $course_id, true, $_SERVER['REQUEST_METHOD'] === 'POST' ? 303 : 302);
exit;
