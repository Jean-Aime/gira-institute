<?php
require_once '../../includes/session.php';
require_once '../../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5177');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit; }

$db   = new Database();
$conn = $db->getConnection();
$uid  = getUserId();

// Enrollment check: quiz → lesson → chapter → course → enrollments
function enrollmentForQuiz(PDO $conn, int $quiz_id, int $uid) {
    $stmt = $conn->prepare(
        "SELECT e.id, e.status FROM quizzes q
         JOIN course_lessons cl ON q.lesson_id = cl.id
         JOIN course_chapters cc ON cl.chapter_id = cc.id
         JOIN enrollments e ON e.course_id = cc.course_id AND e.user_id = ?
         WHERE q.id = ? AND e.status IN ('active','completed') LIMIT 1"
    );
    $stmt->execute([$uid, $quiz_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// GET ?quiz_id= — attempt history / best score for this user
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $quiz_id = (int)($_GET['quiz_id'] ?? 0);
    if (!$quiz_id) { http_response_code(400); echo json_encode(['error' => 'quiz_id required']); exit; }

    if (!enrollmentForQuiz($conn, $quiz_id, $uid)) {
        http_response_code(403); echo json_encode(['error' => 'Not enrolled']); exit;
    }

    $stmt = $conn->prepare("SELECT max_attempts, passing_score FROM quizzes WHERE id = ? AND is_active = 1");
    $stmt->execute([$quiz_id]);
    $quiz = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$quiz) { http_response_code(404); echo json_encode(['error' => 'Quiz not found']); exit; }

    $aStmt = $conn->prepare("SELECT score, max_score, passed, attempt_number, completed_at
                             FROM user_quiz_attempts WHERE user_id = ? AND quiz_id = ?
                             ORDER BY attempt_number DESC");
    $aStmt->execute([$uid, $quiz_id]);
    $attempts = $aStmt->fetchAll(PDO::FETCH_ASSOC);

    $max_attempts = (int)$quiz['max_attempts'];
    echo json_encode([
        'attempts'      => $attempts,
        'attempt_count' => count($attempts),
        'max_attempts'  => $max_attempts,
        'attempts_left' => $max_attempts > 0 ? max(0, $max_attempts - count($attempts)) : -1,
        'passing_score' => (int)$quiz['passing_score'],
        'passed'        => count($attempts) > 0 && (int)end($attempts)['passed'] === 1,
    ]);
    exit;
}

// POST — submit answers; scoring is entirely server-side
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body    = json_decode(file_get_contents('php://input'), true);
    $quiz_id = (int)($body['quiz_id'] ?? 0);
    $answers = $body['answers'] ?? [];        // { question_id: answer_id }
    $time_taken = max(0, (int)($body['time_taken'] ?? 0));

    if (!$quiz_id || !is_array($answers)) { http_response_code(400); echo json_encode(['error' => 'quiz_id and answers required']); exit; }

    if (!enrollmentForQuiz($conn, $quiz_id, $uid)) {
        http_response_code(403); echo json_encode(['error' => 'Not enrolled']); exit;
    }

    $qStmt = $conn->prepare("SELECT max_attempts, passing_score FROM quizzes WHERE id = ? AND is_active = 1");
    $qStmt->execute([$quiz_id]);
    $quiz = $qStmt->fetch(PDO::FETCH_ASSOC);
    if (!$quiz) { http_response_code(404); echo json_encode(['error' => 'Quiz not found']); exit; }

    $cStmt = $conn->prepare("SELECT COUNT(*) FROM user_quiz_attempts WHERE user_id = ? AND quiz_id = ?");
    $cStmt->execute([$uid, $quiz_id]);
    $attempt_count = (int)$cStmt->fetchColumn();

    $max_attempts = (int)$quiz['max_attempts'];
    if ($max_attempts > 0 && $attempt_count >= $max_attempts) {
        http_response_code(403); echo json_encode(['error' => 'No attempts remaining']); exit;
    }

    // Correct-answer map
    $corrStmt = $conn->prepare(
        "SELECT qq.id AS question_id, qa.id AS correct_answer_id
         FROM quiz_questions qq
         LEFT JOIN quiz_answers qa ON qa.question_id = qq.id AND qa.is_correct = 1
         WHERE qq.quiz_id = ?"
    );
    $corrStmt->execute([$quiz_id]);
    $correctMap = [];
    $total = 0;
    foreach ($corrStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $correctMap[(int)$row['question_id']] = (int)$row['correct_answer_id'];
        $total++;
    }
    if ($total === 0) { http_response_code(400); echo json_encode(['error' => 'This quiz has no questions']); exit; }

    $score   = 0;
    $results = [];
    foreach ($correctMap as $qid => $correct_id) {
        $given = (int)($answers[(string)$qid] ?? $answers[$qid] ?? 0);
        $ok    = $correct_id > 0 && $given === $correct_id;
        if ($ok) $score++;
        $results[$qid] = $ok;
    }

    $percentage = round(($score / $total) * 100);
    $passed     = $percentage >= (int)$quiz['passing_score'] ? 1 : 0;

    $conn->prepare(
        "INSERT INTO user_quiz_attempts (user_id, quiz_id, score, max_score, time_taken, attempt_number, passed, completed_at)
         VALUES (?,?,?,?,?,?,?,NOW())"
    )->execute([$uid, $quiz_id, $percentage, $total, $time_taken, $attempt_count + 1, $passed]);

    echo json_encode([
        'score'         => $score,
        'total'         => $total,
        'percentage'    => $percentage,
        'passed'        => (bool)$passed,
        'passing_score' => (int)$quiz['passing_score'],
        'attempt'       => $attempt_count + 1,
        'attempts_left' => $max_attempts > 0 ? max(0, $max_attempts - ($attempt_count + 1)) : -1,
        'correct'         => $results,
        'correct_answers' => $correctMap,   // question_id => correct answer id (for review)
    ]);
    exit;
}

http_response_code(405); echo json_encode(['error' => 'Method not allowed']);
