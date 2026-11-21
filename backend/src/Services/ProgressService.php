<?php

declare(strict_types=1);

namespace Gira\Services;

use Gira\Core\Database;
use Gira\Core\Notify;
use Gira\Core\Reference;

/**
 * Authoritative learning-progress engine.
 *
 * Progress is calculated from persisted records only:
 *   - required, published lessons completed by the student;
 *   - required quizzes (chapter / gate / course) passed at least once.
 *
 * Optional quizzes never block completion. Chapters complete when their own
 * required lessons and chapter-required quizzes are satisfied. A course is
 * completed only when every required activity is satisfied; reaching the last
 * page is not enough. Certificates are issued from that completion event.
 */
final class ProgressService
{
    /**
     * Full curriculum for a course with resolved quizzes.
     * @return array{chapters:list<array<string,mixed>>,quizzes:list<array<string,mixed>>,legacy:bool}
     */
    public static function curriculum(int $courseId): array
    {
        $chapters = Database::all(
            'SELECT id, chapter_number, title, description, content, learning_objectives, is_active, is_published, display_order
             FROM course_chapters WHERE course_id = ? AND is_active = 1
             ORDER BY display_order ASC, chapter_number ASC, id ASC',
            [$courseId]
        );

        $lessonsByChapter = [];
        $lessonChapter = [];
        $lessons = Database::all(
            'SELECT cl.id, cl.chapter_id, cl.title, cl.content, cl.video_url, cl.duration, cl.display_order,
                    cl.is_required, cl.is_published
             FROM course_lessons cl
             JOIN course_chapters cc ON cc.id = cl.chapter_id
             WHERE cc.course_id = ? AND cc.is_active = 1
             ORDER BY cl.display_order ASC, cl.id ASC',
            [$courseId]
        );
        foreach ($lessons as $lesson) {
            $lesson['is_required'] = (int) $lesson['is_required'] === 1;
            $lesson['is_published'] = (int) $lesson['is_published'] === 1;
            $lesson['quizzes'] = [];
            $lessonsByChapter[(int) $lesson['chapter_id']][] = $lesson;
            $lessonChapter[(int) $lesson['id']] = (int) $lesson['chapter_id'];
        }

        $subheaders = [];
        foreach (Database::all(
            'SELECT cs.id, cs.chapter_id, cs.subheader_number, cs.title, cs.content, cs.display_order
             FROM course_subheaders cs JOIN course_chapters cc ON cc.id = cs.chapter_id
             WHERE cc.course_id = ? AND cs.is_active = 1 ORDER BY cs.display_order, cs.id',
            [$courseId]
        ) as $subheader) {
            $subheaders[(int) $subheader['chapter_id']][] = $subheader;
        }

        $quizzes = self::quizzes($courseId);
        $quizzesByChapter = [];
        foreach ($quizzes as $quiz) {
            if ($quiz['chapter_id'] !== null) {
                $quizzesByChapter[(int) $quiz['chapter_id']][] = $quiz;
            }
            if ($quiz['course_lesson_id'] !== null && isset($lessonChapter[(int) $quiz['course_lesson_id']])) {
                $chapterId = $lessonChapter[(int) $quiz['course_lesson_id']];
                foreach ($lessonsByChapter[$chapterId] as &$lesson) {
                    if ((int) $lesson['id'] === (int) $quiz['course_lesson_id']) {
                        $lesson['quizzes'][] = $quiz;
                    }
                }
                unset($lesson);
            }
        }

        $result = [];
        foreach ($chapters as $chapter) {
            $chapterId = (int) $chapter['id'];
            $chapter['id'] = $chapterId;
            $chapter['objectives'] = self::listValue($chapter['learning_objectives'] ?? null);
            $chapter['lessons'] = $lessonsByChapter[$chapterId] ?? [];
            $chapter['subheaders'] = $subheaders[$chapterId] ?? [];
            $chapter['quizzes'] = $quizzesByChapter[$chapterId] ?? [];
            $result[] = $chapter;
        }

        if ($result === []) {
            return self::legacyCurriculum($courseId);
        }

        return ['chapters' => $result, 'quizzes' => $quizzes, 'legacy' => false];
    }

