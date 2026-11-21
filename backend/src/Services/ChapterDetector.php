<?php

declare(strict_types=1);

namespace Gira\Services;

/**
 * Turns extracted document text into a suggested course structure:
 * a title, chapters, lesson sections, learning objectives and warnings.
 *
 * The output is a proposal. It is never saved until an administrator reviews
 * it, so unclear documents cannot silently produce broken courses.
 */
final class ChapterDetector
{
    /** Recognised chapter labels, including the wording used by the institution. */
    private const CHAPTER_PATTERN = '/^(chapter|unit|module|part|section|topic)\s+([0-9]{1,3}(?:\.[0-9]{1,2})?|[ivxlcdm]{1,8}|one|two|three|four|five|six|seven|eight|nine|ten|eleven|twelve)\b\s*[:;.\-–—]?\s*(.*)$/iu';

    /**
     * Course guides often number their chapters as "Lesson 1", "Lesson 2".
     * This label is only used as the chapter level when the document has no
     * higher-level Chapter/Unit/Module label; inside such a document a lesson
     * number is a section, not a chapter.
     */
    private const LESSON_PATTERN = '/^(lesson)\s+([0-9]{1,3}(?:\.[0-9]{1,2})?|[ivxlcdm]{1,8}|one|two|three|four|five|six|seven|eight|nine|ten|eleven|twelve)\b\s*[:;.\-–—]?\s*(.*)$/iu';

    /** The label pattern resolved for the document being detected. */
    private static string $chapterPattern = self::CHAPTER_PATTERN;

    private const NUMBERED_PATTERN = '/^(\d{1,2})(?:[.)]|\s)\s+([A-Z][^.!?]{2,90})$/u';

    private const OBJECTIVE_HEADING = '/^(learning\s+objectives?|objectives?|learning\s+outcomes?|by\s+the\s+end|after\s+this\s+(chapter|lesson)|upon\s+completion)\b/iu';

