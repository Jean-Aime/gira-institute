<?php
/**
 * Regression test for the Word importer.
 *
 *   php backend/tools/test-docx-import.php
 *
 * Exits 0 when every case passes, 1 otherwise, so CI or a pre-commit hook can
 * use it directly.
 *
 * What it guards, and why:
 *
 *   1. Heading detection. `backend/includes/docx-extract.php` reads the style
 *      *reference* on a paragraph (`w:pStyle w:val="Heading1"`). It once read
 *      `w:styleId` instead, the attribute used on the style *definition* in
 *      styles.xml. Nothing failed: every heading silently arrived as body text
 *      and a structured course imported as one flat chapter. These cases pin
 *      the heading level that comes out of each style form Word emits.
 *
 *   2. Style resolution order: direct `w:outlineLvl`, then the outline level on
 *      the style definition, then the style's display name (localised names
 *      such as "heading 1" or "Titre 1").
 *
 *   3. Segmentation. Headings must reach `gira_pdf_build_import()` as the
 *      explicit "Word" family, so chapters and lessons come from the author's
 *      outline instead of the text heuristics.
 *
 *   4. The failure modes that must stay readable rather than fatal: a file that
 *      is not a ZIP, a ZIP with no document.xml, and a document with no
 *      headings at all (one chapter fallback).
 *
 * The .docx fixtures are built in a temp directory with a store-only ZIP
 * writer: XAMPP's PHP has no ext-zip, and the importer's own reader must be
 * exercised, so the test cannot depend on ZipArchive either.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/../includes/docx-extract.php';
require_once __DIR__ . '/../includes/pdf-chapters.php';

$failures = 0;
$checks   = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $failures, $checks;
    $checks++;
    if ($ok) {
        echo "  ok   {$label}\n";
        return;
    }
    $failures++;
    echo "  FAIL {$label}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
}

/** A store-only ZIP, which is all a .docx fixture needs. */
function make_zip(string $path, array $entries): void
{
    $local   = '';
    $central = '';

    foreach ($entries as $name => $data) {
        $offset = strlen($local);
        $crc    = crc32($data);
        $size   = strlen($data);

        $local .= pack('V', 0x04034b50)
            . pack('v', 20) . pack('v', 0) . pack('v', 0)   // version, flags, method: stored
            . pack('v', 0) . pack('v', 0)                    // mod time, mod date
            . pack('V', $crc) . pack('V', $size) . pack('V', $size)
            . pack('v', strlen($name)) . pack('v', 0)
            . $name . $data;

        $central .= pack('V', 0x02014b50)
            . pack('v', 20) . pack('v', 20)                  // version made by / needed
            . pack('v', 0) . pack('v', 0)                    // flags, method
            . pack('v', 0) . pack('v', 0)                    // mod time, mod date
            . pack('V', $crc) . pack('V', $size) . pack('V', $size)
            . pack('v', strlen($name)) . pack('v', 0) . pack('v', 0)  // name, extra, comment
            . pack('v', 0) . pack('v', 0) . pack('V', 0)     // disk start, internal, external
            . pack('V', $offset)
            . $name;
    }

    $eocd = pack('V', 0x06054b50)
        . pack('v', 0) . pack('v', 0)
        . pack('v', count($entries)) . pack('v', count($entries))
        . pack('V', strlen($central)) . pack('V', strlen($local))
        . pack('v', 0);

    file_put_contents($path, $local . $central . $eocd);
}

function document_xml(string $body): string
{
    return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . '<w:body>' . $body . '<w:sectPr/></w:body></w:document>';
}

function paragraph(string $text, string $styleId = '', string $extra = ''): string
{
    $pPr = '';
    if ($styleId !== '' || $extra !== '') {
        $pPr = '<w:pPr>'
            . ($styleId !== '' ? '<w:pStyle w:val="' . $styleId . '"/>' : '')
            . $extra
            . '</w:pPr>';
    }

    return '<w:p>' . $pPr . '<w:r><w:t xml:space="preserve">' . htmlspecialchars($text, ENT_XML1) . '</w:t></w:r></w:p>';
}

/** Text of one extracted page, in order. */
function page_texts(array $pages): array
{
    $out = [];
    foreach ($pages as $page) {
        $out[] = array_map(static fn(array $line) => $line['text'], $page['lines']);
    }
    return $out;
}

/** level => [text, ...] across every page. */
function level_index(array $pages): array
{
    $out = [];
    foreach ($pages as $page) {
        foreach ($page['lines'] as $line) {
            $out[(int)$line['level']][] = $line['text'];
        }
    }
    return $out;
}

