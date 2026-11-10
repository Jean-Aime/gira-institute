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

            $dictStart = max(0, $start - 1200);
            $dictionary = substr($data, $dictStart, $start - $dictStart);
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
        $bytes = (string) hex2bin($hex);
        if (str_starts_with($bytes, "\xFE\xFF")) {
            $converted = @mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16BE');
            return is_string($converted) ? $converted : '';
        }
        return self::decodeBytes($bytes);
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
        if (mb_check_encoding($bytes, 'UTF-8')) {
            return $bytes;
        }
        $converted = @mb_convert_encoding($bytes, 'UTF-8', 'Windows-1252');
        return is_string($converted) ? $converted : $bytes;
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