    /**
     * @param list<array{type:string,level?:int,text:string}> $blocks
     * @return array{
     *   course_title:string|null,
     *   chapters:list<array<string,mixed>>,
     *   warnings:list<string>,
     *   stats:array<string,int|string>
     * }
     */
    public static function detect(array $blocks, string $format = 'pdf'): array
    {
        $warnings = [];
        $blocks = array_values(array_filter($blocks, static fn (array $b): bool => trim((string) ($b['text'] ?? '')) !== ''));
        if ($blocks === []) {
            return [
                'course_title' => null,
                'chapters' => [],
                'warnings' => ['The document contains no extractable text.'],
                'stats' => ['blocks' => 0, 'chapters' => 0, 'format' => $format],
            ];
        }

        $title = null;
        $start = 0;
        $first = $blocks[0];

        if (($first['type'] ?? '') === 'title') {
            $title = self::cleanTitle($first['text']);
            $start = 1;
        } elseif ($format === 'docx' && ($first['type'] ?? '') === 'heading' && (int) ($first['level'] ?? 0) === 1 && !self::isChapterHeading($first['text'])) {
            $title = self::cleanTitle($first['text']);
            $start = 1;
        } elseif ($format === 'pdf') {
            $candidate = self::plain($first['text']);
            if (mb_strlen($candidate) <= 120 && !self::isChapterHeading($candidate) && count($blocks) > 3) {
                $title = self::cleanTitle($candidate);
                $start = 1;
            }
        }

        $statedTitle = self::statedCourseTitle($blocks);
        if ($statedTitle !== null) {
            $title = $statedTitle;
        }

        $chapters = [];
        // A document that labels its own chapters (Chapter/Unit/Module/Part)
        // already states its hierarchy. Numbered subsections, all-caps lines and
        // lower-level headings inside those labels are learning sections, not
        // chapters; otherwise a course guide becomes hundreds of unreviewable
        // "chapters".
        self::$chapterPattern = self::resolveChapterPattern($blocks, $start);
        $explicitChapters = self::hasExplicitChapters($blocks, $start);
        $current = null;      // current chapter array
        $currentLesson = null; // index into $current['lessons']
        $frontMatter = [];
        $collectingObjectives = false;
        $numberedChapters = 0;
        $inContents = false;

        for ($i = $start; $i < count($blocks); $i++) {
            $block = $blocks[$i];
            $text = trim((string) $block['text']);
            if ($text === '') {
                continue;
            }

            // A contents list repeats every heading as a short title line. Those
            // lines would otherwise become chapters of their own, duplicating
            // the real ones further down the document.
            if (self::isContentsHeading($text)) {
                $inContents = true;
                continue;
            }
            if ($inContents) {
                if (self::looksLikeOutlineLine($text)) {
                    continue;
                }
                $inContents = false;
            }

            // A table-of-contents line repeats a heading with dot leaders and a
            // page number. It is navigation, not course content.
            if (self::isContentsLine($text)) {
                continue;
            }

            $chapterTitle = self::chapterTitle($block);
            if ($chapterTitle !== null && $explicitChapters && ($chapterTitle['level'] ?? '') !== 'explicit') {
                if ($current === null) {
                    // Before the first labelled chapter this is front matter.
                    $chapterTitle = null;
                } else {
                    $current['lessons'][] = [
                        'title' => $chapterTitle['title'],
                        'content' => '',
                        'objectives' => [],
                    ];
                    $currentLesson = count($current['lessons']) - 1;
                    $collectingObjectives = false;
                    continue;
                }
            }
            if ($chapterTitle !== null) {
                // A heading that wraps onto the next PDF line is cut off mid
                // phrase in the extracted text; put the halves back together.
                $joined = self::continuedTitle((string) $chapterTitle['title'], $blocks[$i + 1] ?? null);
                if ($joined !== null) {
                    $chapterTitle['title'] = $joined;
                    $i++;
                }
                // Flush the previous chapter through the same normalisation path.
                if ($current !== null) {
                    $chapters[] = self::finalise($current);
                }
                $numberedChapters++;
                $current = [
                    'title' => $chapterTitle['title'],
                    'number' => $chapterTitle['number'] ?? $numberedChapters,
                    'description' => '',
                    'content' => '',
                    'objectives' => [],
                    'lessons' => [],
                ];
                $currentLesson = null;
                $collectingObjectives = false;
                continue;
            }

            $lessonTitle = self::lessonTitle($block, $current !== null);
            if ($lessonTitle !== null && $current !== null) {
                $joined = self::continuedTitle($lessonTitle, $blocks[$i + 1] ?? null);
                if ($joined !== null) {
                    $lessonTitle = $joined;
                    $i++;
                }
                $current['lessons'][] = [
                    'title' => $lessonTitle,
                    'content' => '',
                    'objectives' => [],
                ];
                $currentLesson = count($current['lessons']) - 1;
                $collectingObjectives = false;
                continue;
            }

            if (self::isObjectiveHeading($text)) {
                $collectingObjectives = true;
                continue;
            }

            $isList = ($block['type'] ?? '') === 'list' || (bool) preg_match('/^([-*•–]|\d+[.)])\s+/u', $text);

            if ($collectingObjectives && $isList) {
                $objective = self::plain(preg_replace('/^([-*•–]|\d+[.)])\s+/u', '', $text) ?? $text);
                if ($objective !== '') {
                    if ($currentLesson !== null && $current !== null) {
                        $current['lessons'][$currentLesson]['objectives'][] = $objective;
                    } elseif ($current !== null) {
                        $current['objectives'][] = $objective;
                    }
                }
                continue;
            }
            if ($collectingObjectives && !$isList) {
                $collectingObjectives = false;
            }

            $paragraph = $isList ? '• ' . self::plain(preg_replace('/^([-*•–]|\d+[.)])\s+/u', '', $text) ?? $text) : $text;

            if ($current === null) {
                $frontMatter[] = $paragraph;
                continue;
            }
            if ($currentLesson !== null) {
                $current['lessons'][$currentLesson]['content'] = self::append($current['lessons'][$currentLesson]['content'], $paragraph);
            } else {
                $current['content'] = self::append($current['content'], $paragraph);
            }
        }

        if ($current !== null) {
            $chapters[] = self::finalise($current);
        }

        $chapters = self::dropEmptyRepeats($chapters);
        $detected = count($chapters);
        $chapters = self::dropBodyless($chapters);
        if (count($chapters) < $detected) {
            $warnings[] = ($detected - count($chapters))
                . ' heading(s) without any body text were left out of the proposal. Create them manually if they belong in the course.';
        }

        if ($chapters === []) {
            $body = trim(implode("\n\n", $frontMatter));
            $warnings[] = 'No chapter headings were recognised in this document. The full text was placed in one chapter so you can split and organise it before publishing.';
            $chapters[] = self::finalise([
                'title' => $title !== null && $title !== '' ? $title : 'Imported content',
                'number' => 1,
                'description' => '',
                'content' => '',
                'objectives' => [],
                'lessons' => [[
                    'title' => 'Full document text',
                    'content' => $body,
                    'objectives' => [],
                ]],
            ]);
            $title = null;
        } elseif ($frontMatter !== [] && isset($chapters[0])) {
            // Cover pages, course purpose and learning outcomes belong to the
            // course, not to its first chapter. Give them their own chapter when
            // there is enough of it to be worth reading.
            $frontText = trim(implode("\n\n", $frontMatter));
            if (str_word_count($frontText) >= 80) {
                array_unshift($chapters, self::finalise([
                    'title' => 'Course information',
                    'number' => null,
                    'description' => '',
                    'content' => $frontText,
                    'objectives' => [],
                    'lessons' => [],
                ]));
            } else {
                $chapters[0]['content'] = self::append($frontText, $chapters[0]['content']);
            }
        }

        foreach ($chapters as $index => &$chapter) {
            if (trim((string) $chapter['content']) === '' && $chapter['lessons'] === []) {
                $warnings[] = 'Chapter "' . $chapter['title'] . '" was detected without body text. Add the content manually after import.';
            }
            if ($chapter['title'] === '') {
                $chapter['title'] = 'Chapter ' . ($index + 1);
            }
        }
        unset($chapter);

        if (mb_strlen((string) ($title ?? '')) > 200) {
            $title = mb_substr((string) $title, 0, 200);
        }

        $words = 0;
        foreach ($chapters as $chapter) {
            $words += str_word_count((string) $chapter['content']);
            foreach ($chapter['lessons'] as $lesson) {
                $words += str_word_count((string) $lesson['content']);
            }
        }

        return [
            'course_title' => $title,
            'chapters' => $chapters,
            'warnings' => array_values(array_unique($warnings)),
            'stats' => [
                'blocks' => count($blocks),
                'chapters' => count($chapters),
                'words' => $words,
                'format' => $format,
            ],
        ];
    }

