<?php
require_once '../../includes/session.php';
apiRequireRole(['admin']);
require_once '../../config/database.php';

header('Content-Type: application/json');

$conn = (new Database())->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

// GET ?lesson_id= — quizzes with nested questions + answers (incl. correctness, builder use)
if ($method === 'GET') {
    $lesson_id = (int)($_GET['lesson_id'] ?? 0);
    if (!$lesson_id) { http_response_code(400); echo json_encode(['error' => 'lesson_id required']); exit; }

    $stmt = $conn->prepare("SELECT id, lesson_id, title, description, max_attempts, time_limit, passing_score, is_active
                            FROM quizzes WHERE lesson_id = ? ORDER BY id");
    $stmt->execute([$lesson_id]);
    $quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($quizzes) {
        $qIds = array_column($quizzes, 'id');
        $in   = implode(',', array_fill(0, count($qIds), '?'));

        $qStmt = $conn->prepare("SELECT id, quiz_id, question_text, question_type, points, display_order
                                 FROM quiz_questions WHERE quiz_id IN ($in) ORDER BY display_order, id");
        $qStmt->execute($qIds);
        $questions = $qStmt->fetchAll(PDO::FETCH_ASSOC);

        $aStmt = $conn->prepare("SELECT qa.id, qa.question_id, qa.answer_text, qa.is_correct, qa.display_order
                                 FROM quiz_answers qa
                                 JOIN quiz_questions qq ON qq.id = qa.question_id
                                 WHERE qq.quiz_id IN ($in) ORDER BY qa.display_order, qa.id");
        $aStmt->execute($qIds);
        $answers = $aStmt->fetchAll(PDO::FETCH_ASSOC);

        $byQuestion = [];
        foreach ($answers as $a) { $byQuestion[$a['question_id']][] = $a; }
        foreach ($questions as &$q) { $q['answers'] = $byQuestion[$q['id']] ?? []; }
        unset($q);

        $byQuiz = [];
        foreach ($questions as $q) { $byQuiz[$q['quiz_id']][] = $q; }
        foreach ($quizzes as &$z) {
            $z['id'] = (int)$z['id'];
            $z['is_active'] = (int)$z['is_active'];
            $z['questions'] = $byQuiz[$z['id']] ?? [];
        }
        unset($z);
    }

    echo json_encode(['quizzes' => $quizzes ?: []]);
    exit;
}

if ($method !== 'POST') { http_response_code(405); echo json_encode(['error' => 'Method not allowed']); exit; }

$d      = json_decode(file_get_contents('php://input'), true);
$action = $d['action'] ?? '';

try {
    // save_quiz — create or update quiz settings
    if ($action === 'save_quiz') {
        $lesson_id = (int)($d['lesson_id'] ?? 0);
        $title     = trim($d['title'] ?? '');
        if (!$lesson_id || !$title) { http_response_code(400); echo json_encode(['error' => 'lesson_id and title required']); exit; }

        $params = [
            $title,
            trim($d['description'] ?? '') ?: null,
            max(1, (int)($d['max_attempts'] ?? 1)),
            max(0, (int)($d['time_limit'] ?? 0)),
            min(100, max(1, (int)($d['passing_score'] ?? 70))),
            !empty($d['is_active']) ? 1 : 0,
        ];

        if (!empty($d['id'])) {
            $conn->prepare("UPDATE quizzes SET title=?, description=?, max_attempts=?, time_limit=?, passing_score=?, is_active=? WHERE id=?")
                 ->execute([...$params, (int)$d['id']]);
            echo json_encode(['ok' => true, 'id' => (int)$d['id']]);
        } else {
            $conn->prepare("INSERT INTO quizzes (lesson_id, title, description, max_attempts, time_limit, passing_score, is_active)
                            VALUES (?,?,?,?,?,?,?)")
                 ->execute([...$params, $lesson_id]);
            echo json_encode(['ok' => true, 'id' => (int)$conn->lastInsertId()]);
        }
        exit;
    }

    // save_questions — replace the question set of a quiz atomically
    if ($action === 'save_questions') {
        $quiz_id   = (int)($d['quiz_id'] ?? 0);
        $questions = $d['questions'] ?? [];
        if (!$quiz_id) { http_response_code(400); echo json_encode(['error' => 'quiz_id required']); exit; }

        $exists = $conn->prepare("SELECT id FROM quizzes WHERE id = ?");
        $exists->execute([$quiz_id]);
        if (!$exists->fetch()) { http_response_code(404); echo json_encode(['error' => 'Quiz not found']); exit; }

        $conn->beginTransaction();

        $oldQ = $conn->prepare("SELECT id FROM quiz_questions WHERE quiz_id = ?");
        $oldQ->execute([$quiz_id]);
        $oldIds = array_column($oldQ->fetchAll(PDO::FETCH_ASSOC), 'id');
        if ($oldIds) {
            $in = implode(',', array_fill(0, count($oldIds), '?'));
            $conn->prepare("DELETE FROM quiz_answers WHERE question_id IN ($in)")->execute($oldIds);
        }
        $conn->prepare("DELETE FROM quiz_questions WHERE quiz_id = ?")->execute([$quiz_id]);

        $insQ = $conn->prepare("INSERT INTO quiz_questions (quiz_id, question_text, question_type, points, display_order)
                                VALUES (?,?,?,?,?)");
        $insA = $conn->prepare("INSERT INTO quiz_answers (question_id, answer_text, is_correct, display_order)
                                VALUES (?,?,?,?)");

        $order = 0;
        foreach ($questions as $q) {
            $text = trim($q['question_text'] ?? '');
            $ans  = $q['answers'] ?? [];
            if ($text === '' || count($ans) < 2) {
                $conn->rollBack();
                http_response_code(400);
                echo json_encode(['error' => 'Each question needs text and at least two answers']); exit;
            }
            if (!in_array(true, array_map(fn($a) => !empty($a['is_correct']), $ans), true)) {
                $conn->rollBack();
                http_response_code(400);
                echo json_encode(['error' => 'Each question needs one correct answer']); exit;
            }

            $insQ->execute([$quiz_id, $text, in_array($q['question_type'] ?? '', ['multiple_choice','true_false','short_answer'], true) ? $q['question_type'] : 'multiple_choice', max(1, (int)($q['points'] ?? 1)), $order]);
            $qid = (int)$conn->lastInsertId();

            $aOrder = 0;
            foreach ($ans as $a) {
                $aText = trim($a['answer_text'] ?? '');
                if ($aText === '') continue;
                $insA->execute([$qid, $aText, !empty($a['is_correct']) ? 1 : 0, $aOrder++]);
            }
            $order++;
        }

        $conn->commit();
        echo json_encode(['ok' => true, 'count' => count($questions)]);
        exit;
    }

    // delete_quiz
    if ($action === 'delete_quiz') {
        $quiz_id = (int)($d['id'] ?? 0);
        if (!$quiz_id) { http_response_code(400); echo json_encode(['error' => 'id required']); exit; }

        $conn->beginTransaction();
        $oldQ = $conn->prepare("SELECT id FROM quiz_questions WHERE quiz_id = ?");
        $oldQ->execute([$quiz_id]);
        $oldIds = array_column($oldQ->fetchAll(PDO::FETCH_ASSOC), 'id');
        if ($oldIds) {
            $in = implode(',', array_fill(0, count($oldIds), '?'));
            $conn->prepare("DELETE FROM quiz_answers WHERE question_id IN ($in)")->execute($oldIds);
        }
        $conn->prepare("DELETE FROM quiz_questions WHERE quiz_id = ?")->execute([$quiz_id]);
        $conn->prepare("DELETE FROM quizzes WHERE id = ?")->execute([$quiz_id]);
        $conn->commit();
        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(400); echo json_encode(['error' => 'Unknown action']);
} catch (PDOException $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    error_log('Quiz API error: ' . $e->getMessage());
    http_response_code(500); echo json_encode(['error' => 'Database error']);
}
