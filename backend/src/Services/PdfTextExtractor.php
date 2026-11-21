<?php

declare(strict_types=1);

namespace Gira\Services;

use RuntimeException;

/**
 * PDF text extraction without external libraries.
 *
 * The platform must work on shared PHP hosting where Composer packages and
 * command-line tools are not guaranteed. This extractor reads content streams
 * (FlateDecode and uncompressed), decodes text-showing operators and preserves
 * line breaks from text positioning. It deliberately does not attempt OCR:
 * image-only PDFs are detected and reported so an administrator can supply a
 * text-based version instead of silently importing an empty course.
 */
final class PdfTextExtractor
{
    /**
     * Code → text maps parsed from the document's ToUnicode CMaps.
     *
     * PDFs typeset with subset (Identity-H) fonts store glyph indices, not
     * characters; without these maps the text reads as garbage like
     * "2 E M H F W". They are read per document and tried per string.
     * @var list<array<int,string>>
     */
    private static array $unicodeMaps = [];

    /** @return array{blocks:list<array{type:string,text:string}>,warnings:list<string>,meta:array<string,mixed>} */
    public static function extract(string $path): array
    {
        $data = (string) file_get_contents($path);
        if (!str_starts_with(ltrim($data), '%PDF')) {
            throw new RuntimeException('The file is not a valid PDF document.');
        }
        if (preg_match('#/Encrypt\b#', $data) === 1) {
            throw new RuntimeException('This PDF is encrypted or password-protected. Remove the protection and upload it again.');
        }

        $warnings = [];
        $pages = preg_match_all('#/Type\s*/Page\b#', $data) ?: 0;
        $streams = self::contentStreams($data, $warnings);
        if ($streams === []) {
            throw new RuntimeException('No readable content streams were found in this PDF.');
        }

        self::$unicodeMaps = self::parseUnicodeMaps($streams);

        $text = '';
        foreach ($streams as $stream) {
            $text .= self::streamText($stream) . "\n";
        }
        $text = self::normalise($text);

        $words = preg_split('/\s+/u', trim($text)) ?: [];
        $wordCount = count(array_filter($words, static fn (string $w): bool => $w !== ''));
        $perPage = $pages > 0 ? $wordCount / $pages : $wordCount;

        if ($wordCount < 30 || ($pages > 0 && $perPage < 12)) {
            $warnings[] = 'This PDF appears to contain scanned images rather than selectable text. OCR is not configured on this server, so no course content was extracted. Upload a text-based PDF, the original DOCX, or enter the chapters manually.';
        }

        $blocks = [];
        foreach (preg_split('/\n/u', $text) ?: [] as $line) {
            $line = self::cleanLine($line);
            if ($line !== '') {
                $blocks[] = ['type' => 'line', 'text' => $line];
            }
        }

        if ($pages > 200) {
            $warnings[] = 'This document has ' . $pages . ' pages. Review the preview carefully; very large documents may need to be imported chapter by chapter.';
        }

        return [
            'blocks' => $blocks,
            'warnings' => $warnings,
            'meta' => ['pages' => $pages, 'words' => $wordCount, 'paragraphs' => count($blocks)],
        ];
    }