    /**
     * Active, published quizzes for a course with their placement resolved.
     * @return list<array<string,mixed>>
     */
    public static function quizzes(int $courseId): array
    {
        $rows = Database::all(
            'SELECT q.id, q.title, q.description, q.instructions, q.passing_score, q.max_attempts, q.time_limit,
                    q.is_active, q.is_published, q.course_id, q.chapter_id, q.course_lesson_id, q.kind,
                    q.requirement, q.display_order, q.randomize_questions, q.randomize_answers, q.show_results
             FROM quizzes q
             WHERE (q.course_id = ? OR q.course_id IS NULL) AND q.is_active = 1
             ORDER BY q.display_order ASC, q.id ASC',
            [$courseId]
        );

        $resolved = [];
        foreach ($rows as $row) {
            $chapterId = $row['chapter_id'] !== null ? (int) $row['chapter_id'] : null;
            if ($chapterId === null && $row['course_lesson_id'] !== null) {
                $chapterId = Database::scalar(
                    'SELECT chapter_id FROM course_lessons WHERE id = ?',
                    [(int) $row['course_lesson_id']]
                );
                $chapterId = $chapterId !== null ? (int) $chapterId : null;
            }
            $row['id'] = (int) $row['id'];
            $row['chapter_id'] = $chapterId;
            $row['course_lesson_id'] = $row['course_lesson_id'] !== null ? (int) $row['course_lesson_id'] : null;
            $row['passing_score'] = (int) $row['passing_score'];
            $row['max_attempts'] = (int) $row['max_attempts'];
            $row['time_limit'] = (int) $row['time_limit'];
            $row['is_published'] = (int) $row['is_published'] === 1;
            $row['requirement'] = (string) ($row['requirement'] ?? 'optional');
            $row['kind'] = (string) ($row['kind'] ?? 'chapter');
            $row['question_count'] = (int) Database::scalar('SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = ?', [$row['id']]);
            // A quiz must belong to this course; course_id NULL rows are legacy
            // lesson quizzes, checked against their lesson/chapter chain.
            if ($row['course_id'] === null) {
                $belongs = $chapterId !== null && (bool) Database::scalar(
                    'SELECT id FROM course_chapters WHERE id = ? AND course_id = ?',
                    [$chapterId, $courseId]
                );
                if (!$belongs) {
                    continue;
                }
            }
            $resolved[] = $row;
        }

        return $resolved;
    }

    /** @return array{chapters:list<array<string,mixed>>,quizzes:list<array<string,mixed>>,legacy:bool} */
    private static function legacyCurriculum(int $courseId): array
    {
        $chapters = Database::all(
            'SELECT id, title, description FROM chapters WHERE course_id = ? AND is_active = 1 ORDER BY display_order, id',
            [$courseId]
        );
        $result = [];
        foreach ($chapters as $chapter) {
            $lessons = Database::all(
                'SELECT id, title, content, video_url, duration, is_free FROM lessons WHERE chapter_id = ? AND is_active = 1 ORDER BY display_order, id',
                [(int) $chapter['id']]
            );
            $result[] = [
                'id' => (int) $chapter['id'],
                'chapter_number' => 0,
                'title' => $chapter['title'],
                'description' => (string) $chapter['description'],
                'content' => '',
                'objectives' => [],
                'lessons' => array_map(static fn (array $l): array => [
                    'id' => (int) $l['id'],
                    'chapter_id' => (int) $chapter['id'],
                    'title' => $l['title'],
                    'content' => (string) ($l['content'] ?? ''),
                    'video_url' => $l['video_url'],
                    'duration' => $l['duration'] !== null ? (int) $l['duration'] : null,
                    'is_required' => true,
                    'is_published' => true,
                    'quizzes' => [],
                    'legacy' => true,
                ], $lessons),
                'subheaders' => [],
                'quizzes' => [],
                'legacy' => true,
            ];
        }
        return ['chapters' => $result, 'quizzes' => [], 'legacy' => true];
    }

