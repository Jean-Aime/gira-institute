<?php
class DocumentProcessor {
    private $supportedTypes = ['pdf', 'docx', 'txt'];
    
    public function processDocument($filePath, $fileType) {
        switch (strtolower($fileType)) {
            case 'pdf':
                return $this->processPDF($filePath);
            case 'docx':
                return $this->processDocx($filePath);
            case 'txt':
                return $this->processText($filePath);
            default:
                return $this->getDefaultStructure();
        }
    }
    
    private function processPDF($filePath) {
        $text = $this->extractPDFText($filePath);
        return $this->parseStructure($text);
    }
    
    private function processDocx($filePath) {
        $text = $this->extractDocxText($filePath);
        return $this->parseStructure($text);
    }
    
    private function processText($filePath) {
        $text = file_get_contents($filePath);
        return $this->parseStructure($text);
    }
    
    private function extractPDFText($filePath) {
        // Try pdftotext command
        $text = shell_exec("pdftotext \"$filePath\" -");
        if ($text) return $text;
        
        // Fallback: basic PDF parsing
        $content = file_get_contents($filePath);
        preg_match_all('/\((.*?)\)/', $content, $matches);
        return implode(' ', $matches[1]);
    }
    
    private function extractDocxText($filePath) {
        $zip = new ZipArchive();
        if ($zip->open($filePath) === TRUE) {
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            return strip_tags($xml);
        }
        return '';
    }
    
    private function parseStructure($text) {
        $lines = explode("\n", $text);
        $structure = [];
        $currentChapter = null;
        $chapterNum = 1;
        $subheaderNum = 1;
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || strlen($line) < 3) continue;
            
            if ($this->isChapter($line)) {
                if ($currentChapter) {
                    $structure[] = $currentChapter;
                }
                $currentChapter = [
                    'type' => 'chapter',
                    'number' => $chapterNum++,
                    'title' => $this->cleanTitle($line),
                    'content' => '',
                    'subheaders' => []
                ];
                $subheaderNum = 1;
            } elseif ($this->isSubheader($line) && $currentChapter) {
                $currentChapter['subheaders'][] = [
                    'type' => 'subheader',
                    'number' => $subheaderNum++,
                    'title' => $this->cleanTitle($line),
                    'content' => ''
                ];
            } elseif ($currentChapter) {
                if (!empty($currentChapter['subheaders'])) {
                    $lastIndex = count($currentChapter['subheaders']) - 1;
                    $currentChapter['subheaders'][$lastIndex]['content'] .= $line . "\n";
                } else {
                    $currentChapter['content'] .= $line . "\n";
                }
            }
            
            if ($chapterNum > 20) break; // Limit chapters
        }
        
        if ($currentChapter) {
            $structure[] = $currentChapter;
        }
        
        return empty($structure) ? $this->getDefaultStructure() : $structure;
    }
    
    private function isChapter($line) {
        $patterns = [
            '/^chapter\s+\d+/i',
            '/^\d+\.\s+[A-Z]/i',
            '/^[A-Z][A-Z\s]{8,40}$/i',
            '/^unit\s+\d+/i',
            '/^section\s+\d+/i',
            '/^part\s+\d+/i'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $line)) return true;
        }
        return false;
    }
    
    private function isSubheader($line) {
        $patterns = [
            '/^\d+\.\d+\s+/i',
            '/^[a-z]\)\s+/i',
            '/^[ivx]+\.\s+/i',
            '/^[A-Z][a-z\s]{5,30}$/i'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $line)) return true;
        }
        return false;
    }
    
    private function cleanTitle($title) {
        $title = preg_replace('/^(chapter|unit|section|part)\s+\d+:?\s*/i', '', $title);
        $title = preg_replace('/^\d+\.\d*\s*/', '', $title);
        $title = preg_replace('/^[a-z]\)\s*/', '', $title);
        return ucwords(strtolower(trim($title)));
    }
    
    private function getDefaultStructure() {
        return [
            [
                'type' => 'chapter',
                'number' => 1,
                'title' => 'Introduction',
                'content' => 'Course introduction and overview.',
                'subheaders' => [
                    ['type' => 'subheader', 'number' => 1, 'title' => 'Getting Started', 'content' => 'Basic setup and requirements.'],
                    ['type' => 'subheader', 'number' => 2, 'title' => 'Course Objectives', 'content' => 'What you will learn.']
                ]
            ],
            [
                'type' => 'chapter',
                'number' => 2,
                'title' => 'Main Content',
                'content' => 'Core learning material.',
                'subheaders' => [
                    ['type' => 'subheader', 'number' => 1, 'title' => 'Key Concepts', 'content' => 'Important topics covered.'],
                    ['type' => 'subheader', 'number' => 2, 'title' => 'Practical Examples', 'content' => 'Real-world applications.']
                ]
            ]
        ];
    }
}
?>