    /** @return list<string> decompressed content streams */
    private static function contentStreams(string $data, array &$warnings): array
    {
        $streams = [];
        $offset = 0;
        $length = strlen($data);

        while ($offset < $length && ($start = strpos($data, 'stream', $offset)) !== false) {
            // Ignore "endstream" occurrences.
            if ($start >= 3 && substr($data, $start - 3, 3) === 'end') {
                $offset = $start + 6;
                continue;
            }
            $dataStart = $start + 6;
            if (substr($data, $dataStart, 2) === "\r\n") {
                $dataStart += 2;
            } elseif (($data[$dataStart] ?? '') === "\n" || ($data[$dataStart] ?? '') === "\r") {
                $dataStart++;
            }
            $end = strpos($data, 'endstream', $dataStart);
            if ($end === false) {
                break;
            }

            // Only this stream's own object dictionary may be consulted: a
            // wider window also sees the previous object's /Filter and then
            // mistakes a JPEG image stream for a FlateDecode content stream.
            $windowStart = max(0, $start - 4000);
            $dictionary = substr($data, $windowStart, $start - $windowStart);
            $lastObjectEnd = strrpos($dictionary, 'endobj');
            if ($lastObjectEnd !== false) {
                $dictionary = substr($dictionary, $lastObjectEnd + 6);
            }
            if (preg_match('#\d+\s+\d+\s+obj#', $dictionary, $objectHead, PREG_OFFSET_CAPTURE) === 1) {
                $dictionary = substr($dictionary, $objectHead[0][1]);
            }
            $raw = substr($data, $dataStart, $end - $dataStart);
            $raw = rtrim($raw, "\r\n");

            if (preg_match('#/FlateDecode#', $dictionary) === 1) {
                $inflated = @gzuncompress($raw);
                if ($inflated === false) {
                    $inflated = @gzinflate($raw);
                }
                if ($inflated === false) {
                    $warnings[] = 'One PDF content stream could not be decompressed and was skipped.';
                    $offset = $end + 9;
                    continue;
                }
                $streams[] = $inflated;
            } elseif (preg_match('#/Filter\b#', $dictionary) === 1) {
                // JPEG/JPX/CCITT image streams and other filters are not text.
            } else {
                $streams[] = $raw;
            }
            $offset = $end + 9;
        }

        return $streams;
    }

    private static function streamText(string $content): string
    {
        $out = '';
        $length = strlen($content);
        $i = 0;
        $inText = false;
        $inArray = 0;
        $pending = [];
        $numbers = [];
        $lastYm = null;

        while ($i < $length) {
            $char = $content[$i];

            if ($char === '(') {
                [$string, $i] = self::readLiteral($content, $i);
                $pending[] = $string;
                continue;
            }
            if ($char === '<') {
                if (($content[$i + 1] ?? '') === '<') {
                    $i++;
                    continue;
                }
                $end = strpos($content, '>', $i);
                if ($end === false) {
                    break;
                }
                $hex = preg_replace('/[^0-9A-Fa-f]/', '', substr($content, $i + 1, $end - $i - 1)) ?? '';
                if ($hex !== '') {
                    $pending[] = self::decodeHex($hex);
                }
                $i = $end + 1;
                continue;
            }
            if ($char === '[') {
                $inArray++;
                $i++;
                continue;
            }
            if ($char === ']') {
                $inArray = max(0, $inArray - 1);
                $i++;
                continue;
            }
            if ($char === '/') {
                // Name object: skip to the next delimiter.
                $i++;
                while ($i < $length && !preg_match('#[\s/\[\]<>(){}]#', $content[$i])) {
                    $i++;
                }
                continue;
            }
            if ($char === '-' || $char === '+' || $char === '.' || ctype_digit($char)) {
                $start = $i;
                $i++;
                while ($i < $length && preg_match('#[0-9.]#', $content[$i])) {
                    $i++;
                }
                $token = substr($content, $start, $i - $start);
                $numbers[] = (float) $token;
                if ($inArray > 0 && $pending !== [] && (float) $token < -180) {
                    $last = count($pending) - 1;
                    if (!str_ends_with($pending[$last], ' ')) {
                        $pending[$last] .= ' ';
                    }
                }
                continue;
            }
            if (ctype_alpha($char) || $char === "'" || $char === '"' || $char === '*') {
                $start = $i;
                $i++;
                while ($i < $length && (ctype_alpha($content[$i]) || in_array($content[$i], ["'", '"', '*'], true))) {
                    $i++;
                }
                $operator = substr($content, $start, $i - $start);

                if ($operator === 'BT') {
                    $inText = true;
                } elseif ($operator === 'ET') {
                    $inText = false;
                    if ($out !== '' && !str_ends_with($out, "\n")) {
                        $out .= "\n";
                    }
                } elseif ($inText) {
                    switch ($operator) {
                        case 'Tj':
                        case 'TJ':
                            $out .= implode('', $pending);
                            break;
                        case "'":
                        case '"':
                            $out .= "\n" . implode('', $pending);
                            break;
                        case 'T*':
                            $out .= "\n";
                            break;
                        case 'Td':
                        case 'TD':
                            if (count($numbers) >= 2 && abs($numbers[count($numbers) - 1]) > 0.5) {
                                $out .= "\n";
                            }
                            break;
                        case 'Tm':
                            if (count($numbers) >= 6) {
                                $y = $numbers[count($numbers) - 1];
                                if ($lastYm !== null && abs($y - $lastYm) > 0.5) {
                                    $out .= "\n";
                                }
                                $lastYm = $y;
                            }
                            break;
                    }
                }

                $pending = [];
                $numbers = [];
                continue;
            }

            $i++;
        }

        return $out;
    }

