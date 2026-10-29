<?php
/**
 * Retired: the module → unit → header content model this endpoint served.
 *
 * It queried `course_units.module_id`, `course_headers.unit_id` and
 * `user_progress.content_type/content_id/is_completed` — none of which exist.
 * The shipped model is chapters (`course_chapters`) → lessons
 * (`course_lessons`), with completion in `user_section_progress`, and it is
 * served by `backend/api/student/course-player.php`.
 *
 * The only caller was `student/course-learning-auto.php`, itself unreachable
 * and now retired. The URL stays alive so an old client gets a clear answer
 * instead of a 500 or an empty structure it would render as a blank course.
 */

require_once __DIR__ . '/../includes/session.php';

header('Content-Type: application/json');

http_response_code(410);
echo json_encode([
    'error'   => 'This endpoint has been retired.',
    'message' => 'The module/unit/header course structure no longer exists. '
        . 'Course content is served by api/student/course-player.php as chapters and lessons.',
]);
