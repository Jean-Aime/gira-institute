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
        $courseId = (int) $params['id'];
        $course = Database::one(
            'SELECT id, title, description, category_id, price, duration, image_url, course_level,
                    delivery_mode, is_active, is_featured
             FROM courses WHERE id = ?',
            [$courseId]
        );
        if (!$course) {
            Response::notFound('Course not found.');
        }

        $chapters = Database::all(
            'SELECT id, chapter_number, title, description, content, lesson_count, is_active, display_order
             FROM course_chapters WHERE course_id = ? ORDER BY display_order ASC, chapter_number ASC, id ASC',
            [$courseId]
        );
        foreach ($chapters as &$chapter) {
            $lessons = Database::all(
                'SELECT id, title, content, video_url, duration FROM course_lessons WHERE chapter_id = ? ORDER BY id',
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
                'quizzes' => (int) Database::scalar(
                    'SELECT COUNT(*) FROM quizzes q JOIN course_lessons cl ON cl.id = q.course_lesson_id
                     JOIN course_chapters cc ON cc.id = cl.chapter_id WHERE cc.course_id = ?',
                    [$courseId]
                ),
            ],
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

        $id = Database::insert('course_chapters', [
            'course_id' => $courseId,
            'chapter_number' => isset($data['chapter_number']) ? (int) $data['chapter_number'] : $nextNumber,
            'title' => mb_substr($title, 0, 255),
            'description' => trim((string) ($data['description'] ?? '')),
            'content' => trim((string) ($data['content'] ?? '')),
            'lesson_count' => 0,
            'is_active' => 1,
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
        foreach (['chapter_number', 'display_order'] as $field) {
            if (array_key_exists($field, $data)) {
                $updates[$field] = (int) $data[$field];
            }
        }
        if (array_key_exists('is_active', $data)) {
            $updates['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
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
        );
        if ($hasProgress) {
            Database::update('course_chapters', ['is_active' => 0, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $chapter['id']]);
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
        $id = Database::insert('course_lessons', [
            'chapter_id' => (int) $chapter['id'],
            'title' => mb_substr($title, 0, 255),
            'content' => trim((string) ($data['content'] ?? '')),
            'video_url' => trim((string) ($data['video_url'] ?? '')) ?: null,
            'duration' => isset($data['duration']) && $data['duration'] !== '' ? (int) $data['duration'] : null,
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
        $lesson = Database::one('SELECT * FROM course_lessons WHERE id = ?', [(int) $params['id']]);
        if (!$lesson) {
            Response::notFound('Lesson not found.');
        }
        $payload = $this->quizInput();
        $quizId = $this->writeQuiz($payload, null, (int) $lesson['id']);
        Audit::log($admin['id'], 'course.quiz_created', 'quiz', $quizId, ['lesson_id' => (int) $lesson['id']]);
        Response::json(['id' => $quizId], 201);
    }

    public function updateQuiz(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $quiz = Database::one('SELECT * FROM quizzes WHERE id = ?', [(int) $params['id']]);
        if (!$quiz) {
            Response::notFound('Quiz not found.');
        }
        $payload = $this->quizInput();
        $this->writeQuiz($payload, (int) $quiz['id'], $quiz['course_lesson_id'] !== null ? (int) $quiz['course_lesson_id'] : null);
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
        Database::execute('DELETE FROM quizzes WHERE id = ?', [(int) $params['id']]);
        Audit::log($admin['id'], 'course.quiz_deleted', 'quiz', (int) $params['id']);
        Response::json(['deleted' => true]);
    }

    // -----------------------------------------------------------------------

    /** @return list<array<string,mixed>> */
    private function quizzesForLesson(int $lessonId): array
    {
        $quizzes = Database::all(
            'SELECT id, title, description, passing_score, max_attempts, time_limit, is_active
             FROM quizzes WHERE course_lesson_id = ? ORDER BY id',
            [$lessonId]
        );
        foreach ($quizzes as &$quiz) {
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
            }
            unset($question);
            $quiz['questions'] = $questions;
        }
        unset($quiz);
        return $quizzes;
    }

    /** @return array{title:string,description:string,passing_score:int,max_attempts:int,time_limit:int,questions:list<array<string,mixed>>} */
    private function quizInput(): array
    {
        $data = Request::body();
        $errors = Validator::check($data, ['title' => 'required|min:3|max:255']);
        $questions = $data['questions'] ?? [];
        if (!is_array($questions) || $questions === []) {
            $errors['questions'] = 'Add at least one question.';
        } elseif (is_array($questions)) {
            foreach ($questions as $index => $question) {
                $options = $question['options'] ?? [];
                if (trim((string) ($question['question_text'] ?? '')) === '') {
                    $errors['questions'] = 'Question ' . ($index + 1) . ' needs text.';
                    break;
                }
                if (!is_array($options) || count($options) < 2) {
                    $errors['questions'] = 'Question ' . ($index + 1) . ' needs at least two options.';
                    break;
                }
                $correct = array_filter($options, static fn ($o): bool => !empty($o['is_correct']));
                if (count($correct) !== 1) {
                    $errors['questions'] = 'Question ' . ($index + 1) . ' needs exactly one correct option.';
                    break;
                }
            }
        }
        Validator::abortIfInvalid($errors);

        return [
            'title' => trim((string) $data['title']),
            'description' => trim((string) ($data['description'] ?? '')),
            'passing_score' => min(100, max(1, (int) ($data['passing_score'] ?? 70))),
            'max_attempts' => max(1, (int) ($data['max_attempts'] ?? 3)),
            'time_limit' => max(0, (int) ($data['time_limit'] ?? 0)),
            'questions' => array_values($questions),
        ];
    }

    /** @param array<string,mixed> $payload */
    private function writeQuiz(array $payload, ?int $quizId, ?int $courseLessonId): int
    {
        return Database::transaction(function () use ($payload, $quizId, $courseLessonId): int {
            $fields = [
                'title' => $payload['title'],
                'description' => $payload['description'],
                'passing_score' => $payload['passing_score'],
                'max_attempts' => $payload['max_attempts'],
                'time_limit' => $payload['time_limit'],
                'is_active' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            if ($quizId === null) {
                // lesson_id stays NULL for quizzes authored on the modern
                // course_lessons curriculum; course_lesson_id carries the link.
                $fields['course_lesson_id'] = $courseLessonId;
                $fields['created_at'] = date('Y-m-d H:i:s');
                $quizId = Database::insert('quizzes', $fields);
            } else {
                Database::update('quizzes', $fields, 'id = ?', [$quizId]);
                $existingQuestions = Database::all('SELECT id FROM quiz_questions WHERE quiz_id = ?', [$quizId]);
                foreach ($existingQuestions as $question) {
                    Database::execute('DELETE FROM quiz_answers WHERE question_id = ?', [(int) $question['id']]);
                }
                Database::execute('DELETE FROM quiz_questions WHERE quiz_id = ?', [$quizId]);
            }

            foreach ($payload['questions'] as $order => $question) {
                $type = in_array($question['question_type'] ?? '', ['multiple_choice', 'true_false'], true)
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