    /** @return array{0:string,1:int} decoded string and new offset */
    private static function readLiteral(string $content, int $start): array
    {
        $i = $start + 1;
        $depth = 1;
        $raw = '';
        $length = strlen($content);

        while ($i < $length) {
            $char = $content[$i];
            if ($char === '\\') {
                $next = $content[$i + 1] ?? '';
                if ($next === 'n') {
                    $raw .= "\n";
                } elseif ($next === 'r') {
                    $raw .= "\r";
                } elseif ($next === 't') {
                    $raw .= "\t";
                } elseif ($next === 'b') {
                    $raw .= "\x08";
                } elseif ($next === 'f') {
                    $raw .= "\x0C";
                } elseif ($next === "\n" || $next === "\r") {
                    // Line continuation.
                } elseif ($next >= '0' && $next <= '7') {
                    $octal = '';
                    $j = $i + 1;
                    while ($j < $length && strlen($octal) < 3 && $content[$j] >= '0' && $content[$j] <= '7') {
                        $octal .= $content[$j];
                        $j++;
                    }
                    $raw .= chr(octdec($octal) & 0xFF);
                    $i = $j - 2;
                } else {
                    $raw .= $next;
                }
                $i += 2;
                continue;
            }
            if ($char === '(') {
                $depth++;
                $raw .= $char;
                $i++;
                continue;
            }
            if ($char === ')') {
                $depth--;
                if ($depth === 0) {
                    return [self::decodeBytes($raw), $i + 1];
                }
                $raw .= $char;
                $i++;
                continue;
            }
            $raw .= $char;
            $i++;
        }

        return [self::decodeBytes($raw), $i];
    }

    private static function decodeHex(string $hex): string
    {
        if (strlen($hex) % 2 === 1) {
            $hex .= '0';
        }
        return self::decodeBytes((string) hex2bin($hex));
    }

    private static function decodeBytes(string $bytes): string
    {
        if ($bytes === '') {
            return '';
        }
        if (str_starts_with($bytes, "\xFE\xFF")) {
            $converted = @mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16BE');
            return is_string($converted) ? $converted : '';
        }
        $mapped = self::viaUnicodeMap($bytes);
        if ($mapped !== null) {
            return $mapped;
        }
        if (mb_check_encoding($bytes, 'UTF-8')) {
            return $bytes;
        }
        $converted = @mb_convert_encoding($bytes, 'UTF-8', 'Windows-1252');
        return is_string($converted) ? $converted : $bytes;
    }

