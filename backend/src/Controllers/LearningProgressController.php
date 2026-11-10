<?php

declare(strict_types=1);

namespace Gira\Controllers;

use Gira\Core\Auth;
use Gira\Core\Database;
use Gira\Core\Notify;
use Gira\Core\Request;
use Gira\Core\Response;
use Gira\Services\ProgressService;

/**
 * Staff visibility into learning activity for one course.
 *
 * Managers reach these endpoints only when their account holds the matching
 * permission; administrators hold every permission. Student data is scoped to
 * the requested course and never exposed across courses.
 */
final class LearningProgressController
{
    public function students(array $params): void
    {
        Auth::requirePermission('manage_courses');
        $courseId = (int) $params['id'];
        $this->requireCourse($courseId);

        $rows = $this->enrolledStudents($courseId);
        $students = [];
        foreach ($rows as $row) {
            $snapshot = ProgressService::snapshot((int) $row['user_id'], $courseId, false);
            $students[] = [
                'enrollment_id' => (int) $row['enrollment_id'],
                'student_id' => (int) $row['user_id'],
                'name' => (string) ($row['full_name'] ?: $row['email']),
                'email' => (string) $row['email'],
                'enrollment_status' => (string) $row['status'],
                'access_granted' => (int) $row['access_granted'] === 1,
                'enrolled_at' => $row['enrollment_date'],
                'completed_at' => $snapshot['completed_at'],
                'progress' => $snapshot['percentage'],
                'chapters' => array_values($snapshot['chapters']),
                'required_quizzes' => $snapshot['required_quizzes'],
                'passed_required_quizzes' => $snapshot['passed_required_quizzes'],
                'last_activity_at' => $row['last_activity_at'] ?? $row['last_accessed'] ?? $row['enrollment_date'],
                'at_risk' => $this->atRisk($snapshot, $row),
            ];
        }

        usort($students, static fn (array $a, array $b): int => $b['progress'] <=> $a['progress']);

        $progressValues = array_map(static fn (array $s): int => (int) $s['progress'], $students);
        $summary = [
            'enrolled' => count($students),
            'active' => count(array_filter($students, static fn (array $s): bool => $s['enrollment_status'] === 'active')),
            'completed' => count(array_filter($students, static fn (array $s): bool => $s['enrollment_status'] === 'completed')),
            'at_risk' => count(array_filter($students, static fn (array $s): bool => $s['at_risk'])),
            'average_progress' => $progressValues === [] ? 0 : (int) round(array_sum($progressValues) / count($progressValues)),
        ];

        Response::json(['summary' => $summary, 'students' => $students]);
    }

    public function student(array $params): void
    {
        Auth::requirePermission('manage_courses');
        $courseId = (int) $params['id'];
        $studentId = (int) $params['userId'];
        $this->requireCourse($courseId);

        $enrollment = Database::one(
            'SELECT e.*, u.full_name, u.email FROM enrollments e JOIN users u ON u.id = e.user_id
             WHERE e.course_id = ? AND e.user_id = ? ORDER BY e.id DESC LIMIT 1',
            [$courseId, $studentId]
        );
        if (!$enrollment) {
            Response::notFound('This student is not enrolled in the course.');
        }

        $snapshot = ProgressService::snapshot($studentId, $courseId, false);
        $attempts = Database::all(
            'SELECT a.id, a.quiz_id, q.title AS quiz_title, a.attempt_number, a.score, a.max_score,
                    a.percentage, a.passed, a.status, a.feedback, a.completed_at
             FROM user_quiz_attempts a JOIN quizzes q ON q.id = a.quiz_id
             WHERE a.user_id = ? AND a.course_id = ? ORDER BY a.completed_at DESC, a.id DESC',
            [$studentId, $courseId]
        );

        Response::json([
            'student' => [
                'id' => $studentId,
                'name' => (string) ($enrollment['full_name'] ?: $enrollment['email']),
                'email' => (string) $enrollment['email'],
                'enrollment_status' => (string) $enrollment['status'],
                'enrolled_at' => $enrollment['enrollment_date'],
                'last_activity_at' => $enrollment['last_activity_at'] ?? $enrollment['last_accessed'],
            ],
            'progress' => $snapshot,
            'attempts' => array_map(static fn (array $a): array => [
                'id' => (int) $a['id'],
                'quiz_id' => (int) $a['quiz_id'],
                'quiz_title' => $a['quiz_title'],
                'attempt_number' => (int) $a['attempt_number'],
                'score' => (float) $a['score'],
                'max_score' => (float) $a['max_score'],
                'percentage' => (float) $a['percentage'],
                'passed' => (int) $a['passed'] === 1,
                'status' => (string) $a['status'],
                'feedback' => $a['feedback'],
                'submitted_at' => $a['completed_at'],
            ], $attempts),
        ]);
    }

