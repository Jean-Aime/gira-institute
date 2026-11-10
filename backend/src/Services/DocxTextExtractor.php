<?php

declare(strict_types=1);

namespace Gira\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use RuntimeException;

/**
 * DOCX reader.
 *
 * Headings are taken from the paragraph style chain (Heading 1..6, Title) and
 * from outline levels, so chapter detection follows the author's own structure
 * rather than guesswork. Lists and tables are preserved as text.
 */
final class DocxTextExtractor
{
    /**
     * @return array{
     *   blocks: list<array{type:string,level:int,text:string}>,
     *   warnings: list<string>,
     *   meta: array<string,mixed>
     * }
     */
    public static function extract(string $path): array
    {
        $warnings = [];
        $zip = ZipReader::open($path);
        $documentXml = $zip->read('word/document.xml');
        if ($documentXml === null || trim($documentXml) === '') {
            throw new RuntimeException('The DOCX file has no readable document body.');
        }

        $styleNames = self::styleNames($zip);

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($documentXml, LIBXML_NONET | LIBXML_NOENT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded) {
            throw new RuntimeException('The DOCX document body is not valid XML.');
        }

        $body = $dom->getElementsByTagName('body')->item(0);
        if (!$body instanceof DOMElement) {
            throw new RuntimeException('The DOCX document body is empty.');
        }

        $blocks = [];
        foreach (self::childElements($body) as $node) {
            if ($node->nodeName === 'w:p') {
                $block = self::paragraph($node, $styleNames);
                if ($block !== null) {
                    $blocks[] = $block;
                }
                continue;
            }
            if ($node->nodeName === 'w:tbl') {
                $text = self::table($node);
                if (trim($text) !== '') {
                    $blocks[] = ['type' => 'table', 'level' => 0, 'text' => $text];
                }
                continue;
            }
            // Content controls and tracked containers hold paragraphs too.
            if (in_array($node->nodeName, ['w:sdt', 'w:sdtContent', 'w:customXml'], true)) {
                foreach ($node->getElementsByTagName('w:p') as $inner) {
                    $block = self::paragraph($inner, $styleNames);
                    if ($block !== null) {
                        $blocks[] = $block;
                    }
                }
            }
        }

        if ($blocks === []) {
            throw new RuntimeException('No text was found in the DOCX document.');
        }

        $images = 0;
        foreach ($zip->names() as $name) {
            if (str_starts_with($name, 'word/media/')) {
                $images++;
            }
        }
        if ($images > 0) {
            $warnings[] = $images . ' embedded image(s) were detected. Only text content is imported; add diagrams manually after import.';
        }

        return [
            'blocks' => $blocks,
            'warnings' => $warnings,
            'meta' => [
                'paragraphs' => count($blocks),
                'images' => $images,
                'styles' => count($styleNames),
            ],
        ];
    }

    /** @return array<string,string> style id => style name */
    private static function styleNames(ZipReader $zip): array
    {
        $xml = $zip->read('word/styles.xml');
        if ($xml === null) {
            return [];
        }
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$ok) {
            return [];
        }
        $map = [];
        foreach ($dom->getElementsByTagName('style') as $style) {
            if (!$style instanceof DOMElement) {
                continue;
            }
            $id = (string) $style->getAttribute('w:styleId');
            if ($id === '') {
                continue;
            }
            $nameNode = $style->getElementsByTagName('name')->item(0);
            $map[$id] = $nameNode instanceof DOMElement ? (string) $nameNode->getAttribute('w:val') : $id;
        }
        return $map;
    }

    /** @return array{type:string,level:int,text:string}|null */
    private static function paragraph(DOMElement $paragraph, array $styleNames): ?array
    {
        $text = self::paragraphText($paragraph);
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        $styleId = '';
        $outlineLevel = -1;
        $isList = false;

        $properties = $paragraph->getElementsByTagName('pPr')->item(0);
        if ($properties instanceof DOMElement) {
            foreach (self::childElements($properties) as $child) {
                if ($child->nodeName === 'w:pStyle') {
                    $styleId = (string) $child->getAttribute('w:val');
                } elseif ($child->nodeName === 'w:outlineLvl') {
                    $outlineLevel = (int) $child->getAttribute('w:val');
                } elseif ($child->nodeName === 'w:numPr') {
                    $isList = true;
                }
            }
        }

        $styleName = strtolower($styleNames[$styleId] ?? $styleId);
        $level = 0;
        if (preg_match('/^heading\s*([1-6])$/', $styleName, $match)) {
            $level = (int) $match[1];
        } elseif (str_contains($styleName, 'heading')) {
            $level = 1;
        } elseif ($styleName === 'title' || str_contains($styleName, 'document title')) {
            $level = -1; // document title, not a chapter heading
        } elseif ($outlineLevel >= 0 && $outlineLevel <= 5) {
            $level = $outlineLevel + 1;
        }

        if ($level !== 0) {
            return ['type' => $level === -1 ? 'title' : 'heading', 'level' => max(0, $level), 'text' => $text];
        }
        if ($isList) {
            return ['type' => 'list', 'level' => 0, 'text' => $text];
        }
        return ['type' => 'paragraph', 'level' => 0, 'text' => $text];
    }

    private static function paragraphText(DOMElement $paragraph): string
    {
        $text = '';
        foreach ($paragraph->getElementsByTagName('*') as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }
            if ($node->nodeName === 'w:t') {
                $text .= (string) $node->textContent;
            } elseif ($node->nodeName === 'w:tab') {
                $text .= ' ';
            } elseif ($node->nodeName === 'w:br' || $node->nodeName === 'w:cr') {
                $text .= "\n";
            }
        }
        return $text;
    }

    private static function table(DOMElement $table): string
    {
        $lines = [];
        foreach ($table->getElementsByTagName('tr') as $row) {
            if (!$row instanceof DOMElement) {
                continue;
            }
            $cells = [];
            foreach ($row->getElementsByTagName('tc') as $cell) {
                if (!$cell instanceof DOMElement) {
                    continue;
                }
                $parts = [];
                foreach ($cell->getElementsByTagName('w:p') as $paragraph) {
                    if ($paragraph instanceof DOMElement) {
                        $parts[] = trim(self::paragraphText($paragraph));
                    }
                }
                $cells[] = trim(implode(' ', array_filter($parts, static fn (string $p): bool => $p !== '')));
            }
            if ($cells !== []) {
                $lines[] = implode(' | ', $cells);
            }
        }
        return implode("\n", $lines);
    }

    /** @return list<DOMElement> */
    private static function childElements(DOMNode $node): array
    {
        $elements = [];
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $elements[] = $child;
            }
        }
        return $elements;
    }
}
