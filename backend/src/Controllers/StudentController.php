<?php

declare(strict_types=1);

namespace Gira\Controllers;

use Gira\Core\Audit;
use Gira\Core\Auth;
use Gira\Core\Database;
use Gira\Core\Notify;
use Gira\Core\Reference;
use Gira\Core\Request;
use Gira\Core\Response;
use Gira\Core\Settings;
use Gira\Core\Validator;
use Gira\Services\ProgressService;

/**
 * Student and client portal. Every query is scoped to the authenticated user;
 * staff endpoints live in AdminController.
 */
final class StudentController
{
    public function dashboard(): void
    {
        $user = Auth::requireUser();
        $uid = $user['id'];

        $enrollments = Database::all(
            "SELECT e.id, e.status, e.progress_percentage, e.last_accessed, e.access_granted,
                    c.id AS course_id, c.slug AS course_slug, c.title, c.image_url, c.duration, c.course_level
             FROM enrollments e JOIN courses c ON c.id = e.course_id
             WHERE e.user_id = ? ORDER BY COALESCE(e.last_accessed, e.enrollment_date) DESC",
            [$uid]
        );

        $completedCourses = count(array_filter($enrollments, static fn (array $e): bool => $e['status'] === 'completed'));
        $activeCourses = count(array_filter($enrollments, static fn (array $e): bool => in_array($e['status'], ['active', 'pending'], true)));

        $orders = Database::all(
            'SELECT id, order_type, amount, currency, payment_status, order_status, invoice_number, created_at
             FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 4',
            [$uid]
        );

        $requests = Database::all(
            'SELECT sr.id, sr.title, sr.status, sr.payment_status, sr.created_at, s.name AS service_name
             FROM service_requests sr LEFT JOIN services s ON s.id = sr.service_id
             WHERE sr.user_id = ? ORDER BY sr.created_at DESC LIMIT 4',
            [$uid]
        );

        $upcoming = Database::all(
            "SELECT zc.id, zc.title, zc.scheduled_datetime, zc.duration_minutes, c.title AS course_title
             FROM zoom_classes zc
             JOIN zoom_class_students zcs ON zcs.class_id = zc.id AND zcs.student_id = ?
             JOIN courses c ON c.id = zc.course_id
             WHERE zc.is_active = 1 AND zc.scheduled_datetime >= NOW()
             ORDER BY zc.scheduled_datetime ASC LIMIT 3",
            [$uid]
        );

        $recentActivity = Database::all(
            'SELECT title, message, type, is_read, created_at FROM notifications
             WHERE user_id = ? ORDER BY created_at DESC LIMIT 6',
            [$uid]
        );

        $stats = [
            'enrolled_courses' => count($enrollments),
            'active_courses' => $activeCourses,
            'completed_courses' => $completedCourses,
            'unread_notifications' => (int) Database::scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$uid]),
            'unread_resources' => (int) Database::scalar('SELECT COUNT(*) FROM shared_resources WHERE student_id = ? AND is_read = 0', [$uid]),
            'certificates' => (int) Database::scalar('SELECT COUNT(*) FROM certificates WHERE user_id = ?', [$uid]),
            'total_invested' => (float) Database::scalar("SELECT COALESCE(SUM(amount),0) FROM orders WHERE user_id = ? AND payment_status = 'paid'", [$uid]),
            'pending_service_requests' => (int) Database::scalar("SELECT COUNT(*) FROM service_requests WHERE user_id = ? AND status NOT IN ('completed','cancelled')", [$uid]),
        ];

        Response::json([
            'user' => $user,
            'stats' => $stats,
            'continue_learning' => array_slice($enrollments, 0, 3),
            'recent_orders' => $orders,
            'service_requests' => $requests,
            'upcoming_classes' => $upcoming,
            'activity' => $recentActivity,
        ]);
    }

    public function courses(): void
    {
        $user = Auth::requireUser();
        $rows = Database::all(
            "SELECT e.id AS enrollment_id, e.status, e.progress_percentage, e.access_granted,
                    e.enrollment_date, e.completion_date, e.last_accessed, e.payment_status AS enrollment_payment_status,
                    c.id AS course_id, c.slug AS course_slug, c.title, c.description, c.image_url, c.duration, c.course_level,
                    c.delivery_mode, c.price,
                    (SELECT COUNT(*) FROM course_chapters cc WHERE cc.course_id = c.id AND cc.is_active = 1) AS chapter_count
             FROM enrollments e JOIN courses c ON c.id = e.course_id
             WHERE e.user_id = ? ORDER BY COALESCE(e.last_accessed, e.enrollment_date) DESC",
            [$user['id']]
        );

        Response::json(array_map(static fn (array $r): array => [
            'enrollment_id' => (int) $r['enrollment_id'],
            'course_id' => (int) $r['course_id'],
            'course_slug' => $r['course_slug'] ?? null,
            'title' => $r['title'],
            'summary' => (string) $r['description'],
            'image_url' => $r['image_url'],
            'duration' => $r['duration'],
            'level' => $r['course_level'],
            'delivery_mode' => $r['delivery_mode'] === 'in-person' ? 'physical' : $r['delivery_mode'],
            'price' => (float) $r['price'],
            'status' => $r['status'],
            'payment_status' => $r['enrollment_payment_status'],
            'access_granted' => (bool) $r['access_granted'],
            'progress' => min(100, (int) $r['progress_percentage']),
            'chapter_count' => (int) $r['chapter_count'],
            'enrolled_at' => $r['enrollment_date'],
            'last_accessed' => $r['last_accessed'],
            'completed_at' => $r['completion_date'],
        ], $rows));
    }

    /** Full learning environment: curriculum with content, authorised by enrollment. */
    public function course(array $params): void
    {
        $user = Auth::requireUser();
        $courseId = (int) $params['courseId'];
        $enrollment = $this->enrollment($user['id'], $courseId, true);
        $progress = ProgressService::snapshot($user['id'], $courseId);

        $course = Database::one('SELECT * FROM courses WHERE id = ?', [$courseId]);
        if (!$course) {
            Response::notFound('Course not found.');
        }

        $completedSections = array_column(Database::all(
            'SELECT section_id FROM user_section_progress WHERE user_id = ? AND course_id = ? AND is_completed = 1',
            [$user['id'], $courseId]
        ), 'section_id');
        $completedLessons = array_column(Database::all(
            'SELECT lesson_id FROM user_progress WHERE user_id = ? AND course_id = ?',
            [$user['id'], $courseId]
        ), 'lesson_id');
        $completedModernLessons = array_column(Database::all(
            "SELECT section_id FROM user_section_progress
             WHERE user_id = ? AND course_id = ? AND section_type = 'lesson' AND is_completed = 1",
            [$user['id'], $courseId]
        ), 'section_id');
        $completedLessonIds = array_values(array_unique(array_map(
            'intval',
            array_merge($completedLessons, $completedModernLessons)
        )));

        $chapters = Database::all(
            'SELECT id, chapter_number, title, description, content, learning_objectives FROM course_chapters
             WHERE course_id = ? AND is_active = 1 ORDER BY display_order ASC, chapter_number ASC, id ASC',
            [$courseId]
        );

        $resources = Database::all(
            'SELECT r.id, r.chapter_id, r.lesson_id, r.title, r.description, r.resource_type, r.file_id,
                    r.external_url, r.is_downloadable, f.original_name AS file_name
             FROM course_resources r LEFT JOIN uploaded_files f ON f.id = r.file_id
             WHERE r.course_id = ? ORDER BY r.display_order, r.id',
            [$courseId]
        );
        $chapterResources = [];
        $courseResources = [];
        foreach ($resources as $resource) {
            if ($resource['chapter_id'] !== null) {
                $chapterResources[(int) $resource['chapter_id']][] = $resource;
            } else {
                $courseResources[] = $resource;
            }
        }

        $curriculum = [];
        foreach ($chapters as $chapter) {
            $lessons = Database::all(
                'SELECT id, title, content, video_url, duration, is_required, is_published
                 FROM course_lessons WHERE chapter_id = ? ORDER BY display_order ASC, id ASC',
                [(int) $chapter['id']]
            );
            $subheaders = Database::all(
                'SELECT id, subheader_number, title, content FROM course_subheaders
                 WHERE chapter_id = ? AND is_active = 1 ORDER BY display_order, id',
                [(int) $chapter['id']]
            );
            $state = $progress['chapters'][(int) $chapter['id']] ?? ['completed' => false, 'locked' => false, 'quizzes' => []];

            $curriculum[] = [
                'id' => (int) $chapter['id'],
                'number' => (int) $chapter['chapter_number'],
                'title' => $chapter['title'],
                'summary' => (string) $chapter['description'],
                'content' => (string) ($chapter['content'] ?? ''),
                'objectives' => ProgressService::listValue($chapter['learning_objectives'] ?? null),
                'completed' => (bool) ($state['completed'] ?? false),
                'locked' => (bool) ($state['locked'] ?? false),
                'lessons' => array_map(static fn (array $l): array => [
                    'id' => (int) $l['id'],
                    'title' => $l['title'],
                    'content' => (string) ($l['content'] ?? ''),
                    'video_url' => $l['video_url'],
                    'duration' => $l['duration'] !== null ? (int) $l['duration'] : null,
                    'is_required' => (int) $l['is_required'] === 1,
                    'is_published' => (int) $l['is_published'] === 1,
                ], $lessons),
                'subheaders' => array_map(static fn (array $s): array => [
                    'id' => (int) $s['id'],
                    'number' => $s['subheader_number'] !== null ? (int) $s['subheader_number'] : null,
                    'title' => $s['title'],
                    'content' => (string) ($s['content'] ?? ''),
                    'completed' => in_array((int) $s['id'], array_map('intval', $completedSections), true),
                ], $subheaders),
                'quizzes' => array_values((array) ($state['quizzes'] ?? [])),
                'resources' => $chapterResources[(int) $chapter['id']] ?? [],
            ];
        }

        $quizzes = [];
        foreach ($progress['final_quizzes'] as $finalQuiz) {
            $quizzes[] = $this->quizPayload((int) $finalQuiz['id'], false);
        }
        foreach ($curriculum as $chapter) {
            foreach ($chapter['quizzes'] as $quiz) {
                $quizzes[] = $this->quizPayload((int) $quiz['id'], false);
            }
        }

        // Legacy chapter/lesson pair.
        if ($curriculum === []) {
            $legacy = Database::all(
                'SELECT id, title, description FROM chapters WHERE course_id = ? AND is_active = 1 ORDER BY display_order, id',
                [$courseId]
            );
            foreach ($legacy as $chapter) {
                $lessons = Database::all(
                    'SELECT id, title, content, video_url, duration FROM lessons WHERE chapter_id = ? AND is_active = 1 ORDER BY display_order, id',
                    [(int) $chapter['id']]
                );
                $curriculum[] = [
                    'id' => (int) $chapter['id'],
                    'number' => 0,
                    'title' => $chapter['title'],
                    'summary' => (string) $chapter['description'],
                    'content' => '',
                    'completed' => false,
                    'lessons' => array_map(static fn (array $l): array => [
                        'id' => (int) $l['id'],
                        'title' => $l['title'],
                        'content' => (string) ($l['content'] ?? ''),
                        'video_url' => $l['video_url'],
                        'duration' => $l['duration'] !== null ? (int) $l['duration'] : null,
                    ], $lessons),
                    'subheaders' => [],
                    'quizzes' => [],
                ];
            }
        }

        Response::json([
            'course' => [
                'id' => (int) $course['id'],
                'slug' => $course['slug'] ?? null,
                'title' => $course['title'],
                'description' => (string) ($course['detailed_description'] ?: $course['description']),
                'image_url' => $course['image_url'],
                'duration' => $course['duration'],
                'level' => $course['course_level'],
                'delivery_mode' => $course['delivery_mode'] === 'in-person' ? 'physical' : $course['delivery_mode'],
                'learning_objectives' => CatalogController::listValue($course['learning_objectives']),
            ],
            'enrollment' => [
                'id' => (int) $enrollment['id'],
                'status' => $progress['status'],
                'progress' => $progress['percentage'],
                'completed_at' => $progress['completed_at'],
                'certificate_issued' => (bool) $enrollment['certificate_issued'],
            ],
            'progress' => $progress,
            'curriculum' => $curriculum,
            'final_assessments' => $progress['final_quizzes'],
            'quizzes' => $quizzes,
            'resources' => $courseResources,
            'attempts' => ProgressService::attemptSummary($user['id'], $courseId),
            'completed_lesson_ids' => $completedLessonIds,
        ]);
    }

    public function lesson(array $params): void
    {
        $user = Auth::requireUser();
        $lesson = Database::one(
            'SELECT cl.id, cl.chapter_id, cl.title, cl.content, cl.video_url, cl.duration,
                    cc.course_id, "course_lesson" AS source
             FROM course_lessons cl
             JOIN course_chapters cc ON cc.id = cl.chapter_id
             WHERE cl.id = ? LIMIT 1',
            [(int) $params['lessonId']]
        );
        if (!$lesson) {
            // Legacy lessons table.
            $lesson = Database::one(
                'SELECT l.id, l.chapter_id, l.title, l.content, l.video_url, l.duration,
                        COALESCE(cc.course_id, ch.course_id) AS course_id, "lesson" AS source
                 FROM lessons l
                 LEFT JOIN course_chapters cc ON cc.id = l.chapter_id
                 LEFT JOIN chapters ch ON ch.id = l.chapter_id
                 WHERE l.id = ? LIMIT 1',
                [(int) $params['lessonId']]
            );
        }
        if (!$lesson || (int) $lesson['course_id'] <= 0) {
            Response::notFound('Lesson not found.');
        }
        $this->enrollment($user['id'], (int) $lesson['course_id'], true);
        ProgressService::recordAccess($user['id'], (int) $lesson['course_id'], (int) $lesson['id'], 'lesson');

        $quiz = $lesson['source'] === 'course_lesson'
            ? Database::one('SELECT id FROM quizzes WHERE course_lesson_id = ? AND is_active = 1 LIMIT 1', [(int) $lesson['id']])
            : Database::one('SELECT id FROM quizzes WHERE lesson_id = ? AND is_active = 1 LIMIT 1', [(int) $lesson['id']]);

        Response::json([
            'lesson' => [
                'id' => (int) $lesson['id'],
                'title' => $lesson['title'],
                'content' => (string) ($lesson['content'] ?? ''),
                'video_url' => $lesson['video_url'],
                'duration' => $lesson['duration'] !== null ? (int) $lesson['duration'] : null,
            ],
            'quiz' => $quiz ? $this->quizPayload((int) $quiz['id'], false) : null,
        ]);
    }

    public function completeSection(array $params): void
    {
        $user = Auth::requireUser();
        $type = (string) $params['type'];
        if (!in_array($type, ['chapter', 'subheader', 'lesson'], true)) {
            Response::error('Unsupported section type.', 400);
        }
        $sectionId = (int) $params['sectionId'];

        [$courseId, $title] = $this->sectionCourse($type, $sectionId);
        $this->enrollment($user['id'], $courseId, true);

        $completed = (bool) Request::input('completed', true);

        if ($type === 'lesson') {
            try {
                $snapshot = ProgressService::markLesson($user['id'], $courseId, $sectionId, $completed);
            } catch (\RuntimeException $e) {
                Response::error($e->getMessage(), 409);
            }
            Audit::log($user['id'], 'learning.lesson_' . ($completed ? 'completed' : 'reopened'), 'course', $courseId, ['lesson_id' => $sectionId]);
            Response::json(['progress' => $snapshot]);
        }

        // Modern and legacy lesson tables can share numeric ids: resolve the
        // curriculum the section actually belongs to before writing progress.
        $modernLesson = $type === 'lesson'
            && (bool) Database::scalar('SELECT id FROM course_lessons WHERE id = ? LIMIT 1', [$sectionId]);
        $legacyLesson = $type === 'lesson' && !$modernLesson
            && (bool) Database::scalar('SELECT id FROM lessons WHERE id = ? LIMIT 1', [$sectionId]);

        if ($legacyLesson) {
            if ($completed) {
                $exists = Database::scalar(
                    'SELECT id FROM user_progress WHERE user_id = ? AND lesson_id = ? LIMIT 1',
                    [$user['id'], $sectionId]
                );
                if (!$exists) {
                    Database::insert('user_progress', [
                        'user_id' => $user['id'],
                        'course_id' => $courseId,
                        'lesson_id' => $sectionId,
                        'completed_at' => date('Y-m-d H:i:s'),
                        'progress_percentage' => 100,
                        'time_spent' => 0,
                    ]);
                }
            } else {
                Database::execute('DELETE FROM user_progress WHERE user_id = ? AND lesson_id = ?', [$user['id'], $sectionId]);
            }
        } else {
            $existing = Database::one(
                'SELECT id FROM user_section_progress WHERE user_id = ? AND section_id = ? AND section_type = ? LIMIT 1',
                [$user['id'], $sectionId, $type]
            );
            if ($existing) {
                Database::update('user_section_progress', [
                    'is_completed' => $completed ? 1 : 0,
                    'completed_at' => $completed ? date('Y-m-d H:i:s') : null,
                    'last_accessed' => date('Y-m-d H:i:s'),
                ], 'id = ?', [(int) $existing['id']]);
            } else {
                Database::insert('user_section_progress', [
                    'user_id' => $user['id'],
                    'course_id' => $courseId,
                    'section_id' => $sectionId,
                    'section_type' => $type,
                    'is_completed' => $completed ? 1 : 0,
                    'completed_at' => $completed ? date('Y-m-d H:i:s') : null,
                    'time_spent' => 0,
                    'last_accessed' => date('Y-m-d H:i:s'),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        $progress = ProgressService::snapshot($user['id'], $courseId);
        Audit::log($user['id'], 'learning.section_completed', 'course', $courseId, ['section' => $title]);

        Response::json(['progress' => $progress]);
    }

    /**
     * Open (or resume) a timed attempt session. The server records the start
     * time; the browser only displays a countdown.
     */
    public function startQuiz(array $params): void
    {
        $user = Auth::requireUser();
        $quizId = (int) $params['quizId'];
        $quiz = Database::one('SELECT * FROM quizzes WHERE id = ? AND is_active = 1 AND is_published = 1', [$quizId]);
        if (!$quiz) {
            Response::notFound('Quiz not found.');
        }
        $courseId = $this->quizCourseId($quiz);
        if ($courseId <= 0) {
            Response::error('This quiz is not attached to an accessible course.', 409);
        }
        $this->enrollment($user['id'], $courseId, true);

        $snapshot = ProgressService::snapshot($user['id'], $courseId, false);
        $chapterId = $quiz['chapter_id'] !== null ? (int) $quiz['chapter_id'] : null;
        if ($chapterId !== null && ($snapshot['chapters'][$chapterId]['locked'] ?? false)) {
            Response::error('This chapter is locked until the required assessment in the previous chapter is passed.', 409);
        }

        $attempts = (int) Database::scalar('SELECT COUNT(*) FROM user_quiz_attempts WHERE user_id = ? AND quiz_id = ?', [$user['id'], $quizId]);
        if ((int) $quiz['max_attempts'] > 0 && $attempts >= (int) $quiz['max_attempts']) {
            Response::error('You have used all available attempts for this assessment.', 409);
        }

        $limit = max(0, (int) $quiz['time_limit']);
        $now = time();
        $session = Database::one(
            'SELECT * FROM user_quiz_sessions WHERE user_id = ? AND quiz_id = ? AND submitted_at IS NULL ORDER BY id DESC LIMIT 1',
            [$user['id'], $quizId]
        );
        if ($session && $limit > 0 && $session['expires_at'] !== null && strtotime((string) $session['expires_at']) <= $now) {
            // Close the abandoned session and open a fresh attempt in the same
            // request, so an expired countdown never leaves the student stuck.
            Database::update('user_quiz_sessions', ['submitted_at' => date('Y-m-d H:i:s', $now)], 'id = ?', [(int) $session['id']]);
            $session = null;
        }

        if (!$session) {
            $sessionId = Database::insert('user_quiz_sessions', [
                'user_id' => $user['id'],
                'quiz_id' => $quizId,
                'course_id' => $courseId,
                'attempt_number' => $attempts + 1,
                'started_at' => date('Y-m-d H:i:s', $now),
                'expires_at' => $limit > 0 ? date('Y-m-d H:i:s', $now + ($limit * 60)) : null,
                'created_at' => date('Y-m-d H:i:s', $now),
            ]);
            $session = Database::one('SELECT * FROM user_quiz_sessions WHERE id = ?', [$sessionId]);
        }

        $expires = $session['expires_at'] !== null ? strtotime((string) $session['expires_at']) : null;
        Response::json([
            'session_id' => (int) $session['id'],
            'attempt_number' => (int) $session['attempt_number'],
            'started_at' => $session['started_at'],
            'expires_at' => $session['expires_at'],
            'remaining_seconds' => $expires !== null ? max(0, $expires - $now) : null,
            'time_limit' => $limit,
        ]);
    }

    public function submitQuiz(array $params): void
    {
        $user = Auth::requireUser();
        $quizId = (int) $params['quizId'];
        $quiz = Database::one('SELECT * FROM quizzes WHERE id = ? AND is_active = 1 AND is_published = 1', [$quizId]);
        if (!$quiz) {
            Response::notFound('Quiz not found.');
        }
        $courseId = $this->quizCourseId($quiz);
        if ($courseId <= 0) {
            Response::error('This quiz is not attached to an accessible course.', 409);
        }
        $this->enrollment($user['id'], $courseId, true);

        $snapshot = ProgressService::snapshot($user['id'], $courseId, false);
        $chapterId = $quiz['chapter_id'] !== null ? (int) $quiz['chapter_id'] : null;
        if ($chapterId !== null && ($snapshot['chapters'][$chapterId]['locked'] ?? false)) {
            Response::error('This chapter is locked until the required assessment in the previous chapter is passed.', 409);
        }

        $attempts = (int) Database::scalar('SELECT COUNT(*) FROM user_quiz_attempts WHERE user_id = ? AND quiz_id = ?', [$user['id'], $quizId]);
        if ((int) $quiz['max_attempts'] > 0 && $attempts >= (int) $quiz['max_attempts']) {
            Response::error('You have used all available attempts for this assessment.', 409);
        }

        // Timed assessments: the session opened by /start is authoritative.
        $session = null;
        $timeTaken = max(0, (int) Request::input('time_taken', 0));
        if ((int) $quiz['time_limit'] > 0) {
            $session = Database::one(
                'SELECT * FROM user_quiz_sessions WHERE user_id = ? AND quiz_id = ? AND submitted_at IS NULL ORDER BY id DESC LIMIT 1',
                [$user['id'], $quizId]
            );
            if (!$session) {
                Response::error('Start the assessment before submitting your answers.', 409);
            }
            $expires = $session['expires_at'] !== null ? strtotime((string) $session['expires_at']) : false;
            if ($expires !== false && $expires < time()) {
                Database::update('user_quiz_sessions', ['submitted_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $session['id']]);
                Response::error('The time limit for this attempt has expired. Start a new attempt.', 409);
            }
            $timeTaken = max(0, time() - (int) strtotime((string) $session['started_at']));
        }

        $answers = Request::input('answers', []);
        if (!is_array($answers)) {
            Response::error('Answers must be submitted as a question/answer map.', 422);
        }

        $questions = Database::all(
            'SELECT id, question_type, points FROM quiz_questions WHERE quiz_id = ? ORDER BY display_order, id',
            [$quizId]
        );
        if ($questions === []) {
            Response::error('This assessment has no questions yet.', 409);
        }

        $score = 0.0;
        $maxScore = 0;
        $results = [];
        $pending = false;
        $storedAnswers = [];
        $normalise = static fn (string $value): string => mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $value)));

        foreach ($questions as $question) {
            $qid = (int) $question['id'];
            $points = max(1, (int) $question['points']);
            $maxScore += $points;
            $type = (string) $question['question_type'];
            $raw = $answers[$qid] ?? ($answers[(string) $qid] ?? null);

            if ($type === 'short_answer') {
                $text = is_array($raw) ? trim((string) ($raw['text'] ?? '')) : trim((string) ($raw ?? ''));
                $storedAnswers[$qid] = $text;
                $accepted = Database::all('SELECT answer_text FROM quiz_answers WHERE question_id = ? AND is_correct = 1', [$qid]);
                $matched = false;
                foreach ($accepted as $option) {
                    if ($normalise((string) $option['answer_text']) === $normalise($text)) {
                        $matched = true;
                        break;
                    }
                }
                if (!$matched) {
                    $pending = true;
                } else {
                    $score += $points;
                }
                $results[] = [
                    'question_id' => $qid,
                    'type' => $type,
                    'answer' => $text,
                    'awarded' => $matched ? $points : 0,
                    'points' => $points,
                    'correct' => $matched,
                    'requires_review' => !$matched,
                ];
                continue;
            }

            $selected = (int) (is_array($raw) ? ($raw['option_id'] ?? 0) : ($raw ?? 0));
            $storedAnswers[$qid] = $selected;
            $correct = (bool) Database::scalar(
                'SELECT id FROM quiz_answers WHERE id = ? AND question_id = ? AND is_correct = 1',
                [$selected, $qid]
            );
            if ($correct) {
                $score += $points;
            }
            $results[] = [
                'question_id' => $qid,
                'type' => $type,
                'selected_answer_id' => $selected,
                'awarded' => $correct ? $points : 0,
                'points' => $points,
                'correct' => $correct,
            ];
        }

        $percentage = $maxScore > 0 ? round(($score / $maxScore) * 100, 2) : 0.0;
        $passed = !$pending && $percentage >= (float) $quiz['passing_score'];
        $attemptNumber = $attempts + 1;

        $attemptId = Database::insert('user_quiz_attempts', [
            'user_id' => $user['id'],
            'quiz_id' => $quizId,
            'course_id' => $courseId,
            'chapter_id' => $chapterId,
            'score' => $score,
            'max_score' => $maxScore,
            'percentage' => $percentage,
            'answers' => json_encode($storedAnswers, JSON_UNESCAPED_UNICODE),
            'time_taken' => $timeTaken,
            'attempt_number' => $attemptNumber,
            'passed' => $passed ? 1 : 0,
            'status' => $pending ? 'pending_review' : 'graded',
            'completed_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        if ($session !== null) {
            Database::update('user_quiz_sessions', ['submitted_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $session['id']]);
        }

        if ($pending) {
            $quizTitle = (string) $quiz['title'];
            Notify::user(
                $user['id'],
                'Assessment submitted for review',
                'Your answers for "' . $quizTitle . '" were received. A reviewer will mark them shortly.',
                'assessment',
                Notify::learnLink($courseId),
                $quizId,
                'quiz'
            );
            Notify::courseStaff(
                $courseId,
                'Assessment awaiting marking',
                $user['full_name'] . ' submitted "' . $quizTitle . '" for manual marking.',
                'assessment'
            );
        }

        ProgressService::recordAccess($user['id'], $courseId, $quizId, 'quiz');
        $progress = ProgressService::snapshot($user['id'], $courseId);
        Audit::log($user['id'], 'learning.quiz_submitted', 'quiz', $quizId, [
            'attempt' => $attemptNumber,
            'pending_review' => $pending,
            'percentage' => $percentage,
        ]);

        $showResults = (int) $quiz['show_results'] === 1;
        Response::json([
            'attempt_id' => $attemptId,
            'attempt' => $attemptNumber,
            'submitted' => true,
            'pending_review' => $pending,
            'show_results' => $showResults,
            'score' => $showResults ? $score : null,
            'max_score' => $showResults ? $maxScore : null,
            'percentage' => $showResults ? $percentage : null,
            'passed' => $showResults ? $passed : null,
            'passing_score' => (int) $quiz['passing_score'],
            'results' => $showResults ? $results : [],
            'progress' => $progress,
        ], 201);
    }

    /** Current authoritative progress for one enrolled course. */
    public function progress(array $params): void
    {
        $user = Auth::requireUser();
        $courseId = (int) $params['courseId'];
        $this->enrollment($user['id'], $courseId, true);
        Response::json(ProgressService::snapshot($user['id'], $courseId));
    }

    /** Remember the last learning activity for resume across devices. */
    public function recordAccess(array $params): void
    {
        $user = Auth::requireUser();
        $courseId = (int) $params['courseId'];
        $this->enrollment($user['id'], $courseId, true);
        $data = Request::body();
        $type = (string) ($data['type'] ?? (isset($data['quiz_id']) ? 'quiz' : 'lesson'));
        if (!in_array($type, ['lesson', 'chapter', 'quiz'], true)) {
            Response::error('Unsupported learning activity.', 422);
        }
        $sectionId = (int) ($data['section_id'] ?? ($type === 'quiz' ? ($data['quiz_id'] ?? 0) : ($data['lesson_id'] ?? 0)));
        if ($sectionId <= 0) {
            Response::error('A learning activity is required.', 422);
        }
        $belongs = match ($type) {
            'lesson' => Database::scalar(
                'SELECT cl.id FROM course_lessons cl JOIN course_chapters cc ON cc.id = cl.chapter_id WHERE cl.id = ? AND cc.course_id = ?',
                [$sectionId, $courseId]
            ),
            'chapter' => Database::scalar('SELECT id FROM course_chapters WHERE id = ? AND course_id = ?', [$sectionId, $courseId]),
            'quiz' => Database::scalar('SELECT id FROM quizzes WHERE id = ? AND (course_id = ? OR course_id IS NULL)', [$sectionId, $courseId]),
            default => null,
        };
        if (!$belongs) {
            Response::notFound('This learning activity does not belong to the course.');
        }
        ProgressService::recordAccess($user['id'], $courseId, $sectionId, $type);
        Response::json(['recorded' => true]);
    }

    /** Explicit lesson completion endpoint used by the learning environment. */
    public function completeLesson(array $params): void
    {
        $user = Auth::requireUser();
        $lessonId = (int) $params['lessonId'];
        $lesson = Database::one(
            'SELECT cl.id, cc.course_id FROM course_lessons cl JOIN course_chapters cc ON cc.id = cl.chapter_id WHERE cl.id = ?',
            [$lessonId]
        );
        if (!$lesson) {
            $lesson = Database::one(
                'SELECT l.id, c.course_id FROM lessons l JOIN chapters c ON c.id = l.chapter_id WHERE l.id = ?',
                [$lessonId]
            );
        }
        if (!$lesson) {
            Response::notFound('Lesson not found.');
        }
        $courseId = (int) $lesson['course_id'];
        $this->enrollment($user['id'], $courseId, true);
        $completed = (bool) Request::input('completed', true);
        try {
            $snapshot = ProgressService::markLesson($user['id'], $courseId, $lessonId, $completed);
        } catch (\RuntimeException $e) {
            Response::error($e->getMessage(), 409);
        }
        Audit::log($user['id'], 'learning.lesson_' . ($completed ? 'completed' : 'reopened'), 'course', $courseId, ['lesson_id' => $lessonId]);
        Response::json(['progress' => $snapshot]);
    }

    /** Assessment payload for a student, honouring randomisation and lock rules. */
    public function quiz(array $params): void
    {
        $user = Auth::requireUser();
        $quiz = Database::one('SELECT * FROM quizzes WHERE id = ? AND is_active = 1 AND is_published = 1', [(int) $params['quizId']]);
        if (!$quiz) {
            Response::notFound('Assessment not found.');
        }
        $courseId = $this->quizCourseId($quiz);
        if ($courseId <= 0) {
            Response::error('This assessment is not attached to an accessible course.', 409);
        }
        $this->enrollment($user['id'], $courseId, true);
        $snapshot = ProgressService::snapshot($user['id'], $courseId, false);
        $chapterId = $quiz['chapter_id'] !== null ? (int) $quiz['chapter_id'] : null;
        if ($chapterId !== null && ($snapshot['chapters'][$chapterId]['locked'] ?? false)) {
            Response::error('This chapter is locked until the required assessment in the previous chapter is passed.', 409);
        }
        // Ordering (when randomisation is enabled) is already applied by
        // quizPayload using a per-student, per-attempt seed. Shuffling again
        // here would make the order change on every page load.
        $payload = $this->quizPayload((int) $quiz['id'], false);
        $attempts = ProgressService::attemptSummary($user['id'], $courseId)[(int) $quiz['id']] ?? null;
        $payload['instructions'] = $quiz['instructions'];
        $payload['attempts_used'] = (int) ($attempts['attempts'] ?? 0);
        $payload['attempts_remaining'] = (int) $quiz['max_attempts'] > 0
            ? max(0, (int) $quiz['max_attempts'] - (int) ($attempts['attempts'] ?? 0))
            : null;
        $payload['passed'] = (bool) ($attempts['passed'] ?? false);
        $payload['best_percentage'] = (float) ($attempts['best_percentage'] ?? 0);
        $payload['chapter_id'] = $chapterId;
        Response::json($payload);
    }

    /** Attempt history for one assessment, scoped to the signed-in student. */
    public function quizAttempts(array $params): void
    {
        $user = Auth::requireUser();
        $quiz = Database::one('SELECT id, course_id FROM quizzes WHERE id = ?', [(int) $params['quizId']]);
        if (!$quiz) {
            Response::notFound('Assessment not found.');
        }
        $courseId = (int) ($quiz['course_id'] ?? 0);
        if ($courseId <= 0) {
            Response::error('This assessment is not attached to a course.', 409);
        }
        $this->enrollment($user['id'], $courseId, true);
        $rows = Database::all(
            'SELECT id, attempt_number, score, max_score, percentage, passed, status, feedback, reviewed_at, completed_at, answers
             FROM user_quiz_attempts WHERE user_id = ? AND quiz_id = ? ORDER BY attempt_number DESC, id DESC',
            [$user['id'], (int) $quiz['id']]
        );
        Response::json(array_map(static function (array $row): array {
            $decoded = json_decode((string) ($row['answers'] ?? ''), true);
            $results = [];
            if ($row['reviewed_at'] !== null && is_array($decoded)) {
                foreach ($decoded as $item) {
                    if (!is_array($item) || !isset($item['question_id'])) continue;
                    $results[] = [
                        'question_id' => (int) $item['question_id'],
                        'awarded' => (float) ($item['awarded'] ?? 0),
                        'points' => (int) ($item['points'] ?? 0),
                        'feedback' => isset($item['feedback']) && $item['feedback'] !== '' ? (string) $item['feedback'] : null,
                    ];
                }
            }
            return [
                'id' => (int) $row['id'],
                'attempt' => (int) $row['attempt_number'],
                'score' => (float) $row['score'],
                'max_score' => (float) $row['max_score'],
                'percentage' => (float) $row['percentage'],
                'passed' => (int) $row['passed'] === 1,
                'status' => (string) $row['status'],
                'feedback' => $row['feedback'],
                'reviewed_at' => $row['reviewed_at'],
                'results' => $results,
                'submitted_at' => $row['completed_at'],
            ];
        }, $rows));
    }

    /** @param array<string,mixed> $quiz */
    private function quizCourseId(array $quiz): int
    {
        $courseId = (int) ($quiz['course_id'] ?? 0);
        if ($courseId > 0) {
            return $courseId;
        }
        if ($quiz['course_lesson_id'] !== null) {
            return (int) Database::scalar(
                'SELECT cc.course_id FROM course_lessons cl JOIN course_chapters cc ON cc.id = cl.chapter_id WHERE cl.id = ?',
                [(int) $quiz['course_lesson_id']]
            );
        }
        if ($quiz['chapter_id'] !== null) {
            return (int) Database::scalar('SELECT course_id FROM course_chapters WHERE id = ?', [(int) $quiz['chapter_id']]);
        }
        if ($quiz['lesson_id'] !== null) {
            $lesson = Database::one('SELECT chapter_id FROM lessons WHERE id = ?', [(int) $quiz['lesson_id']]);
            return $lesson
                ? (int) Database::scalar('SELECT course_id FROM course_chapters WHERE id = ?', [(int) $lesson['chapter_id']])
                : 0;
        }
        return 0;
    }

    public function enroll(): void
    {
        $user = Auth::requireUser();
        $data = Request::body();
        $errors = Validator::check($data, [
            'course_id' => 'required|int',
            'payment_method' => 'required|in:mobile_money,bank_transfer',
        ]);
        Validator::abortIfInvalid($errors);

        $courseId = (int) $data['course_id'];
        $course = Database::one('SELECT id, title, slug, price FROM courses WHERE id = ? AND is_active = 1', [$courseId]);
        if (!$course) {
            Response::notFound('This course is not available for enrollment.');
        }

        $existing = Database::one('SELECT * FROM enrollments WHERE user_id = ? AND course_id = ? ORDER BY id DESC LIMIT 1', [$user['id'], $courseId]);
        if ($existing && $existing['status'] === 'active' && (int) $existing['access_granted'] === 1) {
            Response::error('You are already enrolled in this course.', 409);
        }
        if ($existing && $existing['status'] === 'completed') {
            Response::error('You have already completed this course.', 409);
        }

        $price = (float) $course['price'];
        $currency = Settings::get('currency', 'RWF');

        $result = Database::transaction(function () use ($user, $course, $price, $currency, $data, $existing): array {
            if ($existing && $existing['status'] === 'pending' && $existing['order_id']) {
                $order = Database::one('SELECT * FROM orders WHERE id = ?', [(int) $existing['order_id']]);
                if ($order && $order['payment_status'] === 'pending') {
                    return [
                        'order' => array_merge($order, ['course_slug' => $course['slug'], 'course_title' => $course['title']]),
                        'enrollment_id' => (int) $existing['id'],
                        'reused' => true,
                    ];
                }
            }

            $orderId = Database::insert('orders', [
                'user_id' => $user['id'],
                'customer_name' => $user['full_name'],
                'customer_email' => $user['email'],
                'customer_phone' => $user['phone'],
                'course_id' => (int) $course['id'],
                'order_type' => 'course',
                'amount' => $price,
                'currency' => $currency,
                'payment_status' => 'pending',
                'status' => 'pending',
                'order_status' => 'pending',
                'payment_method' => (string) $data['payment_method'],
                'payment_gateway' => (string) $data['payment_method'],
                'invoice_number' => Reference::invoice(),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
                'order_date' => date('Y-m-d H:i:s'),
            ]);

            if ($existing) {
                Database::update('enrollments', [
                    'order_id' => $orderId,
                    'status' => 'pending',
                    'payment_status' => 'pending',
                    'access_granted' => 0,
                ], 'id = ?', [(int) $existing['id']]);
                $enrollmentId = (int) $existing['id'];
            } else {
                $enrollmentId = Database::insert('enrollments', [
                    'user_id' => $user['id'],
                    'course_id' => (int) $course['id'],
                    'order_id' => $orderId,
                    'enrollment_date' => date('Y-m-d H:i:s'),
                    'progress_percentage' => 0,
                    'status' => 'pending',
                    'payment_status' => 'pending',
                    'access_granted' => 0,
                    'enrollment_type' => 'course',
                ]);
            }

            return [
                'order' => array_merge(
                    Database::one('SELECT * FROM orders WHERE id = ?', [$orderId]) ?? [],
                    ['course_slug' => $course['slug'], 'course_title' => $course['title']],
                ),
                'enrollment_id' => $enrollmentId,
                'reused' => false,
            ];
        });

        if (!$result['reused']) {
            $message = $user['full_name'] . ' enrolled in "' . $course['title'] . '".';
            Notify::staff('New course enrollment', $message, 'enrollment', '/admin/enrollments');
            Notify::staffEmail('New course enrollment', $message, '/admin/enrollments');
        }

        Response::json([
            'order' => self::mapOrder($result['order']),
            'enrollment_id' => $result['enrollment_id'],
            'reused' => $result['reused'],
            'payment' => [
                'amount' => $price,
                'currency' => $currency,
                'method' => (string) $data['payment_method'],
                'instructions' => $this->paymentInstructions((string) $data['payment_method'], (string) ($result['order']['invoice_number'] ?? '')),
            ],
        ], $result['reused'] ? 200 : 201);
    }

    public function orders(): void
    {
        $user = Auth::requireUser();
        $orders = Database::all(
            'SELECT o.*, c.title AS course_title, c.slug AS course_slug,
                    s.name AS service_name, s.subservice_name AS service_subservice_name,
                    sc.name AS service_category_name
             FROM orders o
             LEFT JOIN courses c ON c.id = o.course_id
             LEFT JOIN services s ON s.id = o.service_id
             LEFT JOIN service_categories sc ON sc.id = s.category_id
             WHERE o.user_id = ? ORDER BY o.created_at DESC',
            [$user['id']]
        );
        $productOrders = Database::all(
            'SELECT * FROM product_orders WHERE user_id = ? ORDER BY created_at DESC',
            [$user['id']]
        );

        Response::json([
            'orders' => array_map([self::class, 'mapOrder'], $orders),
            'product_orders' => array_map([self::class, 'mapProductOrder'], $productOrders),
        ]);
    }

    public function order(array $params): void
    {
        $user = Auth::requireUser();
        $order = Database::one(
            'SELECT o.*, c.title AS course_title, c.slug AS course_slug,
                    s.name AS service_name, s.subservice_name AS service_subservice_name,
                    sc.name AS service_category_name
             FROM orders o
             LEFT JOIN courses c ON c.id = o.course_id
             LEFT JOIN services s ON s.id = o.service_id
             LEFT JOIN service_categories sc ON sc.id = s.category_id
             WHERE o.id = ? AND o.user_id = ? LIMIT 1',
            [(int) $params['id'], $user['id']]
        );
        if (!$order) {
            Response::notFound('Order not found.');
        }
        $payload = self::mapOrder($order);
        $payload['payment_instructions'] = $this->paymentInstructions(
            (string) ($order['payment_method'] ?: 'mobile_money'),
            (string) ($order['invoice_number'] ?? '')
        );
        Response::json($payload);
    }

    /**
     * The student reports an offline (Mobile Money / bank) payment so staff can
     * verify it. This never marks the order paid: only staff can do that, and
     * until they do the student has no course access.
     */
    public function declarePayment(array $params): void
    {
        $user = Auth::requireUser();
        $data = Request::body();
        $errors = Validator::check($data, [
            'payment_method' => 'required|in:mobile_money,bank_transfer',
            'reference' => 'required|min:3|max:100',
            'paid_on' => 'required|date',
            'payer_name' => 'max:255',
            'payer_phone' => 'max:40',
            'note' => 'max:1000',
        ]);
        Validator::abortIfInvalid($errors);

        $order = Database::one('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1', [(int) $params['id'], $user['id']]);
        if (!$order) {
            Response::notFound('Order not found.');
        }
        if ($order['payment_status'] === 'paid') {
            Response::error('This payment is already confirmed — no further action is needed.', 409);
        }

        $method = (string) $data['payment_method'];
        $reference = trim((string) $data['reference']);
        $paidOn = date('Y-m-d', strtotime((string) $data['paid_on']) ?: time());
        if ($paidOn > date('Y-m-d')) {
            Response::error('The payment date cannot be in the future.', 422, ['paid_on' => 'Choose the date the payment was made.']);
        }

        $details = [
            'payer_name' => trim((string) ($data['payer_name'] ?? '')) !== '' ? trim((string) $data['payer_name']) : (string) $user['full_name'],
            'payer_phone' => trim((string) ($data['payer_phone'] ?? '')),
            'note' => trim((string) ($data['note'] ?? '')),
            'reported_by' => (string) $user['email'],
        ];

        Database::transaction(function () use ($order, $method, $reference, $paidOn, $details): void {
            Database::update('orders', [
                'payment_method' => $method,
                'payment_gateway' => $method,
                'transaction_id' => $reference,
                'payment_details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'offline_payment_date' => $paidOn,
                'payment_declared_at' => date('Y-m-d H:i:s'),
                'payment_status' => 'pending',
                'reject_reason' => null,
                'updated_at' => date('Y-m-d H:i:s'),
            ], 'id = ?', [(int) $order['id']]);

            if ($order['order_type'] === 'course') {
                Database::execute('UPDATE enrollments SET payment_status = ? WHERE order_id = ?', ['pending', (int) $order['id']]);
            }
        });

        $courseTitle = $order['course_id'] !== null
            ? (string) Database::scalar('SELECT title FROM courses WHERE id = ?', [(int) $order['course_id']])
            : '';
        $amount = number_format((float) $order['amount']) . ' ' . Settings::get('currency', 'RWF');

        Notify::staff(
            'Payment reported — verify',
            $user['full_name'] . ' reports a ' . ($method === 'mobile_money' ? 'Mobile Money' : 'bank') . ' payment of ' . $amount
                . ' for ' . ($courseTitle !== '' ? '"' . $courseTitle . '"' : 'an order')
                . ', reference ' . $reference . '. Open Payments to confirm it.',
            'payment',
            '/admin/payments'
        );
        Notify::user(
            (int) $user['id'],
            'Payment details received',
            'Thank you. Reference ' . $reference . ' is with the institute for confirmation. You will be notified as soon as your access is granted.',
            'payment',
            '/orders'
        );
        \Gira\Core\Audit::log((int) $user['id'], 'order.payment.reported', 'order', (int) $order['id'], [
            'reference' => $reference,
            'method' => $method,
        ]);

        $fresh = Database::one(
            'SELECT o.*, c.title AS course_title, c.slug AS course_slug,
                    s.name AS service_name, s.subservice_name AS service_subservice_name,
                    sc.name AS service_category_name
             FROM orders o
             LEFT JOIN courses c ON c.id = o.course_id
             LEFT JOIN services s ON s.id = o.service_id
             LEFT JOIN service_categories sc ON sc.id = s.category_id
             WHERE o.id = ?',
            [(int) $order['id']]
        );
        $payload = self::mapOrder($fresh ?? $order);
        $payload['payment_instructions'] = $this->paymentInstructions($method, (string) ($order['invoice_number'] ?? ''));
        Response::json($payload);
    }

    public function serviceRequests(): void
    {
        $user = Auth::requireUser();
        $rows = Database::all(
            'SELECT sr.*, s.name AS service_name, s.subservice_name AS service_subservice_name,
                    sc.name AS category_name
             FROM service_requests sr
             LEFT JOIN services s ON s.id = sr.service_id
             LEFT JOIN service_categories sc ON sc.id = s.category_id
             WHERE sr.user_id = ? ORDER BY sr.created_at DESC',
            [$user['id']]
        );
        Response::json(array_map([self::class, 'mapServiceRequest'], $rows));
    }

    public function createServiceRequest(): void
    {
        $user = Auth::requireUser();
        $data = Request::body();
        $errors = Validator::check($data, [
            'service_id' => 'required|int',
            'title' => 'required|min:5|max:255',
            'description' => 'required|min:20|max:8000',
            'requirements' => 'max:8000',
            'urgency' => 'in:low,medium,high,urgent',
            'budget_range' => 'max:100',
            'deadline' => 'date',
        ]);
        Validator::abortIfInvalid($errors);

        $service = Database::one('SELECT * FROM services WHERE id = ? AND is_active = 1', [(int) $data['service_id']]);
        if (!$service) {
            Response::notFound('The selected service is not available.');
        }

        $id = Database::insert('service_requests', [
            'user_id' => $user['id'],
            'service_id' => (int) $service['id'],
            'request_type' => 'service',
            'title' => trim((string) $data['title']),
            'description' => trim((string) $data['description']),
            'requirements' => trim((string) ($data['requirements'] ?? '')),
            'urgency' => (string) ($data['urgency'] ?? 'medium'),
            'budget_range' => trim((string) ($data['budget_range'] ?? '')) ?: null,
            'deadline' => !empty($data['deadline']) ? date('Y-m-d', strtotime((string) $data['deadline'])) : null,
            'status' => 'pending',
            'payment_status' => 'pending',
            'base_price' => $service['base_price'],
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        Database::insert('request_timeline', [
            'request_id' => $id,
            'action' => 'submitted',
            'description' => 'Service request submitted by the client.',
            'created_by' => $user['id'],
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $message = $user['full_name'] . ' requested "' . $service['name'] . '". Reference ' . Reference::serviceRequest($id) . '.';
        Notify::staff('New service request', $message, 'service_request', '/admin/service-requests');
        Notify::staffEmail('New service request', $message, '/admin/service-requests');

        Response::json([
            'id' => $id,
            'reference' => Reference::serviceRequest($id),
            'status' => 'pending',
            'message' => 'Your request has been received. Our advisory team will review it and respond with next steps.',
        ], 201);
    }

    public function serviceRequest(array $params): void
    {
        $user = Auth::requireUser();
        $request = Database::one(
            'SELECT sr.*, s.name AS service_name, s.subservice_name AS service_subservice_name,
                    sc.name AS category_name
             FROM service_requests sr
             LEFT JOIN services s ON s.id = sr.service_id
             LEFT JOIN service_categories sc ON sc.id = s.category_id
             WHERE sr.id = ? AND sr.user_id = ? LIMIT 1',
            [(int) $params['id'], $user['id']]
        );
        if (!$request) {
            Response::notFound('Service request not found.');
        }
        $payload = self::mapServiceRequest($request);
        $payload['timeline'] = Database::all(
            'SELECT action, description, created_at FROM request_timeline WHERE request_id = ? ORDER BY created_at ASC, id ASC',
            [(int) $request['id']]
        );
        $payload['payments'] = Database::all(
            'SELECT id, amount, payment_method, payment_reference, payment_date, status FROM service_payments
             WHERE service_request_id = ? ORDER BY payment_date DESC',
            [(int) $request['id']]
        );
        $payload['deliverables'] = Database::all(
            'SELECT sr.id, sr.title, sr.description, sr.file_path, sr.file_type, sr.created_at, up.id AS file_id, up.original_name
             FROM service_resources sr
             LEFT JOIN uploaded_files up ON up.disk_path = sr.file_path
             WHERE sr.service_request_id = ? ORDER BY sr.created_at DESC',
            [(int) $request['id']]
        );
        $payload['documents'] = Database::all(
            'SELECT srd.id, srd.document_name, srd.created_at, up.id AS file_id
             FROM service_request_documents srd
             LEFT JOIN uploaded_files up ON up.disk_path = srd.document_path
             WHERE srd.request_id = ? ORDER BY srd.created_at DESC',
            [(int) $request['id']]
        );

        Response::json($payload);
    }

    public function payServiceRequest(array $params): void
    {
        $user = Auth::requireUser();
        $request = Database::one('SELECT * FROM service_requests WHERE id = ? AND user_id = ?', [(int) $params['id'], $user['id']]);
        if (!$request) {
            Response::notFound('Service request not found.');
        }
        if ($request['payment_status'] === 'paid') {
            Response::error('This request has already been paid.', 409);
        }
        $data = Request::body();
        $errors = Validator::check($data, [
            'payment_method' => 'required|in:mobile_money,bank_transfer',
            'amount' => 'numeric',
        ]);
        Validator::abortIfInvalid($errors);

        $service = $request['service_id'] ? Database::one('SELECT base_price, price_range_min FROM services WHERE id = ?', [(int) $request['service_id']]) : null;
        $amount = $request['base_price'] !== null ? (float) $request['base_price'] : ($service ? (float) ($service['base_price'] ?? $service['price_range_min'] ?? 0) : 0.0);
        if ($amount <= 0) {
            $amount = (float) ($data['amount'] ?? 0);
        }
        if ($amount <= 0) {
            Response::error('The institute must confirm the fee for this engagement before payment.', 409);
        }

        $paymentId = Database::insert('service_payments', [
            'service_request_id' => (int) $request['id'],
            'user_id' => $user['id'],
            'amount' => $amount,
            'payment_method' => (string) $data['payment_method'],
            'payment_reference' => trim((string) ($data['reference'] ?? '')) ?: null,
            'payment_date' => date('Y-m-d H:i:s'),
            'status' => 'pending',
        ]);
        Database::update('service_requests', ['payment_status' => 'pending', 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $request['id']]);
        Notify::staff('Service payment submitted', $user['full_name'] . ' recorded a payment for request ' . Reference::serviceRequest((int) $request['id']) . '.', 'service_payment', '/admin/service-payments');
        Audit::log($user['id'], 'service.payment_submitted', 'service_request', (int) $request['id'], ['amount' => $amount]);

        Response::json([
            'payment_id' => $paymentId,
            'amount' => $amount,
            'currency' => Settings::get('currency', 'RWF'),
            'status' => 'pending',
            'instructions' => $this->paymentInstructions((string) $data['payment_method'], Reference::serviceRequest((int) $request['id'])),
        ], 201);
    }

    public function resources(): void
    {
        $user = Auth::requireUser();
        $rows = Database::all(
            'SELECT sr.id, sr.title, sr.description, sr.resource_type, sr.file_path, sr.file_name,
                    sr.video_url, sr.external_link, sr.is_read, sr.created_at,
                    up.id AS file_id, up.original_name
             FROM shared_resources sr
             LEFT JOIN uploaded_files up ON up.disk_path = sr.file_path
             WHERE sr.student_id = ? ORDER BY sr.created_at DESC',
            [$user['id']]
        );
        Response::json(array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'title' => $r['title'],
            'description' => $r['description'],
            'type' => $r['resource_type'],
            'file_id' => $r['file_id'] !== null ? (int) $r['file_id'] : null,
            'file_name' => $r['original_name'] ?? $r['file_name'],
            'video_url' => $r['video_url'],
            'external_link' => $r['external_link'],
            'is_read' => (bool) $r['is_read'],
            'created_at' => $r['created_at'],
        ], $rows));
    }

    public function readResource(array $params): void
    {
        $user = Auth::requireUser();
        Database::execute(
            'UPDATE shared_resources SET is_read = 1 WHERE id = ? AND student_id = ?',
            [(int) $params['id'], $user['id']]
        );
        Response::json(['read' => true]);
    }

    public function zoomClasses(): void
    {
        $user = Auth::requireUser();
        $rows = Database::all(
            "SELECT zc.id, zc.title, zc.description, zc.zoom_link, zc.scheduled_datetime, zc.duration_minutes,
                    c.title AS course_title, c.id AS course_id, zcs.status AS rsvp_status
             FROM zoom_classes zc
             JOIN courses c ON c.id = zc.course_id
             JOIN enrollments e ON e.course_id = zc.course_id AND e.user_id = ? AND e.access_granted = 1
             LEFT JOIN zoom_class_students zcs ON zcs.class_id = zc.id AND zcs.student_id = ?
             WHERE zc.is_active = 1
             GROUP BY zc.id
             ORDER BY zc.scheduled_datetime DESC",
            [$user['id'], $user['id']]
        );
        Response::json(array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'title' => $r['title'],
            'description' => $r['description'],
            'zoom_link' => $r['zoom_link'],
            'scheduled_datetime' => $r['scheduled_datetime'],
            'duration_minutes' => $r['duration_minutes'] !== null ? (int) $r['duration_minutes'] : null,
            'course_id' => (int) $r['course_id'],
            'course_title' => $r['course_title'],
            'rsvp_status' => $r['rsvp_status'] ?? 'invited',
            'is_upcoming' => strtotime((string) $r['scheduled_datetime']) >= time(),
        ], $rows));
    }

    public function rsvpZoom(array $params): void
    {
        $user = Auth::requireUser();
        $status = (string) Request::input('status', 'accepted');
        if (!in_array($status, ['accepted', 'declined'], true)) {
            Response::error('RSVP must be accepted or declined.', 422);
        }
        $class = Database::one(
            'SELECT zc.id FROM zoom_classes zc
             JOIN enrollments e ON e.course_id = zc.course_id AND e.user_id = ? AND e.access_granted = 1
             WHERE zc.id = ? LIMIT 1',
            [$user['id'], (int) $params['id']]
        );
        if (!$class) {
            Response::notFound('Class not found.');
        }
        $existing = Database::one('SELECT id FROM zoom_class_students WHERE class_id = ? AND student_id = ?', [(int) $params['id'], $user['id']]);
        if ($existing) {
            Database::update('zoom_class_students', ['status' => $status], 'id = ?', [(int) $existing['id']]);
        } else {
            Database::insert('zoom_class_students', [
                'class_id' => (int) $params['id'],
                'student_id' => $user['id'],
                'status' => $status,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        Response::json(['status' => $status]);
    }

    public function certificates(): void
    {
        $user = Auth::requireUser();
        $rows = Database::all(
            'SELECT cert.id, cert.certificate_number, cert.issue_date, cert.completion_date, cert.certificate_url,
                    c.title AS course_title, c.duration
             FROM certificates cert JOIN courses c ON c.id = cert.course_id
             WHERE cert.user_id = ? ORDER BY cert.issue_date DESC',
            [$user['id']]
        );
        Response::json(array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'certificate_number' => $r['certificate_number'],
            'course_title' => $r['course_title'],
            'duration' => $r['duration'],
            'issued_at' => $r['issue_date'],
            'completion_date' => $r['completion_date'],
            'verification_url' => '/verify/' . $r['certificate_number'],
        ], $rows));
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /** @return array<string,mixed> */
    private function enrollment(int $userId, int $courseId, bool $requireAccess): array
    {
        $enrollment = Database::one(
            'SELECT * FROM enrollments WHERE user_id = ? AND course_id = ? ORDER BY id DESC LIMIT 1',
            [$userId, $courseId]
        );
        if (!$enrollment) {
            Response::error('You are not enrolled in this course.', 403);
        }
        if (!in_array($enrollment['status'], ['active', 'completed'], true)) {
            Response::error('Your enrollment is not active yet.', 403);
        }
        if ($requireAccess && (int) $enrollment['access_granted'] !== 1) {
            Response::error('Course access is granted after payment is confirmed.', 403);
        }
        return $enrollment;
    }

    /** @return array{0:int,1:string} course id and section title */
    private function sectionCourse(string $type, int $sectionId): array
    {
        $row = match ($type) {
            'chapter' => Database::one('SELECT course_id, title FROM course_chapters WHERE id = ?', [$sectionId]),
            'subheader' => Database::one(
                'SELECT cc.course_id, cs.title FROM course_subheaders cs
                 JOIN course_chapters cc ON cc.id = cs.chapter_id WHERE cs.id = ?',
                [$sectionId]
            ),
            'lesson' => Database::one(
                'SELECT cc.course_id, cl.title FROM course_lessons cl
                 JOIN course_chapters cc ON cc.id = cl.chapter_id WHERE cl.id = ?',
                [$sectionId]
            ) ?? Database::one(
                'SELECT COALESCE(cc.course_id, ch.course_id) AS course_id, l.title
                 FROM lessons l LEFT JOIN course_chapters cc ON cc.id = l.chapter_id
                 LEFT JOIN chapters ch ON ch.id = l.chapter_id WHERE l.id = ?',
                [$sectionId]
            ),
            default => null,
        };
        if (!$row) {
            Response::notFound('Learning section not found.');
        }
        return [(int) $row['course_id'], (string) $row['title']];
    }

    /** @return array{completed:int,total:int,percentage:int,status:string,certificate?:string} */
    private function recalculateProgress(int $userId, int $courseId): array
    {
        $chapters = (int) Database::scalar('SELECT COUNT(*) FROM course_chapters WHERE course_id = ? AND is_active = 1', [$courseId]);
        $subheaders = (int) Database::scalar(
            'SELECT COUNT(*) FROM course_subheaders cs JOIN course_chapters cc ON cc.id = cs.chapter_id
             WHERE cc.course_id = ? AND cs.is_active = 1',
            [$courseId]
        );
        $lessons = (int) Database::scalar(
            'SELECT COUNT(*) FROM course_lessons cl JOIN course_chapters cc ON cc.id = cl.chapter_id WHERE cc.course_id = ?',
            [$courseId]
        );
        $legacyLessons = (int) Database::scalar(
            'SELECT COUNT(*) FROM lessons l JOIN chapters c ON c.id = l.chapter_id WHERE c.course_id = ? AND l.is_active = 1',
            [$courseId]
        );
        $total = $chapters + $subheaders + $lessons + $legacyLessons;

        $completedSections = (int) Database::scalar(
            "SELECT COUNT(*) FROM user_section_progress WHERE user_id = ? AND course_id = ? AND is_completed = 1",
            [$userId, $courseId]
        );
        $completedLessons = (int) Database::scalar(
            'SELECT COUNT(*) FROM user_progress WHERE user_id = ? AND course_id = ?',
            [$userId, $courseId]
        );
        $completed = $completedSections + $completedLessons;
        $percentage = $total > 0 ? (int) min(100, floor(($completed / $total) * 100)) : 0;

        $enrollment = Database::one('SELECT * FROM enrollments WHERE user_id = ? AND course_id = ? ORDER BY id DESC LIMIT 1', [$userId, $courseId]);
        $status = (string) ($enrollment['status'] ?? 'active');
        $certificate = null;

        if ($percentage >= 100 && $status !== 'completed') {
            $status = 'completed';
            Database::update('enrollments', [
                'status' => 'completed',
                'completion_date' => date('Y-m-d H:i:s'),
                'progress_percentage' => 100,
            ], 'id = ?', [(int) $enrollment['id']]);
            $certificate = $this->issueCertificate($userId, $courseId);
            Notify::user($userId, 'Course completed', 'Congratulations — your certificate is ready.', 'course_completed', '/certificates', $courseId, 'course');
        } else {
            Database::update('enrollments', [
                'progress_percentage' => $percentage,
                'last_accessed' => date('Y-m-d H:i:s'),
            ], 'id = ?', [(int) $enrollment['id']]);
        }

        return ['completed' => $completed, 'total' => $total, 'percentage' => $percentage, 'status' => $status, 'certificate' => $certificate];
    }

    private function issueCertificate(int $userId, int $courseId): ?string
    {
        $existing = Database::scalar('SELECT certificate_number FROM certificates WHERE user_id = ? AND course_id = ? LIMIT 1', [$userId, $courseId]);
        if (is_string($existing) && $existing !== '') {
            return $existing;
        }
        $number = Reference::certificate();
        Database::insert('certificates', [
            'user_id' => $userId,
            'course_id' => $courseId,
            'certificate_number' => $number,
            'issue_date' => date('Y-m-d H:i:s'),
            'completion_date' => date('Y-m-d H:i:s'),
            'certificate_url' => '/verify/' . $number,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        Database::execute('UPDATE enrollments SET certificate_issued = 1, certificate_url = ? WHERE user_id = ? AND course_id = ?', [
            '/verify/' . $number,
            $userId,
            $courseId,
        ]);
        return $number;
    }

    /**
     * Deterministic shuffle: the same student sees the same order for the same
     * attempt, but a retake or another student sees a different order.
     * @template T
     * @param list<T> $items
     * @return list<T>
     */
    private function shuffled(array $items, int $seed): array
    {
        $items = array_values($items);
        mt_srand($seed);
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }
        mt_srand();
        return $items;
    }

    private function quizPayload(int $quizId, bool $includeCorrect): array
    {
        $quiz = Database::one('SELECT * FROM quizzes WHERE id = ?', [$quizId]);
        if (!$quiz) {
            Response::notFound('Quiz not found.');
        }
        $questions = Database::all('SELECT id, question_text, question_type, points FROM quiz_questions WHERE quiz_id = ? ORDER BY display_order, id', [$quizId]);
        $userId = (int) (Auth::user()['id'] ?? 0);
        $attemptNumber = 1;
        if ($userId > 0) {
            $attemptNumber = (int) Database::scalar(
                'SELECT COUNT(*) FROM user_quiz_attempts WHERE user_id = ? AND quiz_id = ?',
                [$userId, $quizId]
            ) + 1;
        }
        if ((int) ($quiz['randomize_questions'] ?? 0) === 1) {
            $questions = $this->shuffled($questions, ($userId * 7919) + ($quizId * 104729) + $attemptNumber);
        }
        $payload = [
            'id' => (int) $quiz['id'],
            'title' => $quiz['title'],
            'description' => $quiz['description'],
            'instructions' => $quiz['instructions'] ?? null,
            'passing_score' => (int) $quiz['passing_score'],
            'max_attempts' => (int) $quiz['max_attempts'],
            'time_limit' => (int) $quiz['time_limit'],
            'requirement' => (string) ($quiz['requirement'] ?? 'optional'),
            'kind' => (string) ($quiz['kind'] ?? 'chapter'),
            'show_results' => (int) ($quiz['show_results'] ?? 1) === 1,
            'attempt_number' => $attemptNumber,
            'questions' => [],
        ];
        foreach ($questions as $question) {
            $options = Database::all(
                'SELECT id, answer_text' . ($includeCorrect ? ', is_correct' : '') . ' FROM quiz_answers WHERE question_id = ? ORDER BY display_order, id',
                [(int) $question['id']]
            );
            if ((int) ($quiz['randomize_answers'] ?? 0) === 1) {
                $options = $this->shuffled($options, ($userId * 31) + ($quizId * 17) + (int) $question['id']);
            }
            $payload['questions'][] = [
                'id' => (int) $question['id'],
                'question' => $question['question_text'],
                'type' => $question['question_type'],
                'points' => (int) $question['points'],
                'options' => array_map(static fn (array $o): array => [
                    'id' => (int) $o['id'],
                    'text' => $o['answer_text'],
                ], $options),
            ];
        }
        return $payload;
    }

    /** One field of the JSON payment declaration captured from the student. */
    private static function paymentField(array $row, string $key): ?string
    {
        $raw = $row['payment_details'] ?? null;
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !isset($decoded[$key]) || $decoded[$key] === '') {
            return null;
        }
        return (string) $decoded[$key];
    }

    /**
     * The single description of a manual payment's stage, shared by the student
     * portal and the staff queue so both sides read the same state.
     */
    private static function paymentStage(array $row): string
    {
        $status = (string) ($row['payment_status'] ?? 'pending');
        if ($status === 'paid') {
            return 'Confirmed — access granted';
        }
        if ($status === 'refunded') {
            return 'Refunded';
        }
        if ($status === 'failed') {
            return 'Not confirmed — submit your payment details again';
        }
        return (string) ($row['transaction_id'] ?? '') !== ''
            ? 'Payment reported — awaiting institute confirmation'
            : 'Awaiting your payment';
    }

    private function paymentInstructions(string $method, string $reference): string
    {
        $details = $method === 'mobile_money'
            ? Settings::get('mobile_money_details')
            : Settings::get('bank_details');
        $note = Settings::get('payment_instructions_note');
        return trim(($details !== '' ? $details : 'Payment details are issued with your invoice.') . ' Reference: ' . $reference . '. ' . $note);
    }

    /** @param array<string,mixed> $row */
    public static function mapOrder(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'type' => $row['order_type'],
            'reference' => $row['invoice_number'] ?: 'ORD-' . $row['id'],
            'amount' => (float) $row['amount'],
            'currency' => $row['currency'] ?: Settings::get('currency', 'RWF'),
            'payment_status' => $row['payment_status'],
            'order_status' => $row['order_status'] ?? $row['status'],
            'payment_method' => $row['payment_method'],
            'course_id' => $row['course_id'] !== null ? (int) $row['course_id'] : null,
            'course_slug' => $row['course_slug'] ?? null,
            'course_title' => $row['course_title'] ?? null,
            'service_id' => $row['service_id'] !== null ? (int) $row['service_id'] : null,
            'service_name' => $row['service_name'] ?? null,
            'service_slug' => !empty($row['service_name'])
                ? CatalogController::serviceSlug((string) (($row['service_subservice_name'] ?? '') ?: $row['service_name']))
                : null,
            'created_at' => $row['created_at'],
            'paid_at' => $row['paid_at'] ?? null,
            'invoice_url' => '/invoice/' . $row['id'],
            'customer_name' => $row['customer_name'] ?? null,
            'customer_email' => $row['customer_email'] ?? null,
            'payment_reference' => isset($row['transaction_id']) && (string) $row['transaction_id'] !== '' ? (string) $row['transaction_id'] : null,
            'payment_date' => $row['offline_payment_date'] ?? null,
            'payment_declared_at' => $row['payment_declared_at'] ?? null,
            'payer_name' => self::paymentField($row, 'payer_name'),
            'payer_phone' => self::paymentField($row, 'payer_phone'),
            'payment_note' => self::paymentField($row, 'note'),
            'reject_reason' => isset($row['reject_reason']) && trim((string) $row['reject_reason']) !== '' ? (string) $row['reject_reason'] : null,
            'payment_stage' => self::paymentStage($row),
        ];
    }

    /** @param array<string,mixed> $row */
    public static function mapProductOrder(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'reference' => $row['order_number'],
            'total' => (float) $row['total_amount'],
            'currency' => Settings::get('currency', 'RWF'),
            'status' => $row['status'],
            'payment_status' => $row['payment_status'],
            'payment_method' => $row['payment_method'],
            'shipping_address' => $row['shipping_address'],
            'created_at' => $row['created_at'],
            'invoice_url' => '/invoice/' . $row['id'] . '?type=product',
        ];
    }

    /** @param array<string,mixed> $row */
    public static function mapServiceRequest(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'reference' => Reference::serviceRequest((int) $row['id']),
            'title' => $row['title'],
            'description' => $row['description'],
            'requirements' => $row['requirements'],
            'urgency' => $row['urgency'],
            'budget_range' => $row['budget_range'],
            'deadline' => $row['deadline'],
            'status' => $row['status'],
            'payment_status' => $row['payment_status'],
            'service_id' => $row['service_id'] !== null ? (int) $row['service_id'] : null,
            'service_name' => $row['service_name'] ?? null,
            'service_slug' => !empty($row['service_name'])
                ? CatalogController::serviceSlug((string) (($row['service_subservice_name'] ?? '') ?: $row['service_name']))
                : null,
            'category_name' => $row['category_name'] ?? null,
            'base_price' => $row['base_price'] !== null ? (float) $row['base_price'] : null,
            'currency' => Settings::get('currency', 'RWF'),
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
            'completed_at' => $row['completed_at'] ?? null,
        ];
    }
}