    /** @param array<string,mixed> $chapter */
    private static function finalise(array $chapter): array
    {
        $chapter['title'] = trim((string) $chapter['title']);
        $chapter['content'] = trim((string) $chapter['content']);
        $chapter['objectives'] = array_values(array_unique(array_filter(array_map('trim', (array) $chapter['objectives']))));
        foreach ($chapter['lessons'] as &$lesson) {
            $lesson['content'] = trim((string) $lesson['content']);
            $lesson['objectives'] = array_values(array_unique(array_filter(array_map('trim', (array) ($lesson['objectives'] ?? [])))));
        }
        unset($lesson);

        // A chapter whose text has no subheadings still needs a completable
        // learning activity. Move the reading into a lesson so students can
        // track progress and the text is not rendered twice.
        if ($chapter['lessons'] === [] && $chapter['content'] !== '') {
            $chapter['lessons'][] = [
                'title' => 'Reading: ' . ($chapter['title'] !== '' ? $chapter['title'] : 'chapter content'),
                'content' => $chapter['content'],
                'objectives' => $chapter['objectives'],
            ];
            $chapter['content'] = '';
        }

        return $chapter;
    }

    /** @param array{type:string,level?:int,text:string} $block @return array{title:string,number:?int}|null */
    private static function chapterTitle(array $block): ?array
    {
        $text = self::plain($block['text']);
        $type = $block['type'] ?? 'line';

        if ($type === 'heading' && (int) ($block['level'] ?? 0) === 1) {
            $match = [];
            if (preg_match(self::$chapterPattern, $text, $match) === 1) {
                return ['title' => self::composeTitle($match[3] ?? '', $text), 'number' => self::number($match[2] ?? ''), 'level' => 'explicit'];
            }
            return ['title' => $text, 'number' => null, 'level' => 'heading'];
        }

        if ($type === 'heading' && (int) ($block['level'] ?? 0) >= 2) {
            return null;
        }

        if (preg_match(self::$chapterPattern, $text, $match) === 1) {
            $rest = trim((string) ($match[3] ?? ''));
            if ($rest !== '' || mb_strlen($text) <= 90) {
                return ['title' => self::composeTitle($rest, $text), 'number' => self::number($match[2] ?? ''), 'level' => 'explicit'];
            }
        }

        if (preg_match(self::NUMBERED_PATTERN, $text, $match) === 1) {
            $candidate = trim($match[2]);
            if (self::looksLikeHeading($candidate)) {
                return ['title' => $candidate, 'number' => (int) $match[1], 'level' => 'numbered'];
            }
        }

        if (self::looksLikeAllCapsHeading($text)) {
            return ['title' => self::titleCase($text), 'number' => null, 'level' => 'caps'];
        }

        return null;
    }

