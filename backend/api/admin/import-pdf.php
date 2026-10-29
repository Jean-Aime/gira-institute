<?php
/**
 * Import a PDF's structure into a course.
 *
 * Two calls, both POST JSON from the course builder:
 *
 *   {mode: "preview", course_id, pages: [{lines: [{text, gap}]}], split_long?}
 *       → detected chapters/lessons, for the admin to review and edit.
 *
 *   {mode: "commit", course_id, replace, chapters: [{title, description, lessons}]}
 *       → writes course_chapters + course_lessons in one transaction.
 *
 * The PDF itself is read in the browser (PDF.js); this endpoint only ever sees
 * the text lines, which keeps the server free of a PDF engine and its
 * dependencies. Detection lives in includes/pdf-chapters.php.
 */

require_once '../../includes/session.php';
require_once '../../config/database.php';
require_once '../../includes/pdf-chapters.php';

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/cors.php';
cors('POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if (!in_array($_SESSION['role'] ?? '', ['admin', 'manager'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Only an administrator can import course content.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
if (!is_string($raw) || $raw === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Empty request body']);
    exit;
}
if (strlen($raw) > 8_000_000) {
    http_response_code(413);
    echo json_encode(['success' => false, 'error' => 'This PDF is too large to import in one go. Split it and import each part.']);
    exit;
}

$body = json_decode($raw, true);
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON']);
    exit;
}

$courseId = (int)($body['course_id'] ?? 0);
if ($courseId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'course_id is required']);
    exit;
}

$db   = new Database();
$conn = $db->getConnection();

$courseStmt = $conn->prepare('SELECT id, title FROM courses WHERE id = ?');
$courseStmt->execute([$courseId]);
$course = $courseStmt->fetch(PDO::FETCH_ASSOC);
if (!$course) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Course not found']);
    exit;
}

$mode = ($body['mode'] ?? 'preview') === 'commit' ? 'commit' : 'preview';

/* ── Preview: detect the structure ──────────────────────────────────────── */

if ($mode === 'preview') {
    $pages = $body['pages'] ?? [];
    if (!is_array($pages) || !$pages) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'No pages were sent. Choose a PDF and extract it again.']);
        exit;
    }
    if (count($pages) > 2000) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'That PDF has more than 2 000 pages. Import it in parts.']);
        exit;
    }

    $cleanPages = [];
    foreach ($pages as $page) {
        $lines = is_array($page) ? ($page['lines'] ?? []) : [];
        if (!is_array($lines)) {
            continue;
        }
        $cleanLines = [];
        foreach (array_slice($lines, 0, 5000) as $line) {
            $text = is_string($line) ? $line : (string)($line['text'] ?? '');
            if (trim($text) === '') {
                continue;
            }
            $cleanLines[] = [
                'text'  => mb_substr($text, 0, 2000),
                'gap'   => (bool)($line['gap'] ?? false),
                'level' => isset($line['level']) ? max(0, min(6, (int)$line['level'])) : 0,
            ];
        }
        if ($cleanLines) {
            $cleanPages[] = ['lines' => $cleanLines];
        }
    }

    $result = gira_pdf_build_import($cleanPages, [
        'split_long' => !array_key_exists('split_long', $body) || (bool)$body['split_long'],
        'max_words'  => (int)($body['max_words'] ?? 900),
    ]);

    if (!$result['chapters']) {
        echo json_encode([
            'success'  => false,
            'error'    => $result['warnings'][0] ?? 'No readable text was found in this PDF.',
            'warnings' => $result['warnings'],
            'stats'    => $result['stats'],
        ]);
        exit;
    }

    echo json_encode([
        'success'  => true,
        'course'   => ['id' => (int)$course['id'], 'title' => $course['title']],
        'chapters' => $result['chapters'],
        'warnings' => $result['warnings'],
        'stats'    => $result['stats'],
    ]);
    exit;
}

/* ── Commit: write what the admin approved ──────────────────────────────── */

$chapters = $body['chapters'] ?? null;
if (!is_array($chapters) || !$chapters) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'There is nothing to import.']);
    exit;
}
if (count($chapters) > 100) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'More than 100 chapters were selected. Import fewer at a time.']);
    exit;
}

/**
 * Normalise one incoming title/snippet. The importer only ever stores plain
 * text, so the player can render it without an HTML sanitiser.
 */
$cleanText = static function ($value, int $limit): string {
    $value = is_string($value) ? $value : '';
    if (!mb_check_encoding($value, 'UTF-8')) {
        $value = mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
    }
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? $value;
    $value = preg_replace('/[ \t]+/u', ' ', $value) ?? $value;
    $value = preg_replace("/\n{3,}/", "\n\n", $value) ?? $value;

    return trim(mb_substr($value, 0, $limit));
};

