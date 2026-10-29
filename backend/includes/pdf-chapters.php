<?php
/**
 * PDF → course structure.
 *
 * Takes the text lines of an uploaded PDF (the browser extracts them with
 * PDF.js — see frontend/src/lib/pdfText.ts) and works out which lines are
 * chapter and section headings, then groups the prose underneath them into
 * chapters and lessons the course player can walk through one step at a time.
 *
 * The detection is deliberately conservative: a heading has to look like a
 * heading in *several* ways (a known label, a number, a short line, no closing
 * sentence punctuation) and the winning family has to occur more than once.
 * When nothing convincing is found the document becomes a single chapter so the
 * admin can still edit it by hand instead of losing the text.
 *
 * Nothing here touches the database. backend/api/admin/import-pdf.php does the
 * writing, after the admin has seen and edited the preview.
 */

if (!defined('GIRA_PDF_REPEAT_RATIO')) {
    /** A line repeated this often is a running header/footer, not prose. */
    define('GIRA_PDF_REPEAT_RATIO', 0.35);
    /** Chapters with less body than this are front matter / table of contents. */
    define('GIRA_PDF_MIN_CHAPTER_WORDS', 20);
    /** Lessons shorter than this are folded into the neighbouring lesson. */
    define('GIRA_PDF_MIN_LESSON_WORDS', 25);
    /** Default lesson size before a lesson is split into parts. */
    define('GIRA_PDF_MAX_LESSON_WORDS', 900);
    /** Text column limit in MySQL is 65 535 bytes; stay clear of it. */
    define('GIRA_PDF_MAX_CONTENT_CHARS', 60000);
}