    private static function isChapterHeading(string $text): bool
    {
        $plain = self::plain($text);
        return preg_match(self::$chapterPattern, $plain) === 1 || preg_match(self::NUMBERED_PATTERN, $plain) === 1;
    }

    private static function lessonTitle(array $block, bool $insideChapter): ?string
    {
        $type = $block['type'] ?? 'line';
        $text = self::plain($block['text']);

        if ($type === 'heading') {
            $level = (int) ($block['level'] ?? 0);
            if ($level >= 2) {
                return $text;
            }
            return null;
        }

        if (!$insideChapter || mb_strlen($text) > 90 || str_ends_with($text, '.')) {
            return null;
        }
        if (preg_match('/^\d{1,2}\.\d{1,2}\s+\S/u', $text) === 1) {
            return $text;
        }
        return null;
    }

    private static function isObjectiveHeading(string $text): bool
    {
        return preg_match(self::OBJECTIVE_HEADING, self::plain($text)) === 1 && mb_strlen($text) <= 90;
    }

    private static function looksLikeHeading(string $text): bool
    {
        if (mb_strlen($text) < 3) {
            return false;
        }
        $letters = preg_match_all('/[A-Za-z]/u', $text) ?: 0;
        $upper = preg_match_all('/[A-Z]/u', $text) ?: 0;
        return $letters > 0 && $upper / max(1, $letters) > 0.6;
    }

    private static function looksLikeAllCapsHeading(string $text): bool
    {
        if (mb_strlen($text) < 5 || mb_strlen($text) > 80) {
            return false;
        }
        if (preg_match('/[.!?]$/u', $text) === 1) {
            return false;
        }
        $letters = preg_match_all('/[A-Za-z]/u', $text) ?: 0;
        $upper = preg_match_all('/[A-Z]/u', $text) ?: 0;
        return $letters >= 5 && $upper / max(1, $letters) > 0.85;
    }

    private static function composeTitle(string $rest, string $fallback): string
    {
        // trim() is byte-based. An en/em dash in its character list would strip
        // the leading bytes off a multi-byte character and leave invalid UTF-8
        // behind, which later makes json_encode() fail for the whole structure.
        $rest = preg_replace('/^[\s:;\-–—]+|[\s:;\-–—]+$/u', '', $rest) ?? trim($rest);
        $rest = preg_replace('/^\d{1,2}\s*[:;.\-–—]\s*/u', '', $rest) ?? $rest;
        if ($rest !== '') {
            return self::titleCaseIfShouting($rest);
        }
        // A bare label such as "LESSON 11:" still deserves a readable title;
        // only the trailing separator is dropped.
        return self::titleCaseIfShouting(preg_replace('/[\s:;.\-–—]+$/u', '', $fallback) ?? $fallback);
    }

