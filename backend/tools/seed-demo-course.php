<?php
/**
 * Seed a realistic curriculum onto a course so the learning flow can be walked
 * end to end — admin builder, student player, lesson completion, quiz.
 *
 *   php backend/tools/seed-demo-course.php --course=2
 *   php backend/tools/seed-demo-course.php --course=2 --force   # re-seed
 *   php backend/tools/seed-demo-course.php --course=2 --clean   # remove
 *
 * Three chapters, nine lessons and one three-question quiz. The tool is
 * idempotent: it refuses to touch a course that already has chapters unless
 * --force is passed, so it cannot quietly duplicate content.
 *
 * Lesson bodies are plain text: the player renders `content` with
 * whitespace-pre-wrap, so blank lines separate paragraphs.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/../../config/database.php';

$options  = getopt('', ['course::', 'force', 'clean']);
$courseId = (int)($options['course'] ?? 0);

if ($courseId <= 0) {
    fwrite(STDERR, "Usage: php backend/tools/seed-demo-course.php --course=<id> [--force|--clean]\n");
    exit(2);
}

$db = (new Database())->getConnection();
if (!$db) {
    fwrite(STDERR, "Cannot connect to the database.\n");
    exit(1);
}

$course = $db->prepare('SELECT id, title FROM courses WHERE id = ?');
$course->execute([$courseId]);
$courseRow = $course->fetch(PDO::FETCH_ASSOC);

if (!$courseRow) {
    fwrite(STDERR, "No course with id {$courseId}.\n");
    exit(1);
}

/* ------------------------------------------------------------------- clean */

function remove_curriculum(PDO $db, int $courseId): int
{
    $chapterIds = $db->prepare('SELECT id FROM course_chapters WHERE course_id = ?');
    $chapterIds->execute([$courseId]);
    $ids = $chapterIds->fetchAll(PDO::FETCH_COLUMN);

    if (!$ids) {
        return 0;
    }

    $in = implode(',', array_fill(0, count($ids), '?'));

    $lessonIds = $db->prepare("SELECT id FROM course_lessons WHERE chapter_id IN ($in)");
    $lessonIds->execute($ids);
    $lessons = $lessonIds->fetchAll(PDO::FETCH_COLUMN);

    if ($lessons) {
        $lin = implode(',', array_fill(0, count($lessons), '?'));

        $quizIds = $db->prepare("SELECT id FROM quizzes WHERE lesson_id IN ($lin)");
        $quizIds->execute($lessons);
        $quizzes = $quizIds->fetchAll(PDO::FETCH_COLUMN);

        if ($quizzes) {
            $qin = implode(',', array_fill(0, count($quizzes), '?'));
            $questionIds = $db->prepare("SELECT id FROM quiz_questions WHERE quiz_id IN ($qin)");
            $questionIds->execute($quizzes);
            $questions = $questionIds->fetchAll(PDO::FETCH_COLUMN);

            if ($questions) {
                $qstIn = implode(',', array_fill(0, count($questions), '?'));
                $db->prepare("DELETE FROM quiz_answers WHERE question_id IN ($qstIn)")->execute($questions);
            }
            $db->prepare("DELETE FROM quiz_questions WHERE quiz_id IN ($qin)")->execute($quizzes);
            $db->prepare("DELETE FROM quizzes WHERE id IN ($qin)")->execute($quizzes);
        }

        $db->prepare("DELETE FROM course_lessons WHERE id IN ($lin)")->execute($lessons);
    }

    $db->prepare("DELETE FROM course_chapters WHERE id IN ($in)")->execute($ids);

    return count($ids);
}

if (isset($options['clean'])) {
    $removed = remove_curriculum($db, $courseId);
    echo "clean: removed {$removed} chapter(s) from course {$courseId}\n";
    exit(0);
}

$existing = $db->prepare('SELECT COUNT(*) FROM course_chapters WHERE course_id = ?');
$existing->execute([$courseId]);

if ((int)$existing->fetchColumn() > 0 && !isset($options['force'])) {
    echo "Course {$courseId} already has chapters. Re-run with --force to replace them.\n";
    exit(0);
}

if (isset($options['force'])) {
    remove_curriculum($db, $courseId);
    echo "force: cleared the existing curriculum\n";
}

/* --------------------------------------------------------------- curriculum */