if (!function_exists('gira_pdf_build_import')) {

    /**
     * Build chapters and lessons from extracted PDF pages.
     *
     * @param array $pages  [['lines' => [['text' => string, 'gap' => bool]]], ...]
     * @param array $opts   split_long (bool), max_words (int)
     * @return array{chapters: array, warnings: string[], stats: array}
     */
    function gira_pdf_build_import(array $pages, array $opts = []): array
    {
        $splitLong = $opts['split_long'] ?? true;
        $maxWords  = max(120, min(3000, (int)($opts['max_words'] ?? GIRA_PDF_MAX_LESSON_WORDS)));

        $warnings = [];
        $lines    = gira_pdf_flatten_pages($pages, $warnings);

        if (count($lines) < 5) {
            return [
                'chapters' => [],
                'warnings' => array_merge($warnings, [
                    'This PDF has almost no selectable text. If it is a scan, run OCR on it first or paste the content into a lesson by hand.',
                ]),
                'stats'     => ['pages' => count($pages), 'lines' => count($lines), 'words' => 0],
            ];
        }

        $lines = gira_pdf_drop_running_headers($lines);
        $lines = array_values($lines);

        $family = gira_pdf_choose_family($lines);

        if ($family === null) {
            $warnings[] = 'No chapter or section headings were recognised, so the whole document was imported as one chapter. You can rename it or split it up afterwards.';
            $chapters = gira_pdf_single_chapter($lines, $maxWords);
        } else {
            $chapters = gira_pdf_segment($lines, $family, $maxWords, $warnings);
        }

        $chapters = gira_pdf_clean_chapters($chapters, $splitLong, $maxWords, empty($family['explicit']));

        if (!$chapters) {
            $warnings[] = 'Heading patterns were found but every section was empty, so the document was imported as one chapter.';
            $chapters = gira_pdf_single_chapter($lines, $maxWords);
        }

        $words = 0;
        foreach ($chapters as $ch) {
            foreach ($ch['lessons'] as $l) {
                $words += gira_pdf_word_count($l['content']);
            }
        }

        return [
            'chapters' => $chapters,
            'warnings' => $warnings,
            'stats'    => [
                'pages'          => count($pages),
                'lines'          => count($lines),
                'words'          => $words,
                'heading_family' => $family['label'] ?? 'None',
                'chapter_count'  => count($chapters),
                'lesson_count'   => array_sum(array_map(fn($c) => count($c['lessons']), $chapters)),
            ],
        ];
    }

    /**
     * Flatten pages into one list of cleaned lines. Page numbers, dot leaders
     * and control characters are removed here, before any pattern matching.
     */
    function gira_pdf_flatten_pages(array $pages, array &$warnings): array
    {
        $lines = [];
        $skippedPages = 0;

        foreach ($pages as $pageIndex => $page) {
            $pageLines = $page['lines'] ?? [];
            if (!is_array($pageLines) || !$pageLines) {
                $skippedPages++;
                continue;
            }

            foreach ($pageLines as $line) {
                $text = is_string($line) ? $line : (string)($line['text'] ?? '');
                $text = gira_pdf_normalise($text);
                if ($text === '' || gira_pdf_is_noise($text)) {
                    continue;
                }

                $lines[] = [
                    'text'  => $text,
                    'page'  => $pageIndex,
                    'gap'   => (bool)($line['gap'] ?? false),
                    'level' => isset($line['level']) ? max(0, min(6, (int)$line['level'])) : 0,
                ];
            }
        }

        if ($skippedPages > 0 && $skippedPages === count($pages)) {
            $warnings[] = 'No text could be read from the PDF.';
        }

        return $lines;
    }

    /** Collapse whitespace and strip characters that never belong in prose. */
    function gira_pdf_normalise(string $text): string
    {
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }

        $text = str_replace(["\xC2\xA0", "\xE2\x80\x8B", "\xEF\xBB\xBF"], ' ', $text);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    /** Page numbers, dot leaders, rules and other layout debris. */
    function gira_pdf_is_noise(string $text): bool
    {
        if (preg_match('/^\d{1,4}$/', $text)) {
            return true; // page number
        }
        if (preg_match('/^[.\-—_=*·•\s]{3,}$/u', $text)) {
            return true; // rule
        }
        if (preg_match('/\.{4,}\s*\d*$/u', $text) || preg_match('/^\.{3,}/', $text)) {
            return true; // table-of-contents dot leader
        }

        return false;
    }

    /**
     * Remove lines that repeat on a large share of pages. Those are running
     * headers ("FMS 304 Research Methodology") and footers, and keeping them
     * would litter every lesson with the same sentence.
     */
    function gira_pdf_drop_running_headers(array $lines): array
    {
        $pages = [];
        foreach ($lines as $l) {
            $pages[$l['page']][$l['text']] = true;
        }
        $pageCount = max(1, count($pages));
        $seen = [];
        foreach ($pages as $set) {
            foreach ($set as $text => $_) {
                $seen[$text] = ($seen[$text] ?? 0) + 1;
            }
        }

        $drop = [];
        foreach ($seen as $text => $count) {
            if ($count >= 3 && $count / $pageCount >= GIRA_PDF_REPEAT_RATIO && mb_strlen($text) <= 100) {
                $drop[$text] = true;
            }
        }

        return array_values(array_filter($lines, fn($l) => !isset($drop[$l['text']])));
    }

    /**
     * Pick the heading families that describe this document.
     *
     * Returns ['chapter' => family, 'lesson' => family|null, 'label' => string]
     * or null when no pattern repeats often enough to be trusted.
     */
    function gira_pdf_choose_family(array $lines): ?array
    {
        // Word documents carry a real outline; trust it over text patterns.
        $explicit = gira_pdf_explicit_family($lines);
        if ($explicit !== null) {
            return $explicit;
        }

        $counts = [];
        foreach (gira_pdf_families() as $name => $family) {
            $counts[$name] = 0;
            foreach ($lines as $line) {
                if (gira_pdf_match_heading($line['text'], $name) !== null) {
                    $counts[$name]++;
                }
            }
        }

        $unit     = $counts['unit']     ?? 0;
        $module   = $counts['module']   ?? 0;
        $numbered = $counts['numbered'] ?? 0;
        $sub      = $counts['sub']      ?? 0;

        // A chapter is the study unit: prefer Unit/Chapter/Lesson, then
        // Module/Part, then plain numbered headings.
        if ($unit >= 2) {
            $chapter = 'unit';
            $lesson  = $sub >= 2 ? 'sub' : null;
        } elseif ($module >= 2) {
            $chapter = 'module';
            $lesson  = $unit >= 2 ? 'unit' : ($sub >= 2 ? 'sub' : null);
        } elseif ($numbered >= 2) {
            $chapter = 'numbered';
            $lesson  = $sub >= 2 ? 'sub' : null;
        } elseif ($sub >= 2) {
            $chapter = 'sub';
            $lesson  = null;
        } else {
            return null;
        }

        $label = ucfirst($chapter === 'numbered' ? 'numbered' : $chapter);

        return ['chapter' => $chapter, 'lesson' => $lesson, 'label' => $label];
    }

    /**
     * Use an explicit outline (Word Heading 1–6) when the document has one.
     *
     * @return array{explicit: bool, chapter_level: int, lesson_level: int|null, label: string}|null
     */
    function gira_pdf_explicit_family(array $lines): ?array
    {
        $counts = [];
        foreach ($lines as $line) {
            $level = (int)($line['level'] ?? 0);
            if ($level >= 1 && $level <= 6) {
                $counts[$level] = ($counts[$level] ?? 0) + 1;
            }
        }
        if (!$counts) {
            return null;
        }

        ksort($counts);

        $chapterLevel = null;
        foreach ($counts as $level => $count) {
            if ($count >= 2) {
                $chapterLevel = (int)$level;
                break;
            }
        }
        if ($chapterLevel === null) {
            return null;
        }

        $lessonLevel = null;
        foreach ($counts as $level => $count) {
            if ($level > $chapterLevel && $count >= 2) {
                $lessonLevel = (int)$level;
                break;
            }
        }

        return [
            'explicit'      => true,
            'chapter_level' => $chapterLevel,
            'lesson_level'  => $lessonLevel,
            'label'         => 'Word',
        ];
    }

    /** Every heading family the detector knows, with its regex. */
    function gira_pdf_families(): array
    {
        return [
            'unit' => [
                're' => '/^\s*(unit|chapter|lesson|week|topic|section)\s+([0-9]{1,3}(?:\.[0-9]{1,2})?|[IVXLCDM]{1,7})\b[\s:.\-–—]*(.*)$/iu',
                'max_words' => 16,
            ],
            'module' => [
                're' => '/^\s*(module|part|book)\s+([0-9]{1,3}|[IVXLCDM]{1,7})\b[\s:.\-–—]*(.*)$/iu',
                'max_words' => 16,
            ],
            'numbered' => [
                're' => '/^\s*([0-9]{1,2})\.\s+([A-Z][^.!?]{2,90})$/u',
                'max_words' => 14,
            ],
            'sub' => [
                're' => '/^\s*([0-9]{1,2}(?:\.[0-9]{1,2}){1,3})\.?\s+([A-Z][^.!?]{1,90})$/u',
                'max_words' => 14,
            ],
        ];
    }

    /**
     * Does this line head a section of the given family? Returns the heading
     * parts, or null.
     *
     * @return array{label: string, number: string, title: string}|null
     */
    function gira_pdf_match_heading(string $text, string $family): ?array
    {
        if (mb_strlen($text) > 120) {
            return null;
        }

        $families = gira_pdf_families();
        if (!isset($families[$family])) {
            return null;
        }

        if (!preg_match($families[$family]['re'], $text, $m)) {
            return null;
        }

        if ($family === 'unit' || $family === 'module') {
            $label  = mb_strtolower($m[1]);
            $number = $m[2];
            $title  = trim($m[3] ?? '');
        } else {
            $label  = '';
            $number = $m[1];
            $title  = trim($m[2]);
        }

        // A heading is a label, not a sentence.
        if ($title !== '') {
            $words = gira_pdf_word_count($title);
            if ($words > $families[$family]['max_words']) {
                return null;
            }
            if (preg_match('/[;]$/u', $title)) {
                return null;
            }
        } elseif ($family === 'unit' || $family === 'module') {
            // "CHAPTER 1" on its own is still a heading.
            $title = '';
        } else {
            return null;
        }

        return ['label' => $label, 'number' => $number, 'title' => $title];
    }

    /**
     * A line inside a cover-page contents list: short, no sentence in it.
     */
    function gira_pdf_is_listing_line(string $text): bool
    {
        if (mb_strlen($text) > 90) {
            return false;
        }
        if (gira_pdf_word_count($text) > 10) {
            return false;
        }

        return !preg_match('/[.!?]\s+\S/u', $text);
    }

    /**
     * Walk the lines and cut them into chapters/lessons at the chosen headings.
     */
    function gira_pdf_segment(array $lines, array $family, int $maxWords, array &$warnings): array
    {
        $explicit      = !empty($family['explicit']);
        $chapterFamily = $explicit ? null : ($family['chapter'] ?? null);
        $lessonFamily  = $explicit ? null : ($family['lesson'] ?? null);
        $chapterLevel  = $explicit ? (int)$family['chapter_level'] : 0;
        $lessonLevel   = $explicit ? ($family['lesson_level'] ?? null) : null;

        $matchesChapter = static function (array $line) use ($explicit, $chapterFamily, $chapterLevel): bool {
            return $explicit
                ? (int)($line['level'] ?? 0) === $chapterLevel
                : gira_pdf_match_heading($line['text'], $chapterFamily) !== null;
        };
        $matchesLesson = static function (array $line) use ($explicit, $lessonFamily, $lessonLevel, $chapterLevel): bool {
            if ($explicit) {
                return $lessonLevel !== null
                    && (int)($line['level'] ?? 0) === $lessonLevel
                    && $lessonLevel > $chapterLevel;
            }

            return $lessonFamily !== null && gira_pdf_match_heading($line['text'], $lessonFamily) !== null;
        };

        $chapters = [];
        $chapter  = null;
        $lesson   = null;
        $skipListing = false;
        $listingPage = -1;

        $flushLesson = function () use (&$chapter, &$lesson) {
            if ($chapter === null || $lesson === null) {
                return;
            }
            $lesson['content'] = trim($lesson['content']);
            if ($lesson['content'] !== '') {
                $chapter['lessons'][] = $lesson;
            }
            $lesson = null;
        };

        $flushChapter = function () use (&$chapters, &$chapter, &$lesson, $flushLesson) {
            $flushLesson();
            if ($chapter !== null) {
                $chapter['content'] = trim($chapter['content']);
                $chapters[] = $chapter;
            }
            $chapter = null;
        };

        foreach ($lines as $line) {
            $text = $line['text'];

            // Unit covers carry their own mini table of contents. Those lines
            // look exactly like headings, and importing them would create a
            // bogus "6.0 Tutor Marked Assignment" lesson holding the previous
            // unit's references. Skip the listing until real prose or a new
            // page starts.
            if (!$explicit && preg_match('/^(contents?|table of contents)$/iu', $text)) {
                $skipListing = true;
                $listingPage = $line['page'];
                continue;
            }
            if (!$explicit && $skipListing) {
                if ($line['page'] !== $listingPage) {
                    $skipListing = false;
                } elseif ($matchesChapter($line)
                    || $matchesLesson($line)
                    || gira_pdf_is_listing_line($text)) {
                    continue;
                } else {
                    $skipListing = false;
                }
            }

            if ($matchesChapter($line)) {
                $flushChapter();
                $chapter = [
                    'title'       => $explicit
                        ? gira_pdf_clean_title($text)
                        : gira_pdf_heading_title(gira_pdf_match_heading($text, $chapterFamily), $chapterFamily),
                    'description' => '',
                    'content'     => '',
                    'lessons'     => [],
                    'page'        => $line['page'],
                ];
                continue;
            }

            if ($chapter === null) {
                continue; // front matter before the first chapter heading
            }

            if ($matchesLesson($line)) {
                $flushLesson();
                $lesson = [
                    'title'   => $explicit
                        ? gira_pdf_clean_title($text)
                        : gira_pdf_heading_title(gira_pdf_match_heading($text, $lessonFamily), $lessonFamily),
                    'content' => '',
                ];
                continue;
            }

            $target = $lesson !== null ? 'lesson' : 'chapter';
            $block  = $line['gap'] ? "\n\n" : ' ';
            $joined = gira_pdf_append_line($target === 'lesson' ? $lesson['content'] : $chapter['content'], $text, $block);

            if ($target === 'lesson') {
                $lesson['content'] = $joined;
            } else {
                $chapter['content'] = $joined;
            }
        }

        $flushChapter();

        return $chapters;
    }

    /**
     * Add a line to a running block, joining hyphenated words across line
     * breaks and keeping paragraph gaps.
     */
    function gira_pdf_append_line(string $buffer, string $text, string $separator): string
    {
        if ($buffer === '') {
            return $text;
        }
        if ($separator === ' ' && preg_match('/[a-z]-$/u', $buffer) && preg_match('/^[a-z]/u', $text)) {
            return substr($buffer, 0, -1) . $text;
        }

        return rtrim($buffer) . $separator . $text;
    }

    /** Render an explicit (Word) heading as a readable title. */
    function gira_pdf_clean_title(string $text): string
    {
        $text = gira_pdf_normalise($text);
        $text = rtrim($text, " \t:;,.–—-—");
        if ($text === '') {
            return 'Untitled';
        }

        return mb_substr(gira_pdf_sentence_case($text), 0, 240);
    }

    /** Render a detected heading as a readable title. */
    function gira_pdf_heading_title(array $head, string $family): string
    {
        $label  = $head['label'];
        $number = $head['number'];
        $title  = trim($head['title']);
        $title  = rtrim($title, " \t:;,.–—-—");

        if ($title !== '') {
            $title = gira_pdf_sentence_case($title);
        }

        $prefix = '';
        if ($family === 'unit' || $family === 'module') {
            $prefix = ucfirst($label !== '' ? $label : $family) . ' ' . $number;
        } elseif ($family === 'numbered') {
            $prefix = $number . '.';
        } else {
            $prefix = $number;
        }

        $full = $title !== '' ? $prefix . ': ' . $title : $prefix;

        return mb_substr($full, 0, 240);
    }

    /**
     * SHOUTING PDF headings read badly as titles. Convert only when the text is
     * overwhelmingly upper-case, so acronyms and mixed case survive.
     */
    function gira_pdf_sentence_case(string $text): string
    {
        $letters = preg_replace('/[^A-Za-z]/', '', $text) ?? '';
        if ($letters === '') {
            return $text;
        }
        $upper = preg_replace('/[^A-Z]/', '', $text) ?? '';
        if (strlen($upper) / max(1, strlen($letters)) < 0.85) {
            return $text;
        }

        $lower = mb_strtolower($text, 'UTF-8');
        $out   = mb_convert_case($lower, MB_CASE_TITLE, 'UTF-8');
        // Restore the words that are numerals/codes rather than words.
        $out = preg_replace_callback('/\b([ivx]{2,}|[a-z]{1,3}\d+)\b/u', fn($m) => mb_strtoupper($m[1], 'UTF-8'), $out) ?? $out;

        return $out;
    }

    /**
     * Turn the raw segmentation into the shape the importer stores: chapter
     * with lessons, each lesson non-empty and under the text column limit.
     */
    function gira_pdf_clean_chapters(array $chapters, bool $splitLong, int $maxWords, bool $dedupe = true): array
    {
        $out = [];

        foreach ($chapters as $chapter) {
            $lessons = $chapter['lessons'];

            // Prose that sits between the chapter heading and its first section
            // heading (usually the introduction) must not be lost.
            $leadIn = trim($chapter['content'] ?? '');
            if ($leadIn !== '') {
                if (gira_pdf_word_count($leadIn) >= GIRA_PDF_MIN_LESSON_WORDS) {
                    array_unshift($lessons, [
                        'title'   => 'Introduction',
                        'content' => $leadIn,
                    ]);
                } elseif ($lessons) {
                    $lessons[0]['content'] = $leadIn . "\n\n" . $lessons[0]['content'];
                } else {
                    $lessons[] = ['title' => 'Chapter content', 'content' => $leadIn];
                }
            }

            // No sub-headings: the chapter body becomes its own lesson.
            if (!$lessons) {
                $body = trim($chapter['content'] ?? '');
                if ($body === '') {
                    continue;
                }
                $lessons = [[
                    'title'   => 'Chapter overview',
                    'content' => $body,
                ]];
            }

            $all = [];
            $substantial = 0;
            foreach ($lessons as $lesson) {
                $content = trim($lesson['content'] ?? '');
                if ($content === '') {
                    continue;
                }
                if (gira_pdf_word_count($content) >= GIRA_PDF_MIN_LESSON_WORDS) {
                    $substantial++;
                }
                $all[] = ['title' => $lesson['title'], 'content' => $content];
            }

            // In a rich chapter, a heading followed immediately by another one
            // is a stray phrase, not a stop on the study path — drop those. In a
            // short chapter every heading matters, so keep them all.
            if ($substantial >= 3) {
                $clean = array_values(array_filter(
                    $all,
                    fn($lesson) => gira_pdf_word_count($lesson['content']) >= GIRA_PDF_MIN_LESSON_WORDS
                ));
            } else {
                $clean = $all;
            }
            if (!$clean) {
                continue;
            }

            if ($splitLong) {
                $expanded = [];
                foreach ($clean as $lesson) {
                    foreach (gira_pdf_split_content($lesson['content'], $maxWords) as $i => $part) {
                        if ($i === 0) {
                            $expanded[] = ['title' => $lesson['title'], 'content' => $part];
                        } else {
                            $expanded[] = ['title' => $lesson['title'] . ' — Part ' . ($i + 1), 'content' => $part];
                        }
                    }
                }
                $clean = $expanded;
            }

            foreach ($clean as &$lesson) {
                $lesson['content'] = mb_substr($lesson['content'], 0, GIRA_PDF_MAX_CONTENT_CHARS);
            }
            unset($lesson);

            $chapterWords = 0;
            foreach ($clean as $l) {
                $chapterWords += gira_pdf_word_count($l['content']);
            }
            if ($chapterWords < GIRA_PDF_MIN_CHAPTER_WORDS) {
                continue; // table of contents row, title page, page header
            }

            $firstLine = trim(strtok($clean[0]['content'], "\n") ?: '');
            $out[] = [
                'title'       => $chapter['title'],
                'description' => mb_substr($firstLine, 0, 180),
                'lessons'     => $clean,
            ];
        }

        if (!$dedupe) {
            return $out;
        }

        // A table of contents (and repeated summary pages) produce a second
        // copy of a heading. Deduplicate on the chapter's label+number where it
        // has one, and keep the copy with the most text.
        $seen = [];   // key => ['index' => int, 'words' => int]
        $unique = [];
        foreach ($out as $chapter) {
            $key   = gira_pdf_chapter_key($chapter['title']);
            $words = 0;
            foreach ($chapter['lessons'] as $lesson) {
                $words += gira_pdf_word_count($lesson['content']);
            }

            if (isset($seen[$key])) {
                $previous = $seen[$key];
                if ($words > $previous['words']) {
                    $unique[$previous['index']] = $chapter;
                    $seen[$key]['words'] = $words;
                }
                continue;
            }

            $seen[$key] = ['index' => count($unique), 'words' => $words];
            $unique[]   = $chapter;
        }

        return $unique;
    }

    /**
     * Stable identity for a chapter title: "Unit 15.0" wins over the rest of
     * the wording, which PDFs truncate differently between copies.
     */
    function gira_pdf_chapter_key(string $title): string
    {
        if (preg_match('/^\s*(unit|chapter|module|part|lesson|week|topic|section)\s+([0-9]{1,3}(?:\.[0-9]{1,2})?)/iu', $title, $m)) {
            return mb_strtolower($m[1]) . ':' . $m[2];
        }

        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $title) ?? $title));
    }

    /**
     * Split a long lesson into parts at paragraph (then sentence) boundaries.
     *
     * @return string[]
     */
    function gira_pdf_split_content(string $content, int $maxWords): array
    {
        if (gira_pdf_word_count($content) <= $maxWords) {
            return [$content];
        }

        $paragraphs = preg_split('/\n{2,}/u', $content) ?: [$content];
        $parts      = [];
        $buffer     = '';

        $flush = function () use (&$parts, &$buffer) {
            $buffer = trim($buffer);
            if ($buffer !== '') {
                $parts[] = $buffer;
            }
            $buffer = '';
        };

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }

            $words = gira_pdf_word_count($paragraph);
            if ($words > $maxWords) {
                $flush();
                foreach (gira_pdf_split_sentences($paragraph, $maxWords) as $sentenceChunk) {
                    $parts[] = $sentenceChunk;
                }
                continue;
            }

            $buffer = $buffer === '' ? $paragraph : $buffer . "\n\n" . $paragraph;
            if (gira_pdf_word_count($buffer) >= $maxWords) {
                $flush();
            }
        }

        $flush();

        return $parts ?: [$content];
    }

    /** @return string[] */
    function gira_pdf_split_sentences(string $paragraph, int $maxWords): array
    {
        $sentences = preg_split('/(?<=[.!?])\s+/u', $paragraph) ?: [$paragraph];
        $chunks = [];
        $buffer = '';

        foreach ($sentences as $sentence) {
            $next = $buffer === '' ? $sentence : $buffer . ' ' . $sentence;
            if ($buffer !== '' && gira_pdf_word_count($next) > $maxWords) {
                $chunks[] = $buffer;
                $buffer = $sentence;
            } else {
                $buffer = $next;
            }
        }
        if (trim($buffer) !== '') {
            $chunks[] = $buffer;
        }

        return $chunks;
    }

    /** Last resort: one chapter holding the whole document. */
    function gira_pdf_single_chapter(array $lines, int $maxWords): array
    {
        $body = '';
        foreach ($lines as $line) {
            $body = gira_pdf_append_line($body, $line['text'], $line['gap'] ? "\n\n" : ' ');
        }
        $body = trim($body);
        if ($body === '') {
            return [];
        }

        $title = gira_pdf_sentence_case(mb_substr($lines[0]['text'], 0, 80));

        $lessons = [];
        foreach (gira_pdf_split_content($body, $maxWords) as $i => $part) {
            $lessons[] = [
                'title'   => $i === 0 ? 'Reading' : 'Reading — Part ' . ($i + 1),
                'content' => mb_substr($part, 0, GIRA_PDF_MAX_CONTENT_CHARS),
            ];
        }

        return [[
            'title'       => $title !== '' ? $title : 'Imported PDF',
            'description' => '',
            'lessons'     => $lessons,
        ]];
    }

    function gira_pdf_word_count(string $text): int
    {
        $text = trim($text);
        if ($text === '') {
            return 0;
        }

        return count(preg_split('/\s+/u', $text) ?: []);
    }
}