    public function analytics(array $params): void
    {
        Auth::requirePermission('view_analytics');
        $courseId = (int) $params['id'];
        $this->requireCourse($courseId);

        $rows = $this->enrolledStudents($courseId);
        $chapterTotals = [];
        $stalled = [];
        $progressValues = [];

        foreach ($rows as $row) {
            $snapshot = ProgressService::snapshot((int) $row['user_id'], $courseId, false);
            $progressValues[] = $snapshot['percentage'];
            foreach ($snapshot['chapters'] as $chapter) {
                $chapterId = (int) $chapter['chapter_id'];
                $chapterTotals[$chapterId] ??= [
                    'chapter_id' => $chapterId,
                    'title' => $chapter['title'],
                    'students' => 0,
                    'completed' => 0,
                    'quiz_attempted' => 0,
                ];
                $chapterTotals[$chapterId]['students']++;
                if ($chapter['completed']) {
                    $chapterTotals[$chapterId]['completed']++;
                }
                foreach ($chapter['quizzes'] as $quiz) {
                    if ($quiz['attempts'] > 0) {
                        $chapterTotals[$chapterId]['quiz_attempted']++;
                        break;
                    }
                }
            }
            if ($snapshot['percentage'] < 100 && $this->atRisk($snapshot, $row)) {
                $stalled[] = [
                    'student_id' => (int) $row['user_id'],
                    'name' => (string) ($row['full_name'] ?: $row['email']),
                    'progress' => $snapshot['percentage'],
                    'last_activity_at' => $row['last_activity_at'] ?? $row['last_accessed'] ?? $row['enrollment_date'],
                ];
            }
        }

        $chapters = array_values(array_map(static fn (array $c): array => [
            'chapter_id' => $c['chapter_id'],
            'title' => $c['title'],
            'students' => $c['students'],
            'completed' => $c['completed'],
            'completion_rate' => $c['students'] > 0 ? (int) round(($c['completed'] / $c['students']) * 100) : 0,
            'quiz_attempted' => $c['quiz_attempted'],
        ], $chapterTotals));
        usort($chapters, static fn (array $a, array $b): int => $a['completion_rate'] <=> $b['completion_rate']);

        $quizRows = Database::all(
            "SELECT a.quiz_id, q.title, COUNT(*) AS attempts, COUNT(DISTINCT a.user_id) AS students,
                    SUM(CASE WHEN a.passed = 1 THEN 1 ELSE 0 END) AS passes,
                    SUM(CASE WHEN a.status = 'pending_review' THEN 1 ELSE 0 END) AS pending,
                    AVG(a.percentage) AS average_percentage
             FROM user_quiz_attempts a JOIN quizzes q ON q.id = a.quiz_id
             WHERE a.course_id = ? GROUP BY a.quiz_id, q.title ORDER BY attempts DESC",
            [$courseId]
        );

        Response::json([
            'summary' => [
                'enrolled' => count($rows),
                'average_progress' => $progressValues === [] ? 0 : (int) round(array_sum($progressValues) / count($progressValues)),
                'completed' => count(array_filter($progressValues, static fn (int $p): bool => $p >= 100)),
                'stalled' => count($stalled),
            ],
            'chapters' => $chapters,
            'quizzes' => array_map(static fn (array $q): array => [
                'quiz_id' => (int) $q['quiz_id'],
                'title' => (string) $q['title'],
                'attempts' => (int) $q['attempts'],
                'students' => (int) $q['students'],
                'passes' => (int) $q['passes'],
                'pending_review' => (int) $q['pending'],
                'average_percentage' => (int) round((float) $q['average_percentage']),
                'pass_rate' => (int) $q['attempts'] > 0 ? (int) round(((int) $q['passes'] / (int) $q['attempts']) * 100) : 0,
            ], $quizRows),
            'stalled_students' => $stalled,
        ]);
    }

