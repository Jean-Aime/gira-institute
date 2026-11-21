<?php

declare(strict_types=1);

namespace Gira\Services;

use RuntimeException;

/**
 * Facade for server-side document text extraction.
 *
 * Supports PDF and DOCX. Nothing is written to the database here: extraction
 * only produces a reviewable structure that an administrator must confirm.
 */
final class DocumentTextExtractor
{
    public const SUPPORTED = ['pdf', 'docx'];

    /**
     * @return array{
     *   format:string,
     *   blocks:list<array{type:string,level?:int,text:string}>,
     *   warnings:list<string>,
     *   meta:array<string,mixed>
     * }
     */
    public static function extract(string $absolutePath, string $originalName = ''): array
    {
        if (!is_file($absolutePath)) {
            throw new RuntimeException('The uploaded document could not be found on the server.');
        }
        $extension = strtolower(pathinfo($originalName !== '' ? $originalName : $absolutePath, PATHINFO_EXTENSION));
        $size = (int) filesize($absolutePath);

        if ($extension === 'docx') {
            $result = DocxTextExtractor::extract($absolutePath);
            $result['format'] = 'docx';
            $result['meta']['bytes'] = $size;
            return $result;
        }

        if ($extension === 'pdf') {
            $result = PdfTextExtractor::extract($absolutePath);
            $result['format'] = 'pdf';
            $result['meta']['bytes'] = $size;
            return $result;
        }

        if ($extension === 'doc') {
            throw new RuntimeException('Legacy .doc files are not supported. Save the document as .docx or PDF and upload it again.');
        }

        throw new RuntimeException('Only PDF (.pdf) and Word (.docx) documents can be imported.');
    }
}