    /** @return array<int,array<string,mixed>> quiz id => attempt summary */
    public static function attemptSummary(int $userId, int $courseId): array
    {
        $rows = Database::all(
            "SELECT quiz_id, COUNT(*) AS attempts, MAX(passed) AS passed,
                    MAX(percentage) AS best_percentage, MAX(score) AS best_score, MAX(max_score) AS max_score,
                    MAX(completed_at) AS last_attempt_at,
                    SUM(CASE WHEN status = 'pending_review' THEN 1 ELSE 0 END) AS pending_review,
                    MAX(attempt_number) AS last_attempt_number
             FROM user_quiz_attempts WHERE user_id = ? AND course_id = ?
             GROUP BY quiz_id",
            [$userId, $courseId]
        );
        $summary = [];
        foreach ($rows as $row) {
            $summary[(int) $row['quiz_id']] = [
                'attempts' => (int) $row['attempts'],
                'passed' => (int) $row['passed'] === 1,
                'best_percentage' => (float) $row['best_percentage'],
                'best_score' => (float) $row['best_score'],
                'max_score' => (float) $row['max_score'],
                'last_attempt_at' => $row['last_attempt_at'],
                'pending_review' => (int) $row['pending_review'],
                'last_attempt_number' => (int) $row['last_attempt_number'],
            ];
        }
        return $summary;
    }

