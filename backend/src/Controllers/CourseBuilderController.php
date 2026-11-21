<?php

declare(strict_types=1);

namespace Gira\Controllers;

use Gira\Core\Audit;
use Gira\Core\Auth;
use Gira\Core\Database;
use Gira\Core\Request;
use Gira\Core\Response;
use Gira\Core\Validator;

/** Structured course authoring: chapters, lessons and quizzes. */
final class CourseBuilderController
{
    public function show(array $params): void
    {
        Auth::requirePermission('manage_courses');
        // The browser addresses a course by its name; the numeric id is still accepted.
        $reference = (string) ($params['course'] ?? $params['id'] ?? '');
        $course = Database::one(
            'SELECT id, slug, title, description, category_id, price, duration, image_url, course_level,
                    delivery_mode, is_active, is_featured, publish_status, content_version, published_at,
                    created_at, updated_at
             FROM courses WHERE id = ? OR slug = ? LIMIT 1',
            [ctype_digit($reference) ? (int) $reference : 0, $reference]
        );
        if (!$course) {
            Response::notFound('Course not found.');
        }
        $courseId = (int) $course['id'];

        $chapters = Database::all(
            'SELECT id, chapter_number, title, description, content, learning_objectives, lesson_count,
                    is_active, is_published, display_order, source_document_id
             FROM course_chapters WHERE course_id = ? ORDER BY display_order ASC, chapter_number ASC, id ASC',
            [$courseId]
        );
        foreach ($chapters as &$chapter) {
            $lessons = Database::all(
                'SELECT id, chapter_id, title, content, video_url, duration, display_order, is_required, is_published, learning_objectives
                 FROM course_lessons WHERE chapter_id = ? ORDER BY display_order ASC, id ASC',
                [(int) $chapter['id']]
            );
            foreach ($lessons as &$lesson) {
                $lesson['quizzes'] = $this->quizzesForLesson((int) $lesson['id']);
            }
            unset($lesson);
            $chapter['lessons'] = $lessons;
            $chapter['subheaders'] = Database::all(
                'SELECT id, subheader_number, title, content, is_active, display_order
                 FROM course_subheaders WHERE chapter_id = ? ORDER BY display_order, id',
                [(int) $chapter['id']]
            );
            $chapter['quizzes'] = $this->quizzesForChapter((int) $chapter['id']);
            $chapter['resources'] = $this->resourcesFor('chapter_id = ?', [(int) $chapter['id']]);
        }
        unset($chapter);

        Response::json([
            'course' => $course,
            'chapters' => $chapters,
            'summary' => [
                'chapters' => count($chapters),
                'lessons' => (int) Database::scalar(
                    'SELECT COUNT(*) FROM course_lessons cl JOIN course_chapters cc ON cc.id = cl.chapter_id WHERE cc.course_id = ?',
                    [$courseId]
                ),
                'required_lessons' => (int) Database::scalar(
                    'SELECT COUNT(*) FROM course_lessons cl JOIN course_chapters cc ON cc.id = cl.chapter_id
                     WHERE cc.course_id = ? AND cl.is_required = 1 AND cl.is_published = 1',
                    [$courseId]
                ),
                'quizzes' => (int) Database::scalar('SELECT COUNT(*) FROM quizzes WHERE course_id = ? AND is_active = 1', [$courseId]),
                'enrollments' => (int) Database::scalar('SELECT COUNT(*) FROM enrollments WHERE course_id = ?', [$courseId]),
                'pending_reviews' => (int) Database::scalar(
                    "SELECT COUNT(*) FROM user_quiz_attempts WHERE course_id = ? AND status = 'pending_review'",
                    [$courseId]
                ),
                'documents' => (int) Database::scalar(
                    "SELECT COUNT(*) FROM course_documents WHERE course_id = ? AND status <> 'discarded'",
                    [$courseId]
                ),
                'published' => (int) $course['is_active'] === 1,
            ],
            'final_quizzes' => $this->finalQuizzes($courseId),
            'resources' => $this->resourcesFor('course_id = ?', [$courseId]),
        ]);
    }

    public function createChapter(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $courseId = (int) $params['id'];
        if (!Database::scalar('SELECT id FROM courses WHERE id = ?', [$courseId])) {
            Response::notFound('Course not found.');
        }
        $data = Request::body();
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            Response::error('A chapter title is required.', 422, ['title' => 'Chapter title is required.']);
        }
        $nextNumber = (int) Database::scalar('SELECT COALESCE(MAX(chapter_number),0) + 1 FROM course_chapters WHERE course_id = ?', [$courseId]);
        $nextOrder = (int) Database::scalar('SELECT COALESCE(MAX(display_order),0) + 1 FROM course_chapters WHERE course_id = ?', [$courseId]);

        $existingNumber = (int) Database::scalar(
            'SELECT id FROM course_chapters WHERE course_id = ? AND chapter_number = ? LIMIT 1',
            [$courseId, isset($data['chapter_number']) ? (int) $data['chapter_number'] : $nextNumber]
        );
        $chapterNumber = $existingNumber > 0
            ? $nextNumber
            : (isset($data['chapter_number']) ? (int) $data['chapter_number'] : $nextNumber);