    /**
     * Complete a heading whose second half wrapped onto the following line.
     *
     * Only used when the title ends inside an open parenthesis and the next
     * block is a short line that closes it, so ordinary titles are untouched.
     * @param array<string,mixed>|null $next
     */
    private static function continuedTitle(string $title, ?array $next): ?string
    {
        if ($next === null || substr_count($title, '(') <= substr_count($title, ')')) {
            return null;
        }
        if (($next['type'] ?? '') === 'list') {
            return null;
        }
        $text = self::plain((string) ($next['text'] ?? ''));
        if ($text === '' || !str_contains($text, ')') || preg_match('/^([-*•–]|\d+[.)])\s+/u', $text) === 1) {
            return null;
        }
        if (count(preg_split('/\s+/u', $text) ?: []) > 8) {
            return null;
        }
        // The first half may already have been converted out of an all-caps
        // heading, so convert an all-caps fragment the same way.
        $letters = preg_match_all('/\p{L}/u', $text) ?: 0;
        $upper = preg_match_all('/\p{Lu}/u', $text) ?: 0;
        $addition = $letters >= 3 && $upper === $letters ? self::titleCase($text) : $text;
        return trim($title . ' ' . $addition);
    }

    /** Title-case a heading that is written entirely in capitals. */
    private static function titleCaseIfShouting(string $text): string
    {
        $letters = preg_match_all('/\p{L}/u', $text) ?: 0;
        $upper = preg_match_all('/\p{Lu}/u', $text) ?: 0;
        if ($letters >= 3 && $upper / max(1, $letters) > 0.85) {
            return self::titleCase($text);
        }
        return $text;
    }

    /** Does the document label its own chapters (Chapter/Unit/Module/Part)? @param list<array{type:string,level?:int,text:string}> $blocks */
    private static function hasExplicitChapters(array $blocks, int $start): bool
    {
        for ($i = $start; $i < count($blocks); $i++) {
            if (preg_match(self::$chapterPattern, self::plain((string) ($blocks[$i]['text'] ?? ''))) === 1) {
                return true;
            }
        }
        return false;
    }

    /** Use the document's own chapter label, falling back to "Lesson n". @param list<array{type:string,level?:int,text:string}> $blocks */
    private static function resolveChapterPattern(array $blocks, int $start): string
    {
        if (self::hasPattern($blocks, $start, self::CHAPTER_PATTERN)) {
            return self::CHAPTER_PATTERN;
        }
        if (self::hasPattern($blocks, $start, self::LESSON_PATTERN)) {
            return self::LESSON_PATTERN;
        }
        return self::CHAPTER_PATTERN;
    }

    /** @param list<array{type:string,level?:int,text:string}> $blocks */
    private static function hasPattern(array $blocks, int $start, string $pattern): bool
    {
        for ($i = $start; $i < count($blocks); $i++) {
            if (preg_match($pattern, self::plain((string) ($blocks[$i]['text'] ?? ''))) === 1) {
                return true;
            }
        }
        return false;
    }

    /** A contents list heading: "Table of contents", "Contents", "Course outline". */
    private static function isContentsHeading(string $text): bool
    {
        return preg_match('/^(table\s+of\s+contents|contents|course\s+outline|course\s+contents?)\s*[:.]?$/iu', self::plain($text)) === 1;
    }

    /**
     * A single line from a contents list: a short title with no sentence of its
     * own. The first line that reads like prose ends the contents region, so the
     * real document body is never treated as navigation.
     */
    private static function looksLikeOutlineLine(string $text): bool
    {
        if (mb_strlen($text) > 100) {
            return false;
        }
        if (preg_match('/[.!?;]$/u', $text) === 1) {
            return false;
        }
        return str_word_count($text) <= 12;
    }

    /** The course title the document states about itself, if it does. @param list<array{type:string,level?:int,text:string}> $blocks */
    private static function statedCourseTitle(array $blocks): ?string
    {
        $limit = min(150, count($blocks));
        for ($i = 0; $i < $limit; $i++) {
            $plain = self::plain((string) ($blocks[$i]['text'] ?? ''));
            if (preg_match('/^course\s+(?:title|name)\b\s*[:;.\-–—]?\s*(.{3,120})$/iu', $plain, $match) === 1) {
                return self::titleCaseIfShouting(trim($match[1]));
            }
        }
        return null;
    }