    /**
     * Submissions waiting for manual marking, with the student's answers and
     * the accepted answers so a marker can grade question by question.
     */
    public function attempts(array $params): void
    {
        Auth::requirePermission('manage_courses');
        $courseId = (int) $params['id'];
        $this->requireCourse($courseId);

        $rows = Database::all(
            "SELECT a.id, a.quiz_id, a.user_id, a.attempt_number, a.score, a.max_score, a.percentage,
                    a.status, a.completed_at, a.answers, q.title AS quiz_title, u.full_name, u.email
             FROM user_quiz_attempts a
             JOIN quizzes q ON q.id = a.quiz_id
             JOIN users u ON u.id = a.user_id
             WHERE a.course_id = ? AND a.status = 'pending_review'
             ORDER BY a.completed_at ASC, a.id ASC",
            [$courseId]
        );

        $attempts = [];
        foreach ($rows as $row) {
            $answers = json_decode((string) ($row['answers'] ?? ''), true);
            $answers = is_array($answers) ? $answers : [];
            $questions = Database::all(
                'SELECT id, question_text, question_type, points FROM quiz_questions WHERE quiz_id = ? ORDER BY display_order, id',
                [(int) $row['quiz_id']]
            );
            $detail = [];
            foreach ($questions as $question) {
                $questionId = (int) $question['id'];
                $options = Database::all(
                    'SELECT id, answer_text, is_correct FROM quiz_answers WHERE question_id = ? ORDER BY display_order, id',
                    [$questionId]
                );
                $raw = $answers[$questionId] ?? $answers[(string) $questionId] ?? null;
                $selectedId = is_array($raw) ? (int) ($raw['selected_answer_id'] ?? 0) : (int) $raw;
                $selectedText = null;
                $correctText = null;
                $accepted = [];
                foreach ($options as $option) {
                    if ((int) $option['id'] === $selectedId) {
                        $selectedText = (string) $option['answer_text'];
                    }
                    if ((int) $option['is_correct'] === 1) {
                        $correctText = (string) $option['answer_text'];
                        $accepted[] = (string) $option['answer_text'];
                    }
                }
                $answerText = (string) $question['question_type'] === 'short_answer'
                    ? (is_array($raw) ? trim((string) ($raw['text'] ?? '')) : trim((string) $raw))
                    : $selectedText;

                $detail[] = [
                    'question_id' => $questionId,
                    'question_text' => (string) $question['question_text'],
                    'type' => (string) $question['question_type'],
                    'points' => (int) $question['points'],
                    'answer' => $answerText,
                    'selected_answer' => $selectedText,
                    'correct_answer' => $correctText,
                    'accepted_answers' => $accepted,
                ];
            }

            $attempts[] = [
                'id' => (int) $row['id'],
                'quiz_id' => (int) $row['quiz_id'],
                'quiz_title' => (string) $row['quiz_title'],
                'student_id' => (int) $row['user_id'],
                'student_name' => (string) ($row['full_name'] ?: $row['email']),
                'student_email' => (string) $row['email'],
                'attempt_number' => (int) $row['attempt_number'],
                'score' => (float) $row['score'],
                'max_score' => (float) $row['max_score'],
                'percentage' => (float) $row['percentage'],
                'submitted_at' => $row['completed_at'],
                'questions' => $detail,
            ];
        }

        Response::json(['attempts' => $attempts]);
    }