    /**
     * Decode a string through the document's ToUnicode maps.
     *
     * Identity-H strings are two bytes per glyph, so each map is tried and the
     * one resolving the most codes wins. A string that is mostly unmapped is
     * ordinary single-byte text and is left to the caller.
     */
    private static function viaUnicodeMap(string $bytes): ?string
    {
        if (self::$unicodeMaps === [] || strlen($bytes) < 2) {
            return null;
        }
        $pairs = intdiv(strlen($bytes), 2);
        $best = '';
        $bestScore = 0.0;
        foreach (self::$unicodeMaps as $map) {
            $resolved = 0;
            $out = '';
            for ($i = 0; $i + 1 < strlen($bytes); $i += 2) {
                $code = (ord($bytes[$i]) << 8) | ord($bytes[$i + 1]);
                if (isset($map[$code])) {
                    $out .= $map[$code];
                    $resolved++;
                }
            }
            $score = $pairs > 0 ? $resolved / $pairs : 0.0;
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $out;
            }
        }
        return $bestScore >= 0.85 && trim($best) !== '' ? $best : null;
    }

    /**
     * Parse every ToUnicode CMap in the file.
     * @param list<string> $streams decompressed streams
     * @return list<array<int,string>>
     */
    private static function parseUnicodeMaps(array $streams): array
    {
        $maps = [];
        foreach ($streams as $stream) {
            if (!str_contains($stream, 'beginbfchar') && !str_contains($stream, 'beginbfrange')) {
                continue;
            }
            $map = [];
            if (preg_match_all('/beginbfchar(.*?)endbfchar/s', $stream, $blocks) > 0) {
                foreach ($blocks[1] as $block) {
                    if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $block, $entries, PREG_SET_ORDER) > 0) {
                        foreach ($entries as $entry) {
                            $map[self::codePoint($entry[1])] = self::utf16be($entry[2]);
                        }
                    }
                }
            }
            if (preg_match_all('/beginbfrange(.*?)endbfrange/s', $stream, $blocks) > 0) {
                foreach ($blocks[1] as $block) {
                    if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $block, $entries, PREG_SET_ORDER) > 0) {
                        foreach ($entries as $entry) {
                            $from = self::codePoint($entry[1]);
                            $to = self::codePoint($entry[2]);
                            if ($to < $from || $to - $from > 512) {
                                continue;
                            }
                            $base = self::utf16be($entry[3]);
                            for ($code = $from; $code <= $to; $code++) {
                                $map[$code] = self::shiftText($base, $code - $from);
                            }
                        }
                    }
                    if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*\[(.*?)\]/s', $block, $entries, PREG_SET_ORDER) > 0) {
                        foreach ($entries as $entry) {
                            $from = self::codePoint($entry[1]);
                            if (preg_match_all('/<([0-9A-Fa-f]+)>/', $entry[3], $values) > 0) {
                                foreach ($values[1] as $index => $value) {
                                    $map[$from + $index] = self::utf16be($value);
                                }
                            }
                        }
                    }
                }
            }
            if ($map !== []) {
                $maps[] = $map;
            }
        }
        return $maps;
    }

    private static function codePoint(string $hex): int
    {
        return $hex === '' ? 0 : (int) hexdec($hex);
    }

    private static function utf16be(string $hex): string
    {
        if ($hex === '') {
            return '';
        }
        $bytes = (string) hex2bin(strlen($hex) % 2 === 1 ? '0' . $hex : $hex);
        $converted = @mb_convert_encoding($bytes, 'UTF-8', 'UTF-16BE');
        return is_string($converted) ? $converted : '';
    }

    /** Advance the last code point of a string, as a bfrange destination does. */
    private static function shiftText(string $base, int $offset): string
    {
        if ($base === '') {
            return '';
        }
        $utf32 = mb_convert_encoding($base, 'UTF-32BE', 'UTF-8');
        if (!is_string($utf32) || strlen($utf32) < 4) {
            return $base;
        }
        $last = unpack('N', substr($utf32, -4));
        $shifted = mb_convert_encoding(substr($utf32, 0, -4) . pack('N', (int) ($last[1] ?? 0) + $offset), 'UTF-8', 'UTF-32BE');
        return is_string($shifted) ? $shifted : $base;
    }

    private static function normalise(string $text): string
    {
        $text = str_replace(["\r\n", "\r", "\xC2\xA0"], ["\n", "\n", ' '], $text);
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\n{3,}/u', "\n\n", $text) ?? $text;
        return trim($text);
    }

    private static function cleanLine(string $line): string
    {
        $line = trim($line);
        $line = preg_replace('/\s+/u', ' ', $line) ?? $line;
        return $line;
    }
}
