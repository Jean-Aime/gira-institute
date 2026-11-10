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
    private const CHAPTER_PATTERN = '/^(chapter|unit|module|part|section|topic)\s+([0-9]{1,3}|[ivxlcdm]{1,8}|one|two|three|four|five|six|seven|eight|nine|ten|eleven|twelve)\b\s*[:.\-–—]?\s*(.*)$/iu';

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

        $chapters = [];
        $current = null;      // current chapter array
        $currentLesson = null; // index into $current['lessons']
        $frontMatter = [];
        $collectingObjectives = false;
        $numberedChapters = 0;

        for ($i = $start; $i < count($blocks); $i++) {
            $block = $blocks[$i];
            $text = trim((string) $block['text']);
            if ($text === '') {
                continue;
            }

            $chapterTitle = self::chapterTitle($block);
            if ($chapterTitle !== null) {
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
            $chapters[0]['content'] = self::append(implode("\n\n", $frontMatter), $chapters[0]['content']);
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
            if (preg_match(self::CHAPTER_PATTERN, $text, $match) === 1) {
                return ['title' => self::composeTitle($match[3] ?? '', $text), 'number' => self::number($match[2] ?? '')];
            }
            return ['title' => $text, 'number' => null];
        }

        if ($type === 'heading' && (int) ($block['level'] ?? 0) >= 2) {
            return null;
        }

        if (preg_match(self::CHAPTER_PATTERN, $text, $match) === 1) {
            $rest = trim((string) ($match[3] ?? ''));
            if ($rest !== '' || mb_strlen($text) <= 90) {
                return ['title' => self::composeTitle($rest, $text), 'number' => self::number($match[2] ?? '')];
            }
        }

        if (preg_match(self::NUMBERED_PATTERN, $text, $match) === 1) {
            $candidate = trim($match[2]);
            if (self::looksLikeHeading($candidate)) {
                return ['title' => $candidate, 'number' => (int) $match[1]];
            }
        }

        if (self::looksLikeAllCapsHeading($text)) {
            return ['title' => self::titleCase($text), 'number' => null];
        }

        return null;
    }

    private static function isChapterHeading(string $text): bool
    {
        $plain = self::plain($text);
        return preg_match(self::CHAPTER_PATTERN, $plain) === 1 || preg_match(self::NUMBERED_PATTERN, $plain) === 1;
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
        $rest = trim($rest, " \t:-–—");
        if ($rest !== '') {
            return $rest;
        }
        return $fallback;
    }

    private static function number(string $raw): ?int
    {
        $raw = strtolower(trim($raw));
        if ($raw === '') {
            return null;
        }
        if (ctype_digit($raw)) {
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