    /** A table-of-contents line: dot leaders followed by a page number. */
    private static function isContentsLine(string $text): bool
    {
        $plain = self::plain($text);
        if (preg_match('/[.…]{3,}\s*\d{1,4}\s*$/u', $plain) === 1) {
            return true;
        }
        // The page number sometimes lands on the next line, leaving only the
        // label and its dot leaders behind.
        return preg_match('/^(chapter|unit|module|part|section|topic|lesson)\b[^\p{L}]*[.…]{3,}\s*$/iu', $plain) === 1;
    }

    /**
     * Remove chapters that only repeat a heading already seen and carry no
     * body of their own (a repeated table of contents leaves those behind).
     * @param list<array<string,mixed>> $chapters
     * @return list<array<string,mixed>>
     */
    private static function dropEmptyRepeats(array $chapters): array
    {
        $kept = [];
        $keys = [];
        foreach ($chapters as $chapter) {
            $hasBody = trim((string) $chapter['content']) !== '' || $chapter['lessons'] !== [];
            $key = self::titleKey((string) $chapter['title']);
            if (!$hasBody && $key !== '') {
                foreach ($keys as $existing) {
                    if ($existing === $key
                        || (mb_strlen($existing) >= 12 && str_starts_with($key, $existing . ' '))
                        || (mb_strlen($key) >= 12 && str_starts_with($existing, $key . ' '))) {
                        continue 2;
                    }
                }
            }
            if ($key !== '') {
                $keys[] = $key;
            }
            $kept[] = $chapter;
        }
        return $kept;
    }

    /**
     * A heading with no text under it adds an empty chapter to the review; drop
     * it unless the whole document is like that (then the review still needs a
     * starting point).
     * @param list<array<string,mixed>> $chapters
     * @return list<array<string,mixed>>
     */
    private static function dropBodyless(array $chapters): array
    {
        $kept = array_values(array_filter($chapters, static function (array $chapter): bool {
            if (trim((string) $chapter['content']) !== '') {
                return true;
            }
            foreach ((array) $chapter['lessons'] as $lesson) {
                if (trim((string) ($lesson['content'] ?? '')) !== '') {
                    return true;
                }
            }
            return false;
        }));
        return $kept === [] ? $chapters : $kept;
    }

    /** Comparable form of a heading, so repeated labels match despite wording. */
    private static function titleKey(string $title): string
    {
        $plain = mb_strtolower(self::plain($title));
        $plain = preg_replace('/\b(chapter|unit|module|part|section|topic)\b/iu', ' ', $plain) ?? $plain;
        preg_match_all('/[\p{L}\p{N}]+/u', $plain, $matches);
        return implode(' ', $matches[0]);
    }

    private static function number(string $raw): ?int
    {
        $raw = strtolower(trim($raw));
        if ($raw === '') {
            return null;
        }
        if (ctype_digit($raw) || is_numeric($raw)) {
            return (int) $raw;
        }
        $words = ['one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6, 'seven' => 7, 'eight' => 8, 'nine' => 9, 'ten' => 10, 'eleven' => 11, 'twelve' => 12];
        if (isset($words[$raw])) {
            return $words[$raw];
        }
        $roman = ['i' => 1, 'ii' => 2, 'iii' => 3, 'iv' => 4, 'v' => 5, 'vi' => 6, 'vii' => 7, 'viii' => 8, 'ix' => 9, 'x' => 10, 'xi' => 11, 'xii' => 12];
        return $roman[$raw] ?? null;
    }

    private static function cleanTitle(string $title): string
    {
        return trim(preg_replace('/\s+/u', ' ', self::plain($title)) ?? $title);
    }

    private static function plain(string $text): string
    {
        $text = preg_replace('/\s+/u', ' ', trim($text)) ?? $text;
        return $text;
    }

    private static function append(string $existing, string $addition): string
    {
        $existing = trim($existing);
        $addition = trim($addition);
        if ($addition === '') {
            return $existing;
        }
        return $existing === '' ? $addition : $existing . "\n\n" . $addition;
    }

    private static function titleCase(string $text): string
    {
        $lower = mb_strtolower($text);
        return mb_convert_case($lower, MB_CASE_TITLE, 'UTF-8');
    }
}