    /** Manual marking for short-answer questions; recalculates the attempt. */
    public function reviewAttempt(array $params): void
    {
        $admin = Auth::requirePermission('manage_courses');
        $attempt = Database::one(
            'SELECT a.*, q.passing_score, q.course_id AS quiz_course_id, q.chapter_id
             FROM user_quiz_attempts a JOIN quizzes q ON q.id = a.quiz_id WHERE a.id = ? LIMIT 1',
            [(int) $params['id']]
        );
        if (!$attempt) {
            Response::notFound('Quiz attempt not found.');
        }
        $scores = Request::input('scores', []);
        if (!is_array($scores)) {
            Response::error('Question scores are required.', 422);
        }
        $feedback = trim((string) Request::input('feedback', ''));
        $questionFeedback = Request::input('question_feedback', []);
        $questionFeedback = is_array($questionFeedback) ? $questionFeedback : [];

        $questions = Database::all('SELECT id, question_type, points FROM quiz_questions WHERE quiz_id = ? ORDER BY display_order, id', [(int) $attempt['quiz_id']]);
        $answers = json_decode((string) ($attempt['answers'] ?? ''), true);
        $answers = is_array($answers) ? $answers : [];
        $score = 0.0;
        $maxScore = 0;
        $results = [];

        foreach ($questions as $question) {
            $questionId = (int) $question['id'];
            $points = max(1, (int) $question['points']);
            $maxScore += $points;
            $type = (string) $question['question_type'];
            $itemFeedback = isset($questionFeedback[$questionId]) ? trim((string) $questionFeedback[$questionId]) : '';
            if ($type === 'short_answer') {
                $awarded = isset($scores[$questionId]) ? (float) $scores[$questionId] : 0.0;
                $awarded = max(0.0, min((float) $points, $awarded));
                $score += $awarded;
                $results[] = [
                    'question_id' => $questionId,
                    'type' => $type,
                    'text' => $answers[$questionId] ?? ($answers[(string) $questionId] ?? null),
                    'feedback' => $itemFeedback !== '' ? $itemFeedback : null,
                    'awarded' => $awarded,
                    'points' => $points,
                ];
                continue;
            }
            $selected = (int) ($answers[$questionId] ?? $answers[(string) $questionId] ?? 0);
            $correct = (bool) Database::scalar(
                'SELECT id FROM quiz_answers WHERE id = ? AND question_id = ? AND is_correct = 1',
                [$selected, $questionId]
            );
            if ($correct) {
                $score += $points;
            }
            $results[] = [
                'question_id' => $questionId,
                'type' => $type,
                'selected_answer_id' => $selected,
                'feedback' => $itemFeedback !== '' ? $itemFeedback : null,
                'awarded' => $correct ? $points : 0,
                'points' => $points,
            ];
        }

        $percentage = $maxScore > 0 ? round(($score / $maxScore) * 100, 2) : 0.0;
        $passed = $percentage >= (float) $attempt['passing_score'];

        Database::update('user_quiz_attempts', [
            'score' => $score,
            'max_score' => $maxScore,
            'percentage' => $percentage,
            'passed' => $passed ? 1 : 0,
            'status' => 'graded',
            'feedback' => $feedback !== '' ? $feedback : null,
            'answers' => json_encode($results, JSON_UNESCAPED_UNICODE),
            'reviewed_by' => (int) $admin['id'],
            'reviewed_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [(int) $attempt['id']]);

        $courseId = (int) ($attempt['course_id'] ?? $attempt['quiz_course_id'] ?? 0);
        $progress = $courseId > 0
            ? ProgressService::snapshot((int) $attempt['user_id'], $courseId)
            : null;

        $quizTitle = (string) Database::scalar('SELECT title FROM quizzes WHERE id = ?', [(int) $attempt['quiz_id']]);
        Notify::user(
            (int) $attempt['user_id'],
            'Assessment reviewed',
            'Your attempt for "' . $quizTitle . '" was reviewed: ' . round($percentage) . '% · ' . ($passed ? 'passed' : 'not passed') . '.',
            'assessment',
            $courseId > 0 ? '/learn/' . $courseId : null,
            (int) $attempt['quiz_id'],
            'quiz'
        );
        if ($courseId > 0) {
            Notify::courseStaff(
                $courseId,
                'Assessment marked',
                'An attempt for "' . $quizTitle . '" was marked (' . round($percentage) . '%).',
                'assessment',
                (int) $admin['id']
            );
        }

        Response::json([
            'attempt_id' => (int) $attempt['id'],
            'score' => $score,
            'max_score' => $maxScore,
            'percentage' => $percentage,
            'passed' => $passed,
            'progress' => $progress,
        ]);
    }

    /** @return list<array<string,mixed>> */
    private function enrolledStudents(int $courseId): array
    {
        return Database::all(
            'SELECT e.id AS enrollment_id, e.user_id, e.status, e.access_granted, e.enrollment_date,
                    e.completion_date, e.last_accessed, e.last_activity_at, u.full_name, u.email
             FROM enrollments e JOIN users u ON u.id = e.user_id
             WHERE e.course_id = ? ORDER BY u.full_name ASC, u.email ASC',
            [$courseId]
        );
    }

    private function atRisk(array $snapshot, array $row): bool
    {
        if ($snapshot['percentage'] >= 100 || $snapshot['status'] === 'completed') {
            return false;
        }
        $last = $row['last_activity_at'] ?? $row['last_accessed'] ?? $row['enrollment_date'] ?? null;
        if ($last === null) {
            return true;
        }
        $timestamp = strtotime((string) $last);
        return $timestamp !== false && $timestamp < strtotime('-14 days');
    }

    private function requireCourse(int $courseId): void
    {
        if (!Database::scalar('SELECT id FROM courses WHERE id = ?', [$courseId])) {
            Response::notFound('Course not found.');
        }
    }
}
