<?php
class PDFExtractor {
    public function extractPDFContent($pdfPath) {
        $fullText = $this->getPDFText($pdfPath);
        if (!$fullText) return $this->getDefaultChapters();
        
        $chapters = $this->parseChapters($fullText);
        return empty($chapters) ? $this->getDefaultChapters() : $chapters;
    }
    
    private function getPDFText($pdfPath) {
        // Method 1: Try pdftotext if available
        $text = shell_exec("pdftotext \"$pdfPath\" -");
        if ($text) return $text;
        
        // Method 2: Basic PDF parsing
        $content = file_get_contents($pdfPath);
        if (!$content) return '';
        
        // Extract text between parentheses and brackets
        preg_match_all('/\((.*?)\)/', $content, $matches1);
        preg_match_all('/\[(.*?)\]/', $content, $matches2);
        
        $text = implode(' ', array_merge($matches1[1], $matches2[1]));
        return $this->cleanText($text);
    }
    
    private function parseChapters($text) {
        $lines = explode("\n", $text);
        $chapters = [];
        $currentChapter = null;
        $chapterContent = '';
        $chapterNum = 1;
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;
            
            // Check if line is a chapter header
            if ($this->isChapterHeader($line)) {
                // Save previous chapter
                if ($currentChapter) {
                    $chapters[] = [
                        'number' => $chapterNum - 1,
                        'title' => $currentChapter,
                        'content' => trim($chapterContent)
                    ];
                }
                
                // Start new chapter
                $currentChapter = $this->cleanChapterTitle($line);
                $chapterContent = '';
                $chapterNum++;
                
                if ($chapterNum > 15) break; // Limit chapters
            } else if ($currentChapter) {
                $chapterContent .= $line . "\n";
            }
        }
        
        // Add last chapter
        if ($currentChapter) {
            $chapters[] = [
                'number' => $chapterNum - 1,
                'title' => $currentChapter,
                'content' => trim($chapterContent)
            ];
        }
        
        return $chapters;
    }
    
    private function isChapterHeader($line) {
        $patterns = [
            '/^chapter\s+\d+/i',
            '/^\d+\.\s+[A-Z]/i',
            '/^[A-Z][A-Z\s]{5,30}$/i',
            '/^unit\s+\d+/i',
            '/^section\s+\d+/i'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $line)) return true;
        }
        
        return false;
    }
    
    private function cleanChapterTitle($title) {
        $title = preg_replace('/^(chapter|unit|section)\s+\d+:?\s*/i', '', $title);
        $title = preg_replace('/^\d+\.\s*/', '', $title);
        return ucwords(strtolower(trim($title)));
    }
    
    private function cleanText($text) {
        $text = preg_replace('/[^\x20-\x7E\n]/', '', $text);
        $text = preg_replace('/\s+/', ' ', $text);
        return $text;
    }
    
    private function getDefaultChapters() {
        return [
            ['number' => 1, 'title' => 'Introduction', 'content' => 'Course introduction and overview.'],
            ['number' => 2, 'title' => 'Getting Started', 'content' => 'Basic concepts and fundamentals.'],
            ['number' => 3, 'title' => 'Main Content', 'content' => 'Core learning material.'],
            ['number' => 4, 'title' => 'Advanced Topics', 'content' => 'In-depth exploration of concepts.'],
            ['number' => 5, 'title' => 'Conclusion', 'content' => 'Summary and final thoughts.']
        ];
    }
}
?>