$curriculum = [
    [
        'title'       => 'Foundations of Monitoring & Evaluation',
        'description' => 'What M&E is for, how the cycle runs, and the results chain every framework is built on.',
        'lessons'     => [
            [
                'title'    => 'What monitoring and evaluation actually mean',
                'duration' => 35,
                'content'  => "Monitoring is the routine collection of information to track whether a project is doing what it said it would: activities delivered, outputs produced, money spent. It is continuous, internal and owned by the implementing team.\n\nEvaluation is periodic and judgemental. It steps back to ask whether the results were worth the investment, whether the theory behind the project held, and what should change next time. A donor usually wants both, and they answer different questions.\n\nThe practical difference matters. A monitoring finding arrives in time to adjust delivery. An evaluation finding usually arrives in time to inform the next design. Confusing the two is the most common cause of M&E systems that produce reports nobody reads.",
            ],
            [
                'title'    => 'The M&E cycle from design to use',
                'duration' => 30,
                'content'  => "The cycle has five steps: define results, choose indicators, collect data, analyse and interpret, then use the findings.\n\nTwo of those steps are routinely skipped. Design — agreeing what change looks like before the budget is fixed — gets compressed into a workshop. Use — putting the finding in front of someone with the authority to act on it — is usually nobody's job.\n\nA workable rhythm: an inception workshop to agree results and indicators, monthly monitoring reviews by the delivery team, quarterly reflections with stakeholders, and one evaluation point, normally mid-term or end-line.",
            ],
            [
                'title'    => 'Results-based management and the results chain',
                'duration' => 40,
                'content'  => "Results-based management starts from the change and works backwards. The results chain connects inputs to activities, activities to outputs, outputs to outcomes, and outcomes to impact.\n\nInputs are the resources you control. Activities are what you do with them. Outputs are what you deliver. Outcomes are the change in behaviour, practice or capacity that follows. Impact is the broader change in people's lives.\n\nThe discipline is in the middle: outputs are countable and largely within your control, while outcomes depend on other actors. A logframe that claims an outcome your project cannot influence will be an outcome you cannot report honestly.",
            ],
        ],
    ],
    [
        'title'       => 'Designing an M&E Framework',
        'description' => 'Theory of change, logframes, and the indicators that hold up under scrutiny.',
        'lessons'     => [
            [
                'title'    => 'Building a theory of change',
                'duration' => 45,
                'content'  => "A theory of change states the causal argument: if we deliver these outputs, and these assumptions hold, then this outcome follows. It is written as narrative first and diagrammed second, because a diagram will hide every ambiguity that a sentence forces you to resolve.\n\nWrite each link as an if-then statement, then attach the evidence you have for it and the assumption you are relying on. The assumptions are the useful part: they tell you what to monitor most closely, and where a project is most likely to fail.\n\nTest it with someone outside the design team. If they cannot repeat the argument back, it is not yet a theory — it is a list of activities.",
            ],
            [
                'title'    => 'Logframes and results frameworks',
                'duration' => 40,
                'content'  => "A logframe is a four-by-four matrix: results in one direction, indicators, means of verification and assumptions in the other.\n\nIt is a summary, not an analysis. The value is that it forces the indicator and the data source to sit next to the result they belong to, in public, where a reader can spot the mismatch between what is claimed and what will be measured.\n\nA results framework is the lighter version used in many donor formats: results and indicators, with the causal logic held in the narrative rather than the matrix. Choose based on what the donor requires, but keep one version that the delivery team actually uses.",
            ],
            [
                'title'    => 'Choosing indicators that hold up',
                'duration' => 35,
                'content'  => "A good indicator is precise about who, what, how much and by when. \"Improved livelihoods\" is an aspiration. \"Share of participating households reporting at least one new income source at end-line\" is an indicator.\n\nCheck each one against six questions: is it relevant to the result, measurable with affordable means, sensitive enough to detect change, specific about population and time, owned by someone, and non-directional enough that it cannot only move one way.\n\nPrefer a small number of indicators you will collect well over a large number you will collect badly. Ten indicators with complete, verified data beat forty with gaps.",
            ],
        ],
    ],
    [
        'title'       => 'Data, Analysis and Use',
        'description' => 'Collecting credible data, checking its quality, and turning findings into decisions.',
        'lessons'     => [
            [
                'title'    => 'Data collection methods and their trade-offs',
                'duration' => 40,
                'content'  => "Every method trades breadth against depth, and cost against rigour. A household survey gives coverage and comparability but shallow explanation. Focus groups explain why a number moved but cannot be generalised. Administrative records are cheap and continuous but measure what the system records, not what you want to know.\n\nChoose the method from the question. If the question is \"how many\", use a survey or records. If it is \"why\", use qualitative work. If it is \"did it change\", you need a comparison — before and after, with and without, or against a target.\n\nPilot the instrument. Almost every survey that fails in the field failed in the pilot and nobody changed the wording.",
            ],
            [
                'title'    => 'Data quality assurance',
                'duration' => 30,
                'content'  => "Quality rests on five checks: completeness, accuracy, consistency, timeliness and validity. Build each one into the process rather than auditing afterwards.\n\nCompleteness: count expected submissions against received ones. Accuracy: spot-check a sample of records against the source. Consistency: compare the same figure from two sources and explain the difference. Timeliness: track the lag between collection and entry. Validity: confirm the instrument measures the indicator you named.\n\nKeep a short data quality log. When a figure is challenged — and one will be — the log is what lets you defend it or correct it honestly.",
            ],
            [
                'title'    => 'From findings to decisions',
                'duration' => 35,
                'content'  => "A finding becomes useful when it is attached to a decision someone is about to make. Write the recommendation in the form: what to change, who decides, by when.\n\nPresent one page first: the question, the finding, the implication, the recommendation. Keep the detail in an annex for the readers who want it.\n\nClose the loop. Record what was decided and what happened next, and revisit it at the following review. An M&E system that never shows a decision changing is a reporting obligation, not a management tool.",
            ],
        ],
    ],
];