        $id = Database::insert('course_chapters', [
            'course_id' => $courseId,
            'chapter_number' => $chapterNumber,
            'title' => mb_substr($title, 0, 255),
            'description' => trim((string) ($data['description'] ?? '')),
            'content' => trim((string) ($data['content'] ?? '')),
            'learning_objectives' => json_encode($this->objectives($data['learning_objectives'] ?? []), JSON_UNESCAPED_UNICODE),
            'lesson_count' => 0,
            'is_active' => 1,
            'is_published' => 1,
            'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : $nextOrder,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        Audit::log($admin['id'], 'course.chapter_created', 'course_chapter', $id, ['course_id' => $courseId]);
        Response::json(['id' => $id], 201);
    }

    public function updateChapter(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $chapter = Database::one('SELECT * FROM course_chapters WHERE id = ?', [(int) $params['id']]);
        if (!$chapter) {
            Response::notFound('Chapter not found.');
        }
        $data = Request::body();
        $updates = [];
        foreach (['title', 'description', 'content'] as $field) {
            if (array_key_exists($field, $data)) {
                $updates[$field] = trim((string) $data[$field]);
            }
        }
        if (array_key_exists('learning_objectives', $data)) {
            $updates['learning_objectives'] = json_encode($this->objectives($data['learning_objectives']), JSON_UNESCAPED_UNICODE);
        }
        foreach (['chapter_number', 'display_order'] as $field) {
            if (array_key_exists($field, $data)) {
                $updates[$field] = (int) $data[$field];
            }
        }
        if (array_key_exists('is_active', $data)) {
            $updates['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }
        if (array_key_exists('is_published', $data)) {
            $updates['is_published'] = filter_var($data['is_published'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }
        if ($updates === []) {
            Response::error('No supported fields were supplied.', 422);
        }
        if (isset($updates['title']) && $updates['title'] === '') {
            Response::error('A chapter title is required.', 422, ['title' => 'Chapter title is required.']);
        }
        $updates['updated_at'] = date('Y-m-d H:i:s');
        Database::update('course_chapters', $updates, 'id = ?', [(int) $chapter['id']]);
        Audit::log($admin['id'], 'course.chapter_updated', 'course_chapter', (int) $chapter['id'], ['fields' => array_keys($updates)]);
        Response::json(['updated' => true]);
    }

    public function deleteChapter(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $chapter = Database::one('SELECT * FROM course_chapters WHERE id = ?', [(int) $params['id']]);
        if (!$chapter) {
            Response::notFound('Chapter not found.');
        }
        $hasProgress = (bool) Database::scalar(
            'SELECT id FROM user_section_progress WHERE section_id = ? AND section_type = ? LIMIT 1',
            [(int) $chapter['id'], 'chapter']
        ) || (bool) Database::scalar(
            "SELECT usp.id FROM user_section_progress usp
             JOIN course_lessons cl ON cl.id = usp.section_id AND usp.section_type = 'lesson'
             WHERE cl.chapter_id = ? LIMIT 1",
            [(int) $chapter['id']]
        ) || (bool) Database::scalar(
            'SELECT id FROM user_chapter_progress WHERE chapter_id = ? LIMIT 1',
            [(int) $chapter['id']]
        ) || (bool) Database::scalar(
            'SELECT a.id FROM user_quiz_attempts a JOIN quizzes q ON q.id = a.quiz_id
             WHERE q.chapter_id = ? OR q.course_lesson_id IN (SELECT id FROM course_lessons WHERE chapter_id = ?) LIMIT 1',
            [(int) $chapter['id'], (int) $chapter['id']]
        );
        if ($hasProgress) {
            Database::update('course_chapters', ['is_active' => 0, 'is_published' => 0, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $chapter['id']]);
            Audit::log($admin['id'], 'course.chapter_archived', 'course_chapter', (int) $chapter['id']);
            Response::json(['archived' => true, 'message' => 'Students have progress in this chapter, so it was unpublished instead of deleted.']);
        }

        $lessons = Database::all('SELECT id FROM course_lessons WHERE chapter_id = ?', [(int) $chapter['id']]);
        foreach ($lessons as $lesson) {
            Database::execute('DELETE FROM quizzes WHERE course_lesson_id = ?', [(int) $lesson['id']]);
        }
        Database::execute('DELETE FROM course_lessons WHERE chapter_id = ?', [(int) $chapter['id']]);
        Database::execute('DELETE FROM course_subheaders WHERE chapter_id = ?', [(int) $chapter['id']]);
        Database::execute('DELETE FROM course_chapters WHERE id = ?', [(int) $chapter['id']]);
        Audit::log($admin['id'], 'course.chapter_deleted', 'course_chapter', (int) $chapter['id']);
        Response::json(['deleted' => true]);
    }

    public function createLesson(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $chapter = Database::one('SELECT * FROM course_chapters WHERE id = ?', [(int) $params['id']]);
        if (!$chapter) {
            Response::notFound('Chapter not found.');
        }
        $data = Request::body();
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            Response::error('A lesson title is required.', 422, ['title' => 'Lesson title is required.']);
        }
        $nextLessonOrder = (int) Database::scalar(
            'SELECT COALESCE(MAX(display_order),0) + 1 FROM course_lessons WHERE chapter_id = ?',
            [(int) $chapter['id']]
        );
        $id = Database::insert('course_lessons', [
            'chapter_id' => (int) $chapter['id'],
            'title' => mb_substr($title, 0, 255),
            'content' => trim((string) ($data['content'] ?? '')),
            'video_url' => trim((string) ($data['video_url'] ?? '')) ?: null,
            'duration' => isset($data['duration']) && $data['duration'] !== '' ? (int) $data['duration'] : null,
            'display_order' => isset($data['display_order']) ? (int) $data['display_order'] : $nextLessonOrder,
            'is_required' => array_key_exists('is_required', $data) && !filter_var($data['is_required'], FILTER_VALIDATE_BOOLEAN) ? 0 : 1,
            'is_published' => array_key_exists('is_published', $data) && !filter_var($data['is_published'], FILTER_VALIDATE_BOOLEAN) ? 0 : 1,
            'learning_objectives' => json_encode($this->objectives($data['learning_objectives'] ?? []), JSON_UNESCAPED_UNICODE),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->refreshChapterCount((int) $chapter['id']);
        Audit::log($admin['id'], 'course.lesson_created', 'course_lesson', $id, ['chapter_id' => (int) $chapter['id']]);
        Response::json(['id' => $id], 201);
    }

    public function updateLesson(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $lesson = Database::one('SELECT * FROM course_lessons WHERE id = ?', [(int) $params['id']]);
        if (!$lesson) {
            Response::notFound('Lesson not found.');
        }
        $data = Request::body();
        $updates = [];
        foreach (['title', 'content', 'video_url'] as $field) {
            if (array_key_exists($field, $data)) {
                $updates[$field] = trim((string) $data[$field]) ?: ($field === 'title' ? '' : null);
            }
        }
        if (array_key_exists('duration', $data)) {
            $updates['duration'] = $data['duration'] === '' || $data['duration'] === null ? null : (int) $data['duration'];
        }
        foreach (['display_order', 'chapter_id'] as $field) {
            if (array_key_exists($field, $data)) {
                $updates[$field] = (int) $data[$field];
            }
        }
        foreach (['is_required', 'is_published'] as $field) {
            if (array_key_exists($field, $data)) {
                $updates[$field] = filter_var($data[$field], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
            }
        }
        if (array_key_exists('learning_objectives', $data)) {
            $updates['learning_objectives'] = json_encode($this->objectives($data['learning_objectives']), JSON_UNESCAPED_UNICODE);
        }
        if ($updates === []) {
            Response::error('No supported fields were supplied.', 422);
        }
        if (array_key_exists('title', $updates) && $updates['title'] === '') {
            Response::error('A lesson title is required.', 422, ['title' => 'Lesson title is required.']);
        }
        $updates['updated_at'] = date('Y-m-d H:i:s');
        Database::update('course_lessons', $updates, 'id = ?', [(int) $lesson['id']]);
        Audit::log($admin['id'], 'course.lesson_updated', 'course_lesson', (int) $lesson['id']);
        Response::json(['updated' => true]);
    }

    public function deleteLesson(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $lesson = Database::one('SELECT * FROM course_lessons WHERE id = ?', [(int) $params['id']]);
        if (!$lesson) {
            Response::notFound('Lesson not found.');
        }
        $hasProgress = (bool) Database::scalar(
            "SELECT id FROM user_section_progress WHERE section_type = 'lesson' AND section_id = ? LIMIT 1",
            [(int) $lesson['id']]
        ) || (bool) Database::scalar(
            'SELECT a.id FROM user_quiz_attempts a JOIN quizzes q ON q.id = a.quiz_id WHERE q.course_lesson_id = ? LIMIT 1',
            [(int) $lesson['id']]
        );
        if ($hasProgress) {
            Database::update('course_lessons', ['is_published' => 0, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $lesson['id']]);
            Audit::log($admin['id'], 'course.lesson_archived', 'course_lesson', (int) $lesson['id']);
            Response::json(['archived' => true, 'message' => 'Students have progress in this lesson, so it was unpublished instead of deleted.']);
        }

        Database::execute('DELETE FROM quizzes WHERE course_lesson_id = ?', [(int) $lesson['id']]);
        // Modern lesson progress lives in user_section_progress. Do not touch
        // user_progress: legacy lesson ids can collide with modern lesson ids.
        Database::execute(
            "DELETE FROM user_section_progress WHERE section_type = 'lesson' AND section_id = ?",
            [(int) $lesson['id']]
        );
        Database::execute('DELETE FROM course_lessons WHERE id = ?', [(int) $lesson['id']]);
        $this->refreshChapterCount((int) $lesson['chapter_id']);
        Audit::log($admin['id'], 'course.lesson_deleted', 'course_lesson', (int) $lesson['id']);
        Response::json(['deleted' => true]);
    }

    public function createQuiz(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $lesson = Database::one(
            'SELECT cl.id, cl.chapter_id, cc.course_id FROM course_lessons cl
             JOIN course_chapters cc ON cc.id = cl.chapter_id WHERE cl.id = ?',
            [(int) $params['id']]
        );
        if (!$lesson) {
            Response::notFound('Lesson not found.');
        }
        $payload = $this->quizInput();
        $quizId = $this->writeQuiz($payload, null, (int) $lesson['id'], (int) $lesson['course_id'], (int) $lesson['chapter_id'], 'chapter');
        Audit::log($admin['id'], 'course.quiz_created', 'quiz', $quizId, ['lesson_id' => (int) $lesson['id']]);
        Response::json(['id' => $quizId], 201);
    }

    /** Create a quiz that follows a chapter in the learning sequence. */
    public function createChapterQuiz(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $chapter = Database::one('SELECT id, course_id FROM course_chapters WHERE id = ?', [(int) $params['id']]);
        if (!$chapter) {
            Response::notFound('Chapter not found.');
        }
        $payload = $this->quizInput();
        $quizId = $this->writeQuiz($payload, null, null, (int) $chapter['course_id'], (int) $chapter['id'], 'chapter');
        Audit::log($admin['id'], 'course.quiz_created', 'quiz', $quizId, ['chapter_id' => (int) $chapter['id']]);
        Response::json(['id' => $quizId], 201);
    }

    /** Create a final assessment for the whole course. */
    public function createCourseQuiz(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $courseId = (int) $params['id'];
        if (!Database::scalar('SELECT id FROM courses WHERE id = ?', [$courseId])) {
            Response::notFound('Course not found.');
        }
        $payload = $this->quizInput();
        $quizId = $this->writeQuiz($payload, null, null, $courseId, null, 'final');
        Audit::log($admin['id'], 'course.quiz_created', 'quiz', $quizId, ['course_id' => $courseId, 'kind' => 'final']);
        Response::json(['id' => $quizId], 201);
    }

    public function updateQuiz(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $quiz = Database::one('SELECT * FROM quizzes WHERE id = ?', [(int) $params['id']]);
        if (!$quiz) {
            Response::notFound('Quiz not found.');
        }
        $data = Request::body();
        $courseId = (int) ($quiz['course_id'] ?? 0);
        if ($courseId <= 0 && $quiz['course_lesson_id'] !== null) {
            $courseId = (int) Database::scalar(
                'SELECT cc.course_id FROM course_lessons cl JOIN course_chapters cc ON cc.id = cl.chapter_id WHERE cl.id = ?',
                [(int) $quiz['course_lesson_id']]
            );
        }
        if ($courseId <= 0 && $quiz['chapter_id'] !== null) {
            $courseId = (int) Database::scalar('SELECT course_id FROM course_chapters WHERE id = ?', [(int) $quiz['chapter_id']]);
        }
        if ($courseId <= 0) {
            Response::error('This quiz is not attached to a course.', 409);
        }

        $kind = (string) ($data['kind'] ?? $quiz['kind'] ?? 'chapter');
        if (!in_array($kind, ['chapter', 'final'], true)) {
            $kind = 'chapter';
        }
        $chapterId = $quiz['chapter_id'] !== null ? (int) $quiz['chapter_id'] : null;
        if (array_key_exists('chapter_id', $data)) {
            $chapterId = $data['chapter_id'] !== null && $data['chapter_id'] !== '' ? (int) $data['chapter_id'] : null;
        }
        if ($chapterId !== null) {
            $belongs = Database::scalar('SELECT id FROM course_chapters WHERE id = ? AND course_id = ?', [$chapterId, $courseId]);
            if (!$belongs) {
                Response::error('The selected chapter does not belong to this course.', 422);
            }
        }
        $courseLessonId = $quiz['course_lesson_id'] !== null ? (int) $quiz['course_lesson_id'] : null;
        if (array_key_exists('chapter_id', $data) || $kind === 'final') {
            $courseLessonId = null;
        }

        $payload = $this->quizInput();
        $this->writeQuiz($payload, (int) $quiz['id'], $courseLessonId, $courseId, $chapterId, $kind);
        Audit::log($admin['id'], 'course.quiz_updated', 'quiz', (int) $quiz['id']);
        Response::json(['updated' => true]);
    }

    public function deleteQuiz(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $quiz = Database::one('SELECT id FROM quizzes WHERE id = ?', [(int) $params['id']]);
        if (!$quiz) {
            Response::notFound('Quiz not found.');
        }
        $attempts = (int) Database::scalar('SELECT COUNT(*) FROM user_quiz_attempts WHERE quiz_id = ?', [(int) $params['id']]);
        if ($attempts > 0) {
            Database::update('quizzes', [
                'is_active' => 0,
                'is_published' => 0,
                'updated_at' => date('Y-m-d H:i:s'),
            ], 'id = ?', [(int) $params['id']]);
            Audit::log($admin['id'], 'course.quiz_archived', 'quiz', (int) $params['id'], ['attempts' => $attempts]);
            Response::json(['archived' => true, 'message' => 'Students have attempts for this assessment, so it was disabled instead of deleted.']);
        }
        Database::execute('DELETE FROM quizzes WHERE id = ?', [(int) $params['id']]);
        Audit::log($admin['id'], 'course.quiz_deleted', 'quiz', (int) $params['id']);
        Response::json(['deleted' => true]);
    }

    /** Duplicate a quiz (questions and answers) as an unpublished draft. */
    public function duplicateQuiz(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $quiz = Database::one('SELECT * FROM quizzes WHERE id = ?', [(int) $params['id']]);
        if (!$quiz) {
            Response::notFound('Quiz not found.');
        }
        $newId = Database::transaction(function () use ($quiz): int {
            $id = Database::insert('quizzes', [
                'lesson_id' => null,
                'course_lesson_id' => $quiz['course_lesson_id'],
                'course_id' => $quiz['course_id'],
                'chapter_id' => $quiz['chapter_id'],
                'kind' => $quiz['kind'],
                'requirement' => 'optional',
                'display_order' => (int) Database::scalar(
                    'SELECT COALESCE(MAX(display_order),0) + 1 FROM quizzes WHERE course_id = ?',
                    [(int) $quiz['course_id']]
                ),
                'title' => mb_substr((string) $quiz['title'] . ' (copy)', 0, 255),
                'description' => $quiz['description'],
                'instructions' => $quiz['instructions'],
                'passing_score' => (int) $quiz['passing_score'],
                'max_attempts' => (int) $quiz['max_attempts'],
                'time_limit' => (int) $quiz['time_limit'],
                'randomize_questions' => (int) $quiz['randomize_questions'],
                'randomize_answers' => (int) $quiz['randomize_answers'],
                'show_results' => (int) $quiz['show_results'],
                'is_active' => 1,
                'is_published' => 0,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $questions = Database::all('SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY display_order, id', [(int) $quiz['id']]);
            foreach ($questions as $question) {
                $questionId = Database::insert('quiz_questions', [
                    'quiz_id' => $id,
                    'question_text' => $question['question_text'],
                    'question_type' => $question['question_type'],
                    'display_order' => (int) $question['display_order'],
                    'points' => (int) $question['points'],
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                $answers = Database::all('SELECT * FROM quiz_answers WHERE question_id = ? ORDER BY display_order, id', [(int) $question['id']]);
                foreach ($answers as $answer) {
                    Database::insert('quiz_answers', [
                        'question_id' => $questionId,
                        'answer_text' => $answer['answer_text'],
                        'is_correct' => (int) $answer['is_correct'],
                        'display_order' => (int) $answer['display_order'],
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }
            return $id;
        });
        Audit::log($admin['id'], 'course.quiz_duplicated', 'quiz', $newId, ['source_quiz' => (int) $quiz['id']]);
        Response::json(['id' => $newId], 201);
    }

    /** Move a quiz after a different chapter, or make it a final assessment. */
    public function moveQuiz(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $quiz = Database::one('SELECT * FROM quizzes WHERE id = ?', [(int) $params['id']]);
        if (!$quiz) {
            Response::notFound('Quiz not found.');
        }
        $data = Request::body();
        $kind = (string) ($data['kind'] ?? $quiz['kind'] ?? 'chapter');
        if (!in_array($kind, ['chapter', 'final'], true)) {
            Response::error('A quiz can be a chapter assessment or a final assessment.', 422);
        }

        $chapterId = null;
        if ($kind === 'chapter') {
            $chapterId = isset($data['chapter_id']) && $data['chapter_id'] !== null && $data['chapter_id'] !== ''
                ? (int) $data['chapter_id']
                : ($quiz['chapter_id'] !== null ? (int) $quiz['chapter_id'] : null);
            if ($chapterId === null) {
                Response::error('Choose the chapter this quiz should follow.', 422);
            }
            $chapter = Database::one('SELECT id, course_id FROM course_chapters WHERE id = ?', [$chapterId]);
            if (!$chapter) {
                Response::notFound('Chapter not found.');
            }
            if ($quiz['course_id'] !== null && (int) $quiz['course_id'] !== (int) $chapter['course_id']) {
                Response::error('The quiz and the chapter belong to different courses.', 422);
            }
            $courseId = (int) $chapter['course_id'];
        } else {
            $courseId = (int) ($quiz['course_id'] ?? 0);
            if ($courseId <= 0) {
                Response::error('This quiz is not attached to a course.', 409);
            }
        }

        $order = isset($data['display_order'])
            ? (int) $data['display_order']
            : (int) Database::scalar('SELECT COALESCE(MAX(display_order),0) + 1 FROM quizzes WHERE course_id = ?', [$courseId]);

        Database::update('quizzes', [
            'course_id' => $courseId,
            'chapter_id' => $chapterId,
            'kind' => $kind,
            'course_lesson_id' => null,
            'display_order' => $order,
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [(int) $quiz['id']]);
        Audit::log($admin['id'], 'course.quiz_moved', 'quiz', (int) $quiz['id'], ['kind' => $kind, 'chapter_id' => $chapterId]);
        Response::json(['moved' => true, 'kind' => $kind, 'chapter_id' => $chapterId]);
    }

    // -----------------------------------------------------------------------
    // Learning sequence, publication and learning materials
    // -----------------------------------------------------------------------

    public function reorderChapters(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $courseId = (int) $params['id'];
        if (!Database::scalar('SELECT id FROM courses WHERE id = ?', [$courseId])) {
            Response::notFound('Course not found.');
        }
        $ids = array_values(array_filter(array_map('intval', (array) Request::input('chapters', []))));
        $existing = array_map('intval', array_column(
            Database::all('SELECT id FROM course_chapters WHERE course_id = ?', [$courseId]),
            'id'
        ));
        sort($existing);
        $submitted = $ids;
        sort($submitted);
        if ($ids === [] || $submitted !== $existing) {
            Response::error('Send the full chapter order for this course.', 422);
        }

        Database::transaction(function () use ($ids, $courseId): void {
            // Temporary negative numbers avoid collisions on the unique
            // (course_id, chapter_number) constraint while renumbering.
            foreach ($ids as $index => $id) {
                Database::execute('UPDATE course_chapters SET chapter_number = ? WHERE id = ? AND course_id = ?', [-(1000 + $index), $id, $courseId]);
            }
            foreach ($ids as $index => $id) {
                Database::execute('UPDATE course_chapters SET chapter_number = ?, display_order = ? WHERE id = ? AND course_id = ?', [$index + 1, $index + 1, $id, $courseId]);
            }
        });
        Audit::log($admin['id'], 'course.chapters_reordered', 'course', $courseId);
        Response::json(['reordered' => true]);
    }

    public function reorderChapterItems(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $chapter = Database::one('SELECT id, course_id FROM course_chapters WHERE id = ?', [(int) $params['id']]);
        if (!$chapter) {
            Response::notFound('Chapter not found.');
        }
        $chapterId = (int) $chapter['id'];

        $lessonIds = array_values(array_filter(array_map('intval', (array) Request::input('lessons', []))));
        if ($lessonIds !== []) {
            $existing = array_map('intval', array_column(
                Database::all('SELECT id FROM course_lessons WHERE chapter_id = ?', [$chapterId]),
                'id'
            ));
            $submitted = $lessonIds;
            sort($existing);
            sort($submitted);
            if ($submitted !== $existing) {
                Response::error('Send the full lesson order for this chapter.', 422);
            }
            foreach ($lessonIds as $index => $id) {
                Database::execute('UPDATE course_lessons SET display_order = ? WHERE id = ? AND chapter_id = ?', [$index + 1, $id, $chapterId]);
            }
        }

        $quizIds = array_values(array_filter(array_map('intval', (array) Request::input('quizzes', []))));
        if ($quizIds !== []) {
            $existing = array_map('intval', array_column(
                Database::all('SELECT id FROM quizzes WHERE chapter_id = ?', [$chapterId]),
                'id'
            ));
            $submitted = $quizIds;
            sort($existing);
            sort($submitted);
            if ($submitted !== $existing) {
                Response::error('Send the full assessment order for this chapter.', 422);
            }
            foreach ($quizIds as $index => $id) {
                Database::execute('UPDATE quizzes SET display_order = ? WHERE id = ? AND chapter_id = ?', [$index + 1, $id, $chapterId]);
            }
        }

        Audit::log($admin['id'], 'course.chapter_items_reordered', 'course_chapter', $chapterId);
        Response::json(['reordered' => true]);
    }

    public function moveLesson(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $lesson = Database::one('SELECT * FROM course_lessons WHERE id = ?', [(int) $params['id']]);
        if (!$lesson) {
            Response::notFound('Lesson not found.');
        }
        $data = Request::body();
        $targetId = isset($data['chapter_id']) ? (int) $data['chapter_id'] : (int) $lesson['chapter_id'];
        $target = Database::one('SELECT id, course_id FROM course_chapters WHERE id = ?', [$targetId]);
        if (!$target) {
            Response::notFound('The destination chapter was not found.');
        }
        $source = Database::one('SELECT course_id FROM course_chapters WHERE id = ?', [(int) $lesson['chapter_id']]);
        if (!$source || (int) $source['course_id'] !== (int) $target['course_id']) {
            Response::error('Lessons can only move within the same course.', 422);
        }
        $order = isset($data['display_order'])
            ? (int) $data['display_order']
            : (int) Database::scalar('SELECT COALESCE(MAX(display_order),0) + 1 FROM course_lessons WHERE chapter_id = ?', [$targetId]);
        Database::update('course_lessons', [
            'chapter_id' => $targetId,
            'display_order' => $order,
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [(int) $lesson['id']]);
        $this->refreshChapterCount($targetId);
        $this->refreshChapterCount((int) $lesson['chapter_id']);
        Audit::log($admin['id'], 'course.lesson_moved', 'course_lesson', (int) $lesson['id'], ['chapter_id' => $targetId]);
        Response::json(['moved' => true, 'chapter_id' => $targetId]);
    }

    public function updateCourseStatus(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $courseId = (int) $params['id'];
        $course = Database::one('SELECT id, publish_status, content_version FROM courses WHERE id = ?', [$courseId]);
        if (!$course) {
            Response::notFound('Course not found.');
        }
        $status = (string) Request::input('status', '');
        if (!in_array($status, ['draft', 'in_progress', 'review', 'published', 'unpublished', 'archived'], true)) {
            Response::error('Choose a valid course status.', 422);
        }
        if ($status === 'published') {
            $chapters = (int) Database::scalar('SELECT COUNT(*) FROM course_chapters WHERE course_id = ? AND is_active = 1', [$courseId]);
            if ($chapters === 0) {
                Response::error('Add at least one chapter before publishing this course.', 422);
            }
        }
        $updates = [
            'publish_status' => $status,
            'is_active' => $status === 'published' ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($status === 'published') {
            $updates['published_at'] = date('Y-m-d H:i:s');
            $updates['content_version'] = (int) $course['content_version'] + 1;
        }
        Database::update('courses', $updates, 'id = ?', [$courseId]);
        Audit::log($admin['id'], 'course.status_updated', 'course', $courseId, ['status' => $status]);
        Response::json(['publish_status' => $status, 'is_active' => $status === 'published']);
    }

    public function createResource(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $courseId = (int) $params['id'];
        if (!Database::scalar('SELECT id FROM courses WHERE id = ?', [$courseId])) {
            Response::notFound('Course not found.');
        }
        $data = Request::body();
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            Response::error('A resource title is required.', 422, ['title' => 'Resource title is required.']);
        }
        $type = (string) ($data['resource_type'] ?? 'document');
        if (!in_array($type, ['document', 'video', 'link'], true)) {
            $type = 'document';
        }

        $chapterId = !empty($data['chapter_id']) ? (int) $data['chapter_id'] : null;
        if ($chapterId !== null && !Database::scalar('SELECT id FROM course_chapters WHERE id = ? AND course_id = ?', [$chapterId, $courseId])) {
            Response::error('The selected chapter does not belong to this course.', 422);
        }
        $lessonId = !empty($data['lesson_id']) ? (int) $data['lesson_id'] : null;
        if ($lessonId !== null) {
            $belongs = Database::scalar(
                'SELECT cl.id FROM course_lessons cl JOIN course_chapters cc ON cc.id = cl.chapter_id WHERE cl.id = ? AND cc.course_id = ?',
                [$lessonId, $courseId]
            );
            if (!$belongs) {
                Response::error('The selected lesson does not belong to this course.', 422);
            }
        }

        $fileId = !empty($data['file_id']) ? (int) $data['file_id'] : null;
        $url = trim((string) ($data['external_url'] ?? '')) ?: null;
        if ($type === 'document') {
            if ($fileId === null) {
                Response::error('Upload the document first, then attach it to the course.', 422);
            }
            $file = Database::one('SELECT id, bucket, related_id FROM uploaded_files WHERE id = ?', [$fileId]);
            if (!$file) {
                Response::error('The uploaded file could not be found.', 422);
            }
            if ((string) $file['bucket'] === 'course' && (int) ($file['related_id'] ?? 0) !== $courseId) {
                Database::update('uploaded_files', ['related_id' => $courseId], 'id = ?', [$fileId]);
            }
        } elseif ($url === null) {
            Response::error('Provide the link for this resource.', 422);
        }

        $id = Database::insert('course_resources', [
            'course_id' => $courseId,
            'chapter_id' => $chapterId,
            'lesson_id' => $lessonId,
            'title' => mb_substr($title, 0, 255),
            'description' => trim((string) ($data['description'] ?? '')),
            'resource_type' => $type,
            'file_id' => $type === 'document' ? $fileId : null,
            'external_url' => $type === 'document' ? null : $url,
            'is_downloadable' => !empty($data['is_downloadable']) ? 1 : ($type === 'document' ? 1 : 0),
            'display_order' => (int) Database::scalar('SELECT COALESCE(MAX(display_order),0) + 1 FROM course_resources WHERE course_id = ?', [$courseId]),
            'created_by' => (int) $admin['id'],
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        Audit::log($admin['id'], 'course.resource_created', 'course_resource', $id, ['course_id' => $courseId]);
        Response::json(['id' => $id], 201);
    }

    public function deleteResource(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $resource = Database::one('SELECT id, course_id FROM course_resources WHERE id = ?', [(int) $params['id']]);
        if (!$resource) {
            Response::notFound('Resource not found.');
        }
        Database::execute('DELETE FROM course_resources WHERE id = ?', [(int) $resource['id']]);
        Audit::log($admin['id'], 'course.resource_deleted', 'course_resource', (int) $resource['id'], ['course_id' => (int) $resource['course_id']]);
        Response::json(['deleted' => true]);
    }

    // -----------------------------------------------------------------------

    /** @return list<string> */
    private function objectives(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map(
                static fn ($item): string => is_array($item) ? '' : trim((string) $item),
                $value
            )));
        }
        $lines = preg_split('/\r\n|\r|\n/', (string) $value) ?: [];
        return array_values(array_filter(array_map('trim', $lines)));
    }

    /** @param array<string,mixed> $quiz */
    private function withQuestions(array $quiz): array
    {
        $questions = Database::all(
            'SELECT id, question_text, question_type, points, display_order
             FROM quiz_questions WHERE quiz_id = ? ORDER BY display_order, id',
            [(int) $quiz['id']]
        );
        foreach ($questions as &$question) {
            $question['options'] = Database::all(
                'SELECT id, answer_text, is_correct, display_order FROM quiz_answers
                 WHERE question_id = ? ORDER BY display_order, id',
                [(int) $question['id']]
            );
            $question['accepted_answers'] = array_values(array_map(
                static fn (array $option): string => (string) $option['answer_text'],
                array_filter($question['options'], static fn (array $option): bool => (int) $option['is_correct'] === 1)
            ));
        }
        unset($question);
        $quiz['questions'] = $questions;
        $quiz['is_published'] = (int) ($quiz['is_published'] ?? 1) === 1;
        $quiz['is_active'] = (int) ($quiz['is_active'] ?? 1) === 1;
        $quiz['randomize_questions'] = (int) ($quiz['randomize_questions'] ?? 0) === 1;
        $quiz['randomize_answers'] = (int) ($quiz['randomize_answers'] ?? 0) === 1;
        $quiz['show_results'] = (int) ($quiz['show_results'] ?? 1) === 1;
        return $quiz;
    }

    /** @return list<array<string,mixed>> */
    private function quizRows(string $where, array $params): array
    {
        $rows = Database::all(
            'SELECT id, course_id, chapter_id, course_lesson_id, title, description, instructions,
                    passing_score, max_attempts, time_limit, is_active, is_published, kind, requirement,
                    display_order, randomize_questions, randomize_answers, show_results
             FROM quizzes WHERE ' . $where . ' ORDER BY display_order ASC, id ASC',
            $params
        );
        return array_map([$this, 'withQuestions'], $rows);
    }

    /** @return list<array<string,mixed>> */
    private function quizzesForLesson(int $lessonId): array
    {
        return $this->quizRows('course_lesson_id = ?', [$lessonId]);
    }

    /** @return list<array<string,mixed>> */
    private function quizzesForChapter(int $chapterId): array
    {
        return $this->quizRows("chapter_id = ? AND kind = 'chapter'", [$chapterId]);
    }

    /** @return list<array<string,mixed>> */
    private function finalQuizzes(int $courseId): array
    {
        return $this->quizRows("course_id = ? AND kind = 'final'", [$courseId]);
    }

    /** @return list<array<string,mixed>> */
    private function resourcesFor(string $where, array $params): array
    {
        if (!in_array($where, ['course_id = ?', 'chapter_id = ?'], true)) {
            return [];
        }
        return Database::all(
            'SELECT r.id, r.course_id, r.chapter_id, r.lesson_id, r.title, r.description, r.resource_type,
                    r.file_id, r.external_url, r.is_downloadable, r.display_order, f.original_name AS file_name
             FROM course_resources r LEFT JOIN uploaded_files f ON f.id = r.file_id
             WHERE r.' . $where . ' ORDER BY r.display_order, r.id',
            $params
        );
    }

    /** @return array<string,mixed> */
    private function quizInput(): array
    {
        $data = Request::body();
        $errors = Validator::check($data, ['title' => 'required|min:3|max:255']);
        $questions = $data['questions'] ?? [];
        if (!is_array($questions) || $questions === []) {
            $errors['questions'] = 'Add at least one question.';
        } else {
            foreach ($questions as $index => $question) {
                $type = (string) ($question['question_type'] ?? 'multiple_choice');
                if (trim((string) ($question['question_text'] ?? '')) === '') {
                    $errors['questions'] = 'Question ' . ($index + 1) . ' needs text.';
                    break;
                }
                if ($type === 'short_answer') {
                    $accepted = $question['accepted_answers'] ?? ($question['correct_answer'] ?? '');
                    $list = is_array($accepted)
                        ? array_filter(array_map(static fn ($v): string => trim((string) $v), $accepted))
                        : array_filter([trim((string) $accepted)]);
                    if ($list === []) {
                        $errors['questions'] = 'Question ' . ($index + 1) . ' needs at least one accepted answer.';
                        break;
                    }
                    continue;
                }
                $options = $question['options'] ?? [];
                if (!is_array($options) || count($options) < 2) {
                    $errors['questions'] = 'Question ' . ($index + 1) . ' needs at least two options.';
                    break;
                }
                foreach ($options as $option) {
                    if (trim((string) ($option['answer_text'] ?? '')) === '') {
                        $errors['questions'] = 'Question ' . ($index + 1) . ' has an empty option.';
                        break 2;
                    }
                }
                $correct = array_filter($options, static fn ($o): bool => !empty($o['is_correct']));
                if (count($correct) !== 1) {
                    $errors['questions'] = 'Question ' . ($index + 1) . ' needs exactly one correct option.';
                    break;
                }
            }
        }
        Validator::abortIfInvalid($errors);

        $requirement = (string) ($data['requirement'] ?? 'optional');
        if (!in_array($requirement, ['optional', 'chapter', 'gate', 'course'], true)) {
            $requirement = 'optional';
        }

        return [
            'title' => trim((string) $data['title']),
            'description' => trim((string) ($data['description'] ?? '')),
            'instructions' => trim((string) ($data['instructions'] ?? '')),
            'passing_score' => min(100, max(1, (int) ($data['passing_score'] ?? 70))),
            'max_attempts' => max(1, (int) ($data['max_attempts'] ?? 3)),
            'time_limit' => max(0, (int) ($data['time_limit'] ?? 0)),
            'requirement' => $requirement,
            'randomize_questions' => filter_var($data['randomize_questions'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            'randomize_answers' => filter_var($data['randomize_answers'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            'show_results' => array_key_exists('show_results', $data) && !filter_var($data['show_results'], FILTER_VALIDATE_BOOLEAN) ? 0 : 1,
            'is_published' => array_key_exists('is_published', $data) && !filter_var($data['is_published'], FILTER_VALIDATE_BOOLEAN) ? 0 : 1,
            'display_order' => array_key_exists('display_order', $data) ? (int) $data['display_order'] : null,
            'questions' => array_values($questions),
        ];
    }

    /** @param array<string,mixed> $payload */
    private function writeQuiz(array $payload, ?int $quizId, ?int $courseLessonId, int $courseId, ?int $chapterId, string $kind): int
    {
        return Database::transaction(function () use ($payload, $quizId, $courseLessonId, $courseId, $chapterId, $kind): int {
            $fields = [
                'title' => $payload['title'],
                'description' => $payload['description'],
                'instructions' => $payload['instructions'],
                'passing_score' => $payload['passing_score'],
                'max_attempts' => $payload['max_attempts'],
                'time_limit' => $payload['time_limit'],
                'requirement' => $payload['requirement'],
                'randomize_questions' => $payload['randomize_questions'],
                'randomize_answers' => $payload['randomize_answers'],
                'show_results' => $payload['show_results'],
                'is_active' => 1,
                'is_published' => $payload['is_published'],
                'course_id' => $courseId,
                'chapter_id' => $chapterId,
                'kind' => $kind,
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            if ($quizId === null) {
                // lesson_id stays NULL for quizzes authored on the modern
                // course_lessons curriculum; course_lesson_id carries the link.
                $fields['course_lesson_id'] = $courseLessonId;
                $fields['display_order'] = $payload['display_order'] ?? (int) Database::scalar(
                    'SELECT COALESCE(MAX(display_order),0) + 1 FROM quizzes WHERE course_id = ?',
                    [$courseId]
                );
                $fields['created_at'] = date('Y-m-d H:i:s');
                $quizId = Database::insert('quizzes', $fields);
            } else {
                $fields['course_lesson_id'] = $courseLessonId;
                if ($payload['display_order'] !== null) {
                    $fields['display_order'] = $payload['display_order'];
                }
                Database::update('quizzes', $fields, 'id = ?', [$quizId]);
                $existingQuestions = Database::all('SELECT id FROM quiz_questions WHERE quiz_id = ?', [$quizId]);
                foreach ($existingQuestions as $question) {
                    Database::execute('DELETE FROM quiz_answers WHERE question_id = ?', [(int) $question['id']]);
                }
                Database::execute('DELETE FROM quiz_questions WHERE quiz_id = ?', [$quizId]);
            }

            foreach ($payload['questions'] as $order => $question) {
                $type = in_array($question['question_type'] ?? '', ['multiple_choice', 'true_false', 'short_answer'], true)
                    ? (string) $question['question_type']
                    : 'multiple_choice';
                $questionId = Database::insert('quiz_questions', [
                    'quiz_id' => $quizId,
                    'question_text' => trim((string) $question['question_text']),
                    'question_type' => $type,
                    'display_order' => $order + 1,
                    'points' => max(1, (int) ($question['points'] ?? 1)),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                if ($type === 'short_answer') {
                    $accepted = $question['accepted_answers'] ?? ($question['correct_answer'] ?? '');
                    $accepted = is_array($accepted) ? $accepted : [$accepted];
                    $accepted = array_values(array_unique(array_filter(array_map(
                        static fn ($value): string => trim((string) $value),
                        $accepted
                    ))));
                    foreach ($accepted as $index => $answer) {
                        Database::insert('quiz_answers', [
                            'question_id' => $questionId,
                            'answer_text' => $answer,
                            'is_correct' => 1,
                            'display_order' => $index + 1,
                            'created_at' => date('Y-m-d H:i:s'),
                        ]);
                    }
                    continue;
                }

                foreach ($question['options'] as $optionOrder => $option) {
                    Database::insert('quiz_answers', [
                        'question_id' => $questionId,
                        'answer_text' => trim((string) ($option['answer_text'] ?? '')),
                        'is_correct' => !empty($option['is_correct']) ? 1 : 0,
                        'display_order' => $optionOrder + 1,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            return $quizId;
        });
    }

    private function refreshChapterCount(int $chapterId): void
    {
        $count = (int) Database::scalar('SELECT COUNT(*) FROM course_lessons WHERE chapter_id = ?', [$chapterId]);
        Database::execute('UPDATE course_chapters SET lesson_count = ? WHERE id = ?', [$count, $chapterId]);
    }
}