$prepared = [];
$totalLessons = 0;
foreach ($chapters as $chapter) {
    if (!is_array($chapter)) {
        continue;
    }
    $title = $cleanText($chapter['title'] ?? '', 240);
    if ($title === '') {
        continue;
    }

    $lessons = [];
    foreach ((array)($chapter['lessons'] ?? []) as $lesson) {
        if (!is_array($lesson)) {
            continue;
        }
        $lessonTitle = $cleanText($lesson['title'] ?? '', 240);
        $content     = $cleanText($lesson['content'] ?? '', 60000);
        if ($lessonTitle === '' || $content === '') {
            continue;
        }
        $lessons[] = ['title' => $lessonTitle, 'content' => $content];
    }

    if (!$lessons) {
        continue;
    }
    $totalLessons += count($lessons);
    if ($totalLessons > 1000) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'More than 1 000 lessons were selected. Import fewer at a time.']);
        exit;
    }

    $prepared[] = [
        'title'       => $title,
        'description' => $cleanText($chapter['description'] ?? '', 500),
        'lessons'     => $lessons,
    ];
}

if (!$prepared) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'None of the selected chapters had any content.']);
    exit;
}

$replace = !empty($body['replace']);

try {
    $conn->beginTransaction();

    if ($replace) {
        // Drop the student's completion marks for this course first: they point
        // at lesson ids that are about to disappear, and progress is derived
        // from the current curriculum anyway.
        $conn->prepare('DELETE FROM user_section_progress WHERE course_id = ?')->execute([$courseId]);

        $ids = $conn->prepare('SELECT id FROM course_chapters WHERE course_id = ?');
        $ids->execute([$courseId]);
        $chapterIds = array_map('intval', $ids->fetchAll(PDO::FETCH_COLUMN));

        if ($chapterIds) {
            // course_lessons → quizzes → questions/answers cascade from here.
            $in = implode(',', array_fill(0, count($chapterIds), '?'));
            $conn->prepare("DELETE FROM course_lessons WHERE chapter_id IN ($in)")->execute($chapterIds);
            $conn->prepare("DELETE FROM course_chapters WHERE course_id = ?")->execute([$courseId]);
        }

        $conn->prepare('UPDATE enrollments SET progress_percentage = 0, current_lesson_id = NULL WHERE course_id = ?')
             ->execute([$courseId]);
    }

    $numStmt = $conn->prepare('SELECT COALESCE(MAX(chapter_number), 0) + 1 FROM course_chapters WHERE course_id = ?');
    $numStmt->execute([$courseId]);
    $nextNumber = (int)$numStmt->fetchColumn();

    $orderStmt = $conn->prepare('SELECT COALESCE(MAX(display_order), 0) + 1 FROM course_chapters WHERE course_id = ?');
    $orderStmt->execute([$courseId]);
    $nextOrder = (int)$orderStmt->fetchColumn();

    $insertChapter = $conn->prepare(
        'INSERT INTO course_chapters
            (course_id, chapter_number, title, description, content, lesson_count, is_active, display_order)
         VALUES (?, ?, ?, ?, ?, ?, 1, ?)'
    );
    $insertLesson = $conn->prepare(
        'INSERT INTO course_lessons (chapter_id, title, content) VALUES (?, ?, ?)'
    );
    $updateCount = $conn->prepare('UPDATE course_chapters SET lesson_count = ? WHERE id = ?');

    $createdChapters = 0;
    $createdLessons  = 0;
    $chapterIds      = [];

    foreach ($prepared as $chapter) {
        $insertChapter->execute([
            $courseId,
            $nextNumber++,
            $chapter['title'],
            $chapter['description'],
            '',
            count($chapter['lessons']),
            $nextOrder++,
        ]);
        $chapterId = (int)$conn->lastInsertId();
        $chapterIds[] = $chapterId;
        $createdChapters++;

        foreach ($chapter['lessons'] as $lesson) {
            $insertLesson->execute([$chapterId, $lesson['title'], $lesson['content']]);
            $createdLessons++;
        }

        $updateCount->execute([count($chapter['lessons']), $chapterId]);
    }

    $conn->commit();

    echo json_encode([
        'success'          => true,
        'chapters_created' => $createdChapters,
        'lessons_created'  => $createdLessons,
        'chapter_ids'      => $chapterIds,
        'replaced'         => $replace,
    ]);
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('[import-pdf] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'The import could not be saved. Nothing was changed.']);
}
