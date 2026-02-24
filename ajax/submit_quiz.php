<?php
require_once '../config/database.php';
require_once '../includes/session.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit();
}

$database = new Database();
$db = $database->getConnection();

$quiz_id = $_POST['quiz_id'] ?? 0;

if (!$quiz_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid quiz ID']);
    exit();
}

// Get quiz questions and correct answers
$questions_query = "SELECT id, correct_answer FROM quiz_questions WHERE quiz_id = ?";
$questions_stmt = $db->prepare($questions_query);
$questions_stmt->execute([$quiz_id]);
$questions = $questions_stmt->fetchAll(PDO::FETCH_ASSOC);

$score = 0;
$total_questions = count($questions);

// Calculate score
foreach ($questions as $question) {
    $user_answer = $_POST['question_' . $question['id']] ?? '';
    if ($user_answer === $question['correct_answer']) {
        $score++;
    }
}

// Save result
$save_query = "INSERT INTO quiz_results (user_id, quiz_id, score, total_questions) VALUES (?, ?, ?, ?)";
$save_stmt = $db->prepare($save_query);

if ($save_stmt->execute([getUserId(), $quiz_id, $score, $total_questions])) {
    echo json_encode([
        'success' => true,
        'score' => $score,
        'total' => $total_questions,
        'percentage' => round(($score / $total_questions) * 100)
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save quiz result']);
}
?>