$quiz = [
    'title'          => 'Check your understanding',
    'description'    => 'Three questions on the foundations of M&E.',
    'passing_score'  => 70,
    'max_attempts'   => 3,
    'questions'      => [
        [
            'text'    => 'Which statement best distinguishes monitoring from evaluation?',
            'answers' => [
                ['Monitoring is continuous and internal; evaluation is periodic and judges worth.', true],
                ['Monitoring is done by donors; evaluation is done by the project team.', false],
                ['Monitoring measures impact; evaluation measures outputs.', false],
            ],
        ],
        [
            'text'    => 'In a results chain, what sits immediately after outputs?',
            'answers' => [
                ['Activities', false],
                ['Outcomes', true],
                ['Inputs', false],
            ],
        ],
        [
            'text'    => 'Why are the assumptions in a theory of change useful?',
            'answers' => [
                ['They replace the need for indicators.', false],
                ['They identify what to monitor closely and where the project is most likely to fail.', true],
                ['They are required by donors but have no analytical role.', false],
            ],
        ],
    ],
];

/* ------------------------------------------------------------------- insert */

$db->beginTransaction();

try {
    $chapterStmt = $db->prepare(
        'INSERT INTO course_chapters (course_id, chapter_number, title, description, display_order, is_active, lesson_count)
         VALUES (?, ?, ?, ?, ?, 1, ?)'
    );
    $lessonStmt = $db->prepare(
        'INSERT INTO course_lessons (chapter_id, title, content, duration) VALUES (?, ?, ?, ?)'
    );
    $quizStmt = $db->prepare(
        'INSERT INTO quizzes (lesson_id, title, description, max_attempts, time_limit, passing_score, is_active)
         VALUES (?, ?, ?, ?, 0, ?, 1)'
    );
    $questionStmt = $db->prepare(
        'INSERT INTO quiz_questions (quiz_id, question_text, question_type, display_order, points)
         VALUES (?, ?, ?, ?, 1)'
    );
    $answerStmt = $db->prepare(
        'INSERT INTO quiz_answers (question_id, answer_text, is_correct, display_order) VALUES (?, ?, ?, ?)'
    );

    $lessonTotal = 0;
    $firstLessonId = null;

    foreach ($curriculum as $index => $chapter) {
        $number = $index + 1;
        $chapterStmt->execute([
            $courseId,
            $number,
            $chapter['title'],
            $chapter['description'],
            $number,
            count($chapter['lessons']),
        ]);
        $chapterId = (int)$db->lastInsertId();

        foreach ($chapter['lessons'] as $lesson) {
            $lessonStmt->execute([$chapterId, $lesson['title'], $lesson['content'], $lesson['duration']]);
            $lessonId = (int)$db->lastInsertId();
            $lessonTotal++;
            $firstLessonId ??= $lessonId;
        }
    }

    $quizStmt->execute([
        $firstLessonId,
        $quiz['title'],
        $quiz['description'],
        $quiz['max_attempts'],
        $quiz['passing_score'],
    ]);
    $quizId = (int)$db->lastInsertId();

    foreach ($quiz['questions'] as $qIndex => $question) {
        $questionStmt->execute([$quizId, $question['text'], 'multiple_choice', $qIndex + 1]);
        $questionId = (int)$db->lastInsertId();

        foreach ($question['answers'] as $aIndex => $answer) {
            $answerStmt->execute([$questionId, $answer[0], $answer[1] ? 1 : 0, $aIndex + 1]);
        }
    }

    $db->commit();
} catch (Throwable $e) {
    $db->rollBack();
    fwrite(STDERR, 'Seed failed: ' . $e->getMessage() . "\n");
    exit(1);
}

printf(
    "Seeded %d chapters, %d lessons and a %d-question quiz onto course %d (%s).\n",
    count($curriculum),
    $lessonTotal,
    count($quiz['questions']),
    $courseId,
    $courseRow['title']
);
