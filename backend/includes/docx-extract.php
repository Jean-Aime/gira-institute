<?php
/**
 * Word .docx → the same line model the PDF importer uses.
 *
 * Word documents already carry a real outline: every paragraph has a style,
 * and built-in Heading 1–6 styles (or an explicit outline level) say exactly
 * which paragraphs are chapters and which are sections. We keep that level on
 * each line so includes/pdf-chapters.php can skip its text heuristics and use
 * the author's own structure.
 *
 * Only `word/document.xml` is read — headers, footers, comments and footnotes
 * are not course content. Tables are flattened to "cell | cell" lines so their
 * text is not lost.
 */

require_once __DIR__ . '/zip-reader.php';

// `const` is resolved at compile time and cannot live inside a conditional
// block, so the cap is declared before the function_exists guard.
const GIRA_DOCX_MAX_XML_BYTES = 25 * 1024 * 1024;

if (!function_exists('gira_docx_extract')) {

    /**
     * @return array{pages: array, stats: array{paragraphs: int, headings: int, chars: int}}
     * @throws RuntimeException when the file is not a readable .docx
     */
    function gira_docx_extract(string $path): array
    {
        $xml = gira_zip_read_entry($path, 'word/document.xml', GIRA_DOCX_MAX_XML_BYTES);
        if ($xml === null || trim($xml) === '') {
            throw new RuntimeException('This file is not a Word .docx document. Save it as .docx and try again.');
        }

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded   = $dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            throw new RuntimeException('This Word document could not be read.');
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $body = $xpath->query('/w:document/w:body')->item(0);
        if (!$body) {
            throw new RuntimeException('This Word document has no body text.');
        }

        $styles     = gira_docx_style_map($path);
        $pages      = [['lines' => []]];
        $page       = 0;
        $paragraphs = 0;
        $headings   = 0;
        $chars      = 0;

        gira_docx_walk($body, $xpath, $styles, $pages, $page, $paragraphs, $headings, $chars);

        // Never return an empty trailing page.
        $pages = array_values(array_filter($pages, fn($p) => !empty($p['lines'])));
        if (!$pages) {
            $pages = [['lines' => []]];
        }

        return [
            'pages' => $pages,
            'stats' => [
                'paragraphs' => $paragraphs,
                'headings'   => $headings,
                'chars'      => $chars,
            ],
        ];
    }

    /** styleId => ['name' => string, 'outline' => int|null] */
    function gira_docx_style_map(string $path): array
    {
        $xml = gira_zip_read_entry($path, 'word/styles.xml', GIRA_DOCX_MAX_XML_BYTES);
        if ($xml === null) {
            return [];
        }

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded   = $dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            return [];
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $map = [];
        foreach ($xpath->query('//w:style[@w:type="paragraph"]') as $style) {
            $id = gira_docx_attr($style, 'w:styleId');
            if ($id === '') {
                continue;
            }
            $nameNode = $xpath->query('./w:name', $style)->item(0);
            $name     = $nameNode ? gira_docx_attr($nameNode, 'w:val') : '';

            $outline = null;
            $outlineNode = $xpath->query('./w:pPr/w:outlineLvl', $style)->item(0);
            if ($outlineNode) {
                $raw = gira_docx_attr($outlineNode, 'w:val');
                if ($raw !== '' && ctype_digit($raw)) {
                    $outline = (int)$raw;
                }
            }

            $map[$id] = ['name' => $name, 'outline' => $outline];
        }

        return $map;
    }

    /** Read a namespaced attribute such as w:val without depending on prefixes. */
    function gira_docx_attr(DOMElement $element, string $name): string
    {
        $parts = explode(':', $name, 2);
        $local = $parts[1] ?? $parts[0];
        $value = $element->getAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', $local);

        return $value !== '' ? $value : $element->getAttribute($name);
    }

    function gira_docx_walk(
        DOMNode $node,
        DOMXPath $xpath,
        array $styles,
        array &$pages,
        int &$page,
        int &$paragraphs,
        int &$headings,
        int &$chars
    ): void {
        foreach ($node->childNodes as $child) {
            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            switch ($child->localName) {
                case 'p':
                    gira_docx_paragraph($child, $xpath, $styles, $pages, $page, $paragraphs, $headings, $chars);
                    break;
                case 'tbl':
                    gira_docx_table($child, $xpath, $pages, $page, $chars);
                    break;
                case 'sdt':
                    $content = $xpath->query('./w:sdtContent', $child)->item(0);
                    if ($content) {
                        gira_docx_walk($content, $xpath, $styles, $pages, $page, $paragraphs, $headings, $chars);
                    }
                    break;
            }
        }
    }

    function gira_docx_paragraph(
        DOMElement $paragraph,
        DOMXPath $xpath,
        array $styles,
        array &$pages,
        int &$page,
        int &$paragraphs,
        int &$headings,
        int &$chars
    ): void {
        // <w:pStyle w:val="Heading1"/> references a style by w:val; w:styleId
        // is only used on the style *definition* in styles.xml.
        $styleNode = $xpath->query('./w:pPr/w:pStyle', $paragraph)->item(0);
        $styleId   = $styleNode ? gira_docx_attr($styleNode, 'w:val') : '';
        $styleName = strtolower($styles[$styleId]['name'] ?? $styleId);

        // Table-of-contents paragraphs repeat the headings we are about to read.
        if ($styleId !== '' && (
            str_starts_with(strtoupper($styleId), 'TOC')
            || str_contains($styleName, 'table of contents')
            || preg_match('/^toc\s*\d+$/i', $styleName)
        )) {
            return;
        }

        $outlineNode = $xpath->query('./w:pPr/w:outlineLvl', $paragraph)->item(0);
        $outline     = null;
        if ($outlineNode) {
            $raw = gira_docx_attr($outlineNode, 'w:val');
            if ($raw !== '' && ctype_digit($raw)) {
                $outline = (int)$raw;
            }
        }

        $text = trim(gira_docx_text($paragraph));
        if ($text === '') {
            return;
        }

        $paragraphs++;
        $level = gira_docx_heading_level($styleId, $styles, $outline);
        if ($level > 0) {
            $headings++;
        }

        $lines = preg_split('/\n/u', $text) ?: [$text];
        foreach ($lines as $index => $line) {
            $line = gira_docx_normalise($line);
            if ($line === '') {
                continue;
            }
            $chars += mb_strlen($line);
            $pages[$page]['lines'][] = [
                'text'  => mb_substr($line, 0, 2000),
                'gap'   => $index === 0,
                'level' => $level,
            ];
        }

        // Word records rendered page breaks as empty markers. The importer only
        // uses pages to spot running headers, but keeping them right helps.
        if ($xpath->query('.//w:lastRenderedPageBreak', $paragraph)->length > 0
            || $xpath->query('.//w:br[@w:type="page"]', $paragraph)->length > 0) {
            $page++;
            if (!isset($pages[$page])) {
                $pages[$page] = ['lines' => []];
            }
        }
    }

    function gira_docx_table(
        DOMElement $table,
        DOMXPath $xpath,
        array &$pages,
        int &$page,
        int &$chars
    ): void {
        foreach ($xpath->query('./w:tr', $table) as $row) {
            $cells = [];
            foreach ($xpath->query('./w:tc', $row) as $cell) {
                $text = '';
                foreach ($xpath->query('.//w:p', $cell) as $paragraph) {
                    $part = gira_docx_normalise(gira_docx_text($paragraph));
                    if ($part !== '') {
                        $text .= ($text === '' ? '' : ' ') . $part;
                    }
                }
                if ($text !== '') {
                    $cells[] = $text;
                }
            }

            if (!$cells) {
                continue;
            }

            $line = mb_substr(implode(' | ', $cells), 0, 2000);
            $chars += mb_strlen($line);
            $pages[$page]['lines'][] = ['text' => $line, 'gap' => true, 'level' => 0];
        }
    }

    /** Heading level 1–6, or 0 for body text. */
    function gira_docx_heading_level(string $styleId, array $styles, ?int $directOutline): int
    {
        if ($directOutline !== null) {
            return min(6, max(1, $directOutline + 1));
        }

        $definition = $styles[$styleId] ?? null;
        if ($definition && $definition['outline'] !== null) {
            return min(6, max(1, (int)$definition['outline'] + 1));
        }

        $labels = array_filter([
            $definition['name'] ?? '',
            $styleId,
        ]);

        foreach ($labels as $label) {
            if (preg_match('/(?:heading|titre|titel|título|titulo|überschrift|koptekst|rubrik)\s*([1-6])\b/iu', $label, $m)) {
                return (int)$m[1];
            }
        }

        return 0;
    }

    /** Collect the visible text of a paragraph or table cell, in order. */
    function gira_docx_text(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return (string)$node->nodeValue;
        }
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return '';
        }

        switch ($node->localName) {
            case 't':
                return (string)$node->textContent;
            case 'tab':
                return ' ';
            case 'br':
            case 'cr':
                return "\n";
            case 'del':
            case 'delText':
            case 'instrText':
            case 'pPr':
            case 'rPr':
            case 'sectPr':
                return '';
        }

        $text = '';
        foreach ($node->childNodes as $child) {
            $text .= gira_docx_text($child);
        }

        return $text;
    }

    function gira_docx_normalise(string $text): string
    {
        $text = str_replace(["\xC2\xA0", "\xE2\x80\x8B", "\xEF\xBB\xBF"], ' ', $text);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? $text;
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;

        return trim($text);
    }
}