$prose = static fn(string $topic): string => "This section covers {$topic}. "
    . 'A program is a sequence of instructions that a computer executes in order. '
    . 'Variables store values that can change while the program runs, and each value '
    . 'has a type that decides which operations are allowed on it. '
    . 'Expressions combine values with operators, and statements give the runtime '
    . 'something to do with the result. '
    . 'Read the examples, type them out, and run them until the output is predictable.';

$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
    . '<w:style w:type="paragraph" w:styleId="Heading1"><w:name w:val="heading 1"/></w:style>'
    . '<w:style w:type="paragraph" w:styleId="Heading2"><w:name w:val="heading 2"/></w:style>'
    . '<w:style w:type="paragraph" w:styleId="TOC1"><w:name w:val="toc 1"/></w:style>'
    . '<w:style w:type="paragraph" w:styleId="Titre1"><w:name w:val="Titre 1"/></w:style>'
    . '<w:style w:type="paragraph" w:styleId="OutlineOnly"><w:name w:val="Section"/><w:pPr><w:outlineLvl w:val="1"/></w:pPr></w:style>'
    . '</w:styles>';

$tmp = sys_get_temp_dir() . '/gira-docx-test-' . bin2hex(random_bytes(5));
if (!mkdir($tmp, 0777, true) && !is_dir($tmp)) {
    fwrite(STDERR, "Could not create a temp directory.\n");
    exit(1);
}