    /**
     * Calculate, persist and return a student's progress for a course.
     * @return array<string,mixed>
     */
    public static function snapshot(int $userId, int $courseId, bool $persist = true): array
    {
        $curriculum = self::curriculum($courseId);
        $attempts = self::attemptSummary($userId, $courseId);

        $completedLessons = [];
        foreach (Database::all(
            "SELECT section_id FROM user_section_progress
             WHERE user_id = ? AND course_id = ? AND section_type = 'lesson' AND is_completed = 1",
            [$userId, $courseId]
        ) as $row) {
            $completedLessons[(int) $row['section_id']] = true;
        }
        $legacyCompleted = [];
        foreach (Database::all(
            'SELECT lesson_id FROM user_progress WHERE user_id = ? AND course_id = ?',
            [$userId, $courseId]
        ) as $row) {
            $legacyCompleted[(int) $row['lesson_id']] = true;
        }

        $totalLessons = 0;
        $requiredLessons = 0;
        $completedLessonsCount = 0;
        $completedRequiredLessons = 0;
        $requiredQuizzes = 0;
        $passedRequiredQuizzes = 0;
        $chapterState = [];
        $totalChapters = 0;
        $completedChapters = 0;
        $remaining = 0;

        $ordered = $curriculum['chapters'];
        $locked = false;

        foreach ($ordered as $chapter) {
            $chapterId = (int) $chapter['id'];
            $totalChapters++;

            $chapterRequired = 0;
            $chapterCompletedCount = 0;
            $chapterHasActivity = false;

            foreach ($chapter['lessons'] as $lesson) {
                if (!($lesson['is_published'] ?? true)) {
                    continue;
                }
                $totalLessons++;
                $lessonId = (int) $lesson['id'];
                $isDone = isset($completedLessons[$lessonId]) || isset($legacyCompleted[$lessonId]);
                if ($isDone) {
                    $completedLessonsCount++;
                }
                if ($lesson['is_required'] ?? true) {
                    $requiredLessons++;
                    $chapterRequired++;
                    $chapterHasActivity = true;
                    if ($isDone) {
                        $completedRequiredLessons++;
                        $chapterCompletedCount++;
                    } else {
                        $remaining++;
                    }
                }
            }

            $chapterQuizzes = [];
            $chapterQuizPassed = true;
            $chapterBlockedByQuiz = false;
            $hasGate = false;
            foreach ($chapter['quizzes'] as $quiz) {
                if (!($quiz['is_published'] ?? true)) {
                    continue;
                }
                $quizId = (int) $quiz['id'];
                $requirement = (string) ($quiz['requirement'] ?? 'optional');
                $isRequired = in_array($requirement, ['chapter', 'gate', 'course'], true);
                $passed = (bool) ($attempts[$quizId]['passed'] ?? false);

                $chapterQuizzes[] = [
                    'id' => $quizId,
                    'title' => $quiz['title'],
                    'kind' => $quiz['kind'],
                    'requirement' => $requirement,
                    'passing_score' => (int) $quiz['passing_score'],
                    'max_attempts' => (int) $quiz['max_attempts'],
                    'time_limit' => (int) $quiz['time_limit'],
                    'question_count' => (int) $quiz['question_count'],
                    'is_required' => $isRequired,
                    'passed' => $passed,
                    'attempts' => (int) ($attempts[$quizId]['attempts'] ?? 0),
                    'best_percentage' => (float) ($attempts[$quizId]['best_percentage'] ?? 0),
                    'pending_review' => (int) ($attempts[$quizId]['pending_review'] ?? 0),
                    'last_attempt_at' => $attempts[$quizId]['last_attempt_at'] ?? null,
                ];

                if ($isRequired) {
                    $requiredQuizzes++;
                    $chapterHasActivity = true;
                    if ($passed) {
                        $passedRequiredQuizzes++;
                    } else {
                        $remaining++;
                        $chapterQuizPassed = false;
                    }
                    if (($requirement === 'chapter' || $requirement === 'gate') && !$passed) {
                        $chapterBlockedByQuiz = true;
                    }
                }
                if ($requirement === 'gate') {
                    $hasGate = true;
                }
            }

            $hasChapterLevelQuiz = count(array_filter(
                $chapterQuizzes,
                static fn (array $q): bool => $q['is_required'] && $q['kind'] !== 'final'
            )) > 0;
            $chapterDone = $chapterHasActivity
                && $chapterCompletedCount >= $chapterRequired
                && !$chapterBlockedByQuiz
                && ($chapterRequired > 0 || $hasChapterLevelQuiz);

            if ($chapterDone) {
                $completedChapters++;
            }

            $chapterState[$chapterId] = [
                'chapter_id' => $chapterId,
                'title' => $chapter['title'],
                'completed' => $chapterDone,
                'locked' => $locked,
                'required_lessons' => $chapterRequired,
                'completed_lessons' => max(0, $chapterCompletedCount),
                'quizzes' => $chapterQuizzes,
                'has_gate' => $hasGate,
            ];

            if ($hasGate && !$chapterQuizPassed) {
                $locked = true;
            }
        }

        // Final assessments are course-level activities.
        $finalQuizzes = [];
        foreach ($curriculum['quizzes'] as $quiz) {
            if (($quiz['kind'] ?? 'chapter') !== 'final') {
                continue;
            }
            if (!($quiz['is_published'] ?? true)) {
                continue;
            }
            $quizId = (int) $quiz['id'];
            $requirement = (string) ($quiz['requirement'] ?? 'optional');
            $isRequired = $requirement !== 'optional';
            $passed = (bool) ($attempts[$quizId]['passed'] ?? false);
            if ($isRequired) {
                $requiredQuizzes++;
                if ($passed) {
                    $passedRequiredQuizzes++;
                } else {
                    $remaining++;
                }
            }
            $finalQuizzes[] = [
                'id' => $quizId,
                'title' => $quiz['title'],
                'kind' => 'final',
                'requirement' => $requirement,
                'passing_score' => (int) $quiz['passing_score'],
                'max_attempts' => (int) $quiz['max_attempts'],
                'time_limit' => (int) $quiz['time_limit'],
                'question_count' => (int) $quiz['question_count'],
                'is_required' => $isRequired,
                'passed' => $passed,
                'attempts' => (int) ($attempts[$quizId]['attempts'] ?? 0),
                'best_percentage' => (float) ($attempts[$quizId]['best_percentage'] ?? 0),
                'pending_review' => (int) ($attempts[$quizId]['pending_review'] ?? 0),
                'last_attempt_at' => $attempts[$quizId]['last_attempt_at'] ?? null,
            ];
        }

        $totalRequired = $requiredLessons + $requiredQuizzes;
        $completedRequired = $completedRequiredLessons + $passedRequiredQuizzes;
        $percentage = $totalRequired > 0
            ? (int) min(100, floor(($completedRequired / $totalRequired) * 100))
            : 0;

        $enrollment = Database::one(
            'SELECT * FROM enrollments WHERE user_id = ? AND course_id = ? ORDER BY id DESC LIMIT 1',
            [$userId, $courseId]
        );

        $status = (string) ($enrollment['status'] ?? 'active');
        $certificate = null;
        $completedAt = $enrollment['completion_date'] ?? null;

        $requirementsMet = $totalRequired > 0 && $completedRequired >= $totalRequired;

        $allRequiredChaptersDone = true;
        foreach ($chapterState as $state) {
            $hasRequired = $state['required_lessons'] > 0
                || count(array_filter($state['quizzes'], static fn (array $q): bool => $q['is_required'] && $q['kind'] !== 'final')) > 0;
            if ($hasRequired && !$state['completed']) {
                $allRequiredChaptersDone = false;
                break;
            }
        }

        if ($persist && $enrollment) {
            self::persistChapterProgress($userId, $courseId, $chapterState);

            if ($percentage >= 100 && $requirementsMet && $allRequiredChaptersDone && $status !== 'completed') {
                $status = 'completed';
                $completedAt = date('Y-m-d H:i:s');
                Database::update('enrollments', [
                    'status' => 'completed',
                    'completion_date' => $completedAt,
                    'progress_percentage' => 100,
                ], 'id = ?', [(int) $enrollment['id']]);
                $certificate = self::issueCertificate($userId, $courseId);
                Notify::user($userId, 'Course completed', 'Congratulations — you have met every requirement. Your certificate is ready.', 'course_completed', '/certificates', $courseId, 'course');
            } else {
                Database::update('enrollments', [
                    'progress_percentage' => $percentage,
                    'last_accessed' => date('Y-m-d H:i:s'),
                ], 'id = ?', [(int) $enrollment['id']]);
            }
        }

        return [
            'percentage' => $percentage,
            'status' => $status,
            'completed_at' => $completedAt,
            'certificate' => $certificate ?? ($enrollment['certificate_url'] ?? null),
            'total_lessons' => $totalLessons,
            'required_lessons' => $requiredLessons,
            'completed_lessons' => $completedLessonsCount,
            'completed_required_lessons' => $completedRequiredLessons,
            'total_chapters' => $totalChapters,
            'completed_chapters' => $completedChapters,
            'required_quizzes' => $requiredQuizzes,
            'passed_required_quizzes' => $passedRequiredQuizzes,
            'remaining_activities' => max(0, $remaining),
            'has_requirements' => $totalRequired > 0,
            'resume' => self::resumePoint($userId, $courseId, $curriculum, $completedLessons, $legacyCompleted),
            'chapters' => $chapterState,
            'final_quizzes' => $finalQuizzes,
        ];
    }

