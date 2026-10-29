<?php
/**
 * Read an uploaded Word .docx and return its lines for the course importer.
 *
 * The browser cannot unzip a .docx without shipping another library, so Word
 * files take this one server-side step. The result has exactly the same shape
 * as the PDF extractor's output (`pages[].lines[]` with `text`, `gap` and an
 * optional `level`), and the admin still reviews the detected structure before
 * import-pdf.php writes anything.
 *
 * The uploaded file is read in PHP's temporary directory and is never stored.
 */

require_once '../../includes/session.php';
require_once '../../includes/docx-extract.php';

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

if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'No document was uploaded.']);
    exit;
}

$file = $_FILES['file'];

if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $messages = [
        UPLOAD_ERR_INI_SIZE   => 'The document is larger than the server allows. Split it and import each part.',
        UPLOAD_ERR_FORM_SIZE  => 'The document is too large.',
        UPLOAD_ERR_PARTIAL    => 'The upload was interrupted. Try again.',
        UPLOAD_ERR_NO_FILE    => 'No document was uploaded.',
        UPLOAD_ERR_NO_TMP_DIR => 'The server has no temporary folder for uploads.',
        UPLOAD_ERR_CANT_WRITE => 'The server could not write the upload.',
        UPLOAD_ERR_EXTENSION  => 'The upload was blocked by the server.',
    ];
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'error'   => $messages[$file['error']] ?? 'The document could not be uploaded.',
    ]);
    exit;
}

if (!is_uploaded_file($file['tmp_name'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid upload.']);
    exit;
}

$extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
if ($extension === 'doc') {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'error'   => 'Older .doc files are not supported. Open the file in Word and save it as .docx, then import again.',
    ]);
    exit;
}
if ($extension !== 'docx') {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Choose a Word .docx document.']);
    exit;
}

if ((int)$file['size'] > 20 * 1024 * 1024) {
    http_response_code(413);
    echo json_encode(['success' => false, 'error' => 'This Word document is larger than 20 MB. Split it and import each part.']);
    exit;
}

try {
    $result = gira_docx_extract($file['tmp_name']);
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'error'   => $e instanceof RuntimeException
            ? $e->getMessage()
            : 'This Word document could not be read.',
    ]);
    exit;
}

$lineCount = array_sum(array_map(fn($page) => count($page['lines']), $result['pages']));
if ($lineCount === 0) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'error'   => 'This Word document has no readable text. If the content is in images, run OCR or type it into lessons.',
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'pages'   => $result['pages'],
    'stats'   => [
        'pages'      => count($result['pages']),
        'lines'      => $lineCount,
        'paragraphs' => $result['stats']['paragraphs'],
        'headings'   => $result['stats']['headings'],
        'chars'      => $result['stats']['chars'],
    ],
]);