try {
    /* ------------------------------------------------------------------ */
    echo "\n1. A structured document keeps its Word outline\n";

    $table = '<w:tbl><w:tr>'
        . '<w:tc><w:p><w:r><w:t>Variables</w:t></w:r></w:p></w:tc>'
        . '<w:tc><w:p><w:r><w:t>Types</w:t></w:r></w:p></w:tc>'
        . '</w:tr></w:tbl>';

    $body = paragraph('Getting Started with Python', 'TOC1')
        . paragraph('Installing on Windows', 'TOC1')
        . paragraph('Getting Started with Python', 'Heading1')
        . paragraph('Python is a general purpose language with a small syntax. Install it, open a terminal, and run the interpreter to begin.')
        . paragraph('Installing on Windows', 'Heading2')
        . paragraph($prose('the Windows installer'))
        . paragraph('Installing on macOS', 'Heading2')
        . paragraph($prose('the macOS package'))
        . $table
        // A page break inside a real paragraph: Word also emits bare break
        // paragraphs, which the extractor ignores on purpose.
        . '<w:p><w:pPr><w:pStyle w:val="Heading1"/></w:pPr><w:r><w:t>Working with Data</w:t></w:r>'
        . '<w:r><w:br w:type="page"/></w:r></w:p>'
        . paragraph('Lists and Tuples', 'Heading2')
        . paragraph($prose('ordered collections'))
        . paragraph('Dictionaries', 'Heading2')
        . paragraph($prose('key value lookups'));

    $docx = $tmp . '/structured.docx';
    make_zip($docx, [
        '[Content_Types].xml' => '<?xml version="1.0"?><Types/>',
        'word/document.xml'   => document_xml($body),
        'word/styles.xml'     => $styles,
    ]);

    $result  = gira_docx_extract($docx);
    $levels  = level_index($result['pages']);
    $pages   = page_texts($result['pages']);

    check('two chapters import as level 1 headings', count($levels[1] ?? []) === 2, 'got ' . count($levels[1] ?? []));
    check('four sections import as level 2 headings', count($levels[2] ?? []) === 4, 'got ' . count($levels[2] ?? []));
    check('body copy stays at level 0', count($levels[0] ?? []) > 0);

    $headingLines = [];
    foreach ($result['pages'] as $page) {
        foreach ($page['lines'] as $line) {
            if ((int)$line['level'] > 0) {
                $headingLines[] = $line['text'];
            }
        }
    }
    check(
        'the table of contents is not duplicated into body text',
        count(array_keys($headingLines, 'Getting Started with Python', true)) === 1,
        'heading appears ' . count(array_keys($headingLines, 'Getting Started with Python', true)) . ' times'
    );

    $tableLine = null;
    foreach ($pages as $pageLines) {
        foreach ($pageLines as $line) {
            if (str_contains($line, ' | ')) {
                $tableLine = $line;
            }
        }
    }
    check('table cells are flattened, not dropped', $tableLine === 'Variables | Types', var_export($tableLine, true));

    check('a page break starts a new page', count($result['pages']) === 2, 'got ' . count($result['pages']));
    check('stats count the headings', $result['stats']['headings'] === 6, 'got ' . $result['stats']['headings']);

    $import = gira_pdf_build_import($result['pages']);

    check('the outline wins over the text heuristics', ($import['stats']['heading_family'] ?? '') === 'Word', (string)($import['stats']['heading_family'] ?? ''));
    check('two chapters are segmented', count($import['chapters']) === 2, 'got ' . count($import['chapters']));
    check('four lessons are segmented', ($import['stats']['lesson_count'] ?? 0) === 4, 'got ' . ($import['stats']['lesson_count'] ?? 0));

    $titles = array_map(static fn(array $c) => $c['title'], $import['chapters']);
    check('chapter titles are the Word headings', $titles === ['Getting Started with Python', 'Working with Data'], implode(' / ', $titles));

    $first = $import['chapters'][0]['lessons'][0] ?? null;
    check('the first lesson carries its section heading', is_array($first) && ($first['title'] ?? '') === 'Installing on Windows', (string)($first['title'] ?? ''));

    /* ------------------------------------------------------------------ */
    echo "\n2. Every style form Word emits resolves to the same level\n";

    $body = paragraph('Direct outline', '', '<w:outlineLvl w:val="0"/>')
        . paragraph($prose('direct outline levels'))
        . paragraph('Style outline', 'OutlineOnly')
        . paragraph($prose('outline levels on the style definition'))
        . paragraph('French heading', 'Titre1')
        . paragraph($prose('a localised heading name'))
        . paragraph('A content control', '', '')
        // Word wraps generated content (TOC, cover pages) in sdt blocks.
        . '<w:sdt><w:sdtContent>' . paragraph('Inside a content control', 'Heading2') . '</w:sdtContent></w:sdt>';

    $docx = $tmp . '/styles.docx';
    make_zip($docx, [
        'word/document.xml' => document_xml($body),
        'word/styles.xml'   => $styles,
    ]);

    $levels = level_index(gira_docx_extract($docx)['pages']);

    check('a direct w:outlineLvl is honoured', in_array('Direct outline', $levels[1] ?? [], true));
    check('a style definition outlineLvl is honoured', in_array('Style outline', $levels[2] ?? [], true), implode(', ', $levels[2] ?? []));
    check('a localised "Titre 1" name is honoured', in_array('French heading', $levels[1] ?? [], true));
    check('content inside w:sdt is read', in_array('Inside a content control', $levels[2] ?? [], true));

    /* ------------------------------------------------------------------ */
    echo "\n3. Documents without headings still import\n";

    // Six paragraphs: gira_pdf_build_import() treats fewer than five lines as
    // an empty document and returns no chapters, which is its own warning path.
    $body = paragraph('A plain document with no styling at all.')
        . paragraph($prose('plain body text'))
        . paragraph($prose('more plain body text'))
        . paragraph($prose('a second plain topic'))
        . paragraph($prose('a third plain topic'))
        . paragraph($prose('a closing plain topic'));

    $docx = $tmp . '/plain.docx';
    make_zip($docx, ['word/document.xml' => document_xml($body)]);

    $result = gira_docx_extract($docx);
    check('no headings are invented', $result['stats']['headings'] === 0, 'got ' . $result['stats']['headings']);

    $import = gira_pdf_build_import($result['pages']);
    check('an unstyled document becomes one chapter', count($import['chapters']) === 1, 'got ' . count($import['chapters']));

    /* ------------------------------------------------------------------ */
    echo "\n4. Unreadable files fail with a message, not a fatal\n";

    $docx = $tmp . '/garbage.docx';
    file_put_contents($docx, str_repeat('not a zip file ', 40));

    $message = '';
    try {
        gira_docx_extract($docx);
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
    } catch (Throwable $e) {
        $message = 'wrong exception: ' . get_class($e);
    }
    check('a non-ZIP file raises a readable error', $message !== '' && stripos($message, 'word') !== false, $message);

    $docx = $tmp . '/empty.docx';
    make_zip($docx, ['word/styles.xml' => $styles]);

    $message = '';
    try {
        gira_docx_extract($docx);
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
    } catch (Throwable $e) {
        $message = 'wrong exception: ' . get_class($e);
    }
    check('a ZIP without document.xml raises a readable error', $message !== '' && stripos($message, 'word') !== false, $message);

    $docx = $tmp . '/blank.docx';
    make_zip($docx, ['word/document.xml' => document_xml('')]);

    $result = gira_docx_extract($docx);
    check('an empty body yields no lines', $result['stats']['paragraphs'] === 0);
    check('an empty body still returns one page', count($result['pages']) === 1);
} finally {
    foreach (glob($tmp . '/*') ?: [] as $file) {
        @unlink($file);
    }
    @rmdir($tmp);
}

echo "\n" . ($failures === 0 ? "PASS" : "FAIL") . " {$checks} checks, {$failures} failure(s)\n";
exit($failures === 0 ? 0 : 1);