    /**
     * Record an explicit lesson completion or reversal.
     * @return array<string,mixed>
     */
    public static function markLesson(int $userId, int $courseId, int $lessonId, bool $completed): array
    {
        $lesson = self::lessonForCourse($lessonId, $courseId);
        if ($lesson === null) {
            throw new \RuntimeException('This lesson does not belong to the course.');
        }

        $snapshot = self::snapshot($userId, $courseId, false);
        $chapterId = (int) $lesson['chapter_id'];
        if ($completed && ($snapshot['chapters'][$chapterId]['locked'] ?? false)) {
            throw new \RuntimeException('This chapter is locked until the required assessment in the previous chapter is passed.');
        }

        if (!empty($lesson['legacy'])) {
            $exists = Database::scalar('SELECT id FROM user_progress WHERE user_id = ? AND lesson_id = ? LIMIT 1', [$userId, $lessonId]);
            if ($completed && !$exists) {
                Database::insert('user_progress', [
                    'user_id' => $userId,
                    'course_id' => $courseId,
                    'lesson_id' => $lessonId,
                    'completed_at' => date('Y-m-d H:i:s'),
                    'progress_percentage' => 100,
                    'time_spent' => 0,
                ]);
            } elseif (!$completed && $exists) {
                Database::execute('DELETE FROM user_progress WHERE user_id = ? AND lesson_id = ?', [$userId, $lessonId]);
            }
        } else {
            $existing = Database::one(
                "SELECT id FROM user_section_progress WHERE user_id = ? AND section_id = ? AND section_type = 'lesson' LIMIT 1",
                [$userId, $lessonId]
            );
            if ($existing) {
                Database::update('user_section_progress', [
                    'is_completed' => $completed ? 1 : 0,
                    'completed_at' => $completed ? date('Y-m-d H:i:s') : null,
                    'last_accessed' => date('Y-m-d H:i:s'),
                ], 'id = ?', [(int) $existing['id']]);
            } else {
                Database::insert('user_section_progress', [
                    'user_id' => $userId,
                    'course_id' => $courseId,
                    'section_id' => $lessonId,
                    'section_type' => 'lesson',
                    'is_completed' => $completed ? 1 : 0,
                    'completed_at' => $completed ? date('Y-m-d H:i:s') : null,
                    'time_spent' => 0,
                    'last_accessed' => date('Y-m-d H:i:s'),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        self::recordAccess($userId, $courseId, $lessonId, 'lesson');
        return self::snapshot($userId, $courseId);
    }

    /** Remember where the student stopped so "Continue learning" works across devices. */
    public static function recordAccess(int $userId, int $courseId, ?int $sectionId, string $type = 'lesson'): void
    {
        $enrollment = Database::one(
            'SELECT id FROM enrollments WHERE user_id = ? AND course_id = ? ORDER BY id DESC LIMIT 1',
            [$userId, $courseId]
        );
        if (!$enrollment) {
            return;
        }
        $fields = [
            'last_section_type' => $type,
            'last_section_id' => $sectionId,
            'last_activity_at' => date('Y-m-d H:i:s'),
            'last_accessed' => date('Y-m-d H:i:s'),
        ];
        if ($type === 'lesson' && $sectionId !== null) {
            $fields['last_lesson_id'] = $sectionId;
        }
        Database::update('enrollments', $fields, 'id = ?', [(int) $enrollment['id']]);
    }

    /** @return array{lesson_id:int|null,chapter_id:int|null,title:string|null,type:string|null} */
    private static function resumePoint(int $userId, int $courseId, array $curriculum, array $completed, array $legacyCompleted): array
    {
        $enrollment = Database::one(
            'SELECT last_lesson_id, last_section_type, last_section_id FROM enrollments
             WHERE user_id = ? AND course_id = ? ORDER BY id DESC LIMIT 1',
            [$userId, $courseId]
        );
        $lastId = $enrollment['last_lesson_id'] !== null ? (int) $enrollment['last_lesson_id'] : null;
        $lastType = $enrollment['last_section_type'] ?? null;

        if ($lastType === 'quiz' && $enrollment['last_section_id'] !== null) {
            $quiz = Database::one('SELECT id, title, chapter_id FROM quizzes WHERE id = ? AND course_id = ?', [(int) $enrollment['last_section_id'], $courseId]);
            if ($quiz) {
                return ['lesson_id' => null, 'chapter_id' => $quiz['chapter_id'] !== null ? (int) $quiz['chapter_id'] : null, 'title' => (string) $quiz['title'], 'type' => 'quiz', 'quiz_id' => (int) $quiz['id']];
            }
        }

        if ($lastId !== null) {
            foreach ($curriculum['chapters'] as $chapter) {
                foreach ($chapter['lessons'] as $lesson) {
                    if ((int) $lesson['id'] === $lastId) {
                        return [
                            'lesson_id' => $lastId,
                            'chapter_id' => (int) $chapter['id'],
                            'title' => (string) $lesson['title'],
                            'type' => 'lesson',
                            'completed' => isset($completed[$lastId]) || isset($legacyCompleted[$lastId]),
                        ];
                    }
                }
            }
        }

        foreach ($curriculum['chapters'] as $chapter) {
            foreach ($chapter['lessons'] as $lesson) {
                if (!isset($completed[(int) $lesson['id']]) && !isset($legacyCompleted[(int) $lesson['id']]) && ($lesson['is_required'] ?? true)) {
                    return ['lesson_id' => (int) $lesson['id'], 'chapter_id' => (int) $chapter['id'], 'title' => (string) $lesson['title'], 'type' => 'lesson', 'completed' => false];
                }
            }
        }

        return ['lesson_id' => null, 'chapter_id' => null, 'title' => null, 'type' => null];
    }

    /** @return array<string,mixed>|null */
    private static function lessonForCourse(int $lessonId, int $courseId): ?array
    {
        $modern = Database::one(
            'SELECT cl.id, cl.chapter_id, cl.title, cl.is_required, cl.is_published
             FROM course_lessons cl JOIN course_chapters cc ON cc.id = cl.chapter_id
             WHERE cl.id = ? AND cc.course_id = ? LIMIT 1',
            [$lessonId, $courseId]
        );
        if ($modern) {
            return $modern;
        }
        $legacy = Database::one(
            'SELECT l.id, l.chapter_id, l.title FROM lessons l JOIN chapters c ON c.id = l.chapter_id
             WHERE l.id = ? AND c.course_id = ? LIMIT 1',
            [$lessonId, $courseId]
        );
        if ($legacy) {
            $legacy['legacy'] = true;
            return $legacy;
        }
        return null;
    }

    /** @param array<int,array<string,mixed>> $chapterState */
    private static function persistChapterProgress(int $userId, int $courseId, array $chapterState): void
    {
        foreach ($chapterState as $chapterId => $state) {
            if (!$state['completed']) {
                Database::execute(
                    'UPDATE user_chapter_progress SET is_completed = 0, completed_at = NULL WHERE user_id = ? AND chapter_id = ?',
                    [$userId, $chapterId]
                );
                continue;
            }
            $existing = Database::one(
                'SELECT id, completed_at FROM user_chapter_progress WHERE user_id = ? AND chapter_id = ? LIMIT 1',
                [$userId, $chapterId]
            );
            if ($existing) {
                if ((int) $existing['completed_at'] === 0 || $existing['completed_at'] === null) {
                    Database::update('user_chapter_progress', ['is_completed' => 1, 'completed_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $existing['id']]);
                } else {
                    Database::update('user_chapter_progress', ['is_completed' => 1], 'id = ?', [(int) $existing['id']]);
                }
            } else {
                Database::insert('user_chapter_progress', [
                    'user_id' => $userId,
                    'course_id' => $courseId,
                    'chapter_id' => $chapterId,
                    'is_completed' => 1,
                    'completed_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    private static function issueCertificate(int $userId, int $courseId): ?string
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
        Database::execute(
            'UPDATE enrollments SET certificate_issued = 1, certificate_url = ? WHERE user_id = ? AND course_id = ?',
            ['/verify/' . $number, $userId, $courseId]
        );
        return $number;
    }

    /** @return list<string> */
    public static function listValue(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map(static fn ($v): string => trim((string) $v), $value)));
        }
        if (!is_string($value) || trim($value) === '') {
            return [];
        }
        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map(static fn ($v): string => trim((string) $v), $decoded)));
        }
        $lines = preg_split('/\r\n|\r|\n/', $value) ?: [];
        return array_values(array_filter(array_map(static fn (string $line): string => trim($line), $lines)));
    }
}
