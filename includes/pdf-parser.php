<?php
class PDFParser {
    public function extractChapters($pdfPath) {
        $chapters = [];
        
        // Try to extract text from PDF
        $text = $this->extractTextFromPDF($pdfPath);
        
        if ($text) {
            // Extract chapters using common patterns
            $patterns = [
                '/^(Chapter\s+\d+[:\-\s]*.*?)$/im',
                '/^(\d+\.\s+.*?)$/im',
                '/^([A-Z][A-Z\s]{10,})$/im',
                '/^(CHAPTER\s+[IVX]+[:\-\s]*.*?)$/im'
            ];
            
            $lines = explode("\n", $text);
            $chapterNumber = 1;
            
            foreach ($lines as $line) {
                $line = trim($line);
                if (strlen($line) < 5 || strlen($line) > 100) continue;
                
                foreach ($patterns as $pattern) {
                    if (preg_match($pattern, $line, $matches)) {
                        $title = trim($matches[1]);
                        if (!$this->isDuplicate($title, $chapters)) {
                            $chapters[] = [
                                'number' => $chapterNumber++,
                                'title' => $title,
                                'content' => $this->extractChapterContent($text, $title)
                            ];
                        }
                        break;
                    }
                }
                
                if (count($chapters) >= 10) break; // Limit to 10 chapters
            }
        }
        
        // If no chapters found, create default structure
        if (empty($chapters)) {
            $chapters = $this->createDefaultChapters();
        }
        
        return $chapters;
    }
    
    private function extractTextFromPDF($pdfPath) {
        // Simple text extraction - in production, use a proper PDF library
        $command = "pdftotext \"$pdfPath\" -";
        $text = shell_exec($command);
        
        if (!$text) {
            // Fallback: read first few pages manually
            $text = $this->simpleTextExtraction($pdfPath);
        }
        
        return $text;
    }
    
    private function simpleTextExtraction($pdfPath) {
        // Basic PDF text extraction without external tools
        $content = file_get_contents($pdfPath);
        if ($content) {
            // Extract readable text patterns
            preg_match_all('/\((.*?)\)/', $content, $matches);
            return implode(' ', $matches[1]);
        }
        return '';
    }
    
    private function extractChapterContent($text, $chapterTitle) {
        $lines = explode("\n", $text);
        $content = '';
        $found = false;
        $lineCount = 0;
        
        foreach ($lines as $line) {
            if (strpos($line, $chapterTitle) !== false) {
                $found = true;
                continue;
            }
            
            if ($found) {
                $content .= $line . "\n";
                $lineCount++;
                
                // Stop at next chapter or after 20 lines
                if ($lineCount > 20 || preg_match('/^(Chapter\s+\d+|CHAPTER\s+[IVX]+|\d+\.\s+)/i', $line)) {
                    break;
                }
            }
        }
        
        return trim($content) ?: 'Chapter content will be available in the PDF viewer.';
    }
    
    private function isDuplicate($title, $chapters) {
        foreach ($chapters as $chapter) {
            if (similar_text(strtolower($title), strtolower($chapter['title'])) > 0.8 * strlen($title)) {
                return true;
            }
        }
        return false;
    }
    
    private function createDefaultChapters() {
        return [
            ['number' => 1, 'title' => 'Introduction', 'content' => 'Course introduction and overview'],
            ['number' => 2, 'title' => 'Getting Started', 'content' => 'Basic concepts and fundamentals'],
            ['number' => 3, 'title' => 'Core Concepts', 'content' => 'Main learning objectives'],
            ['number' => 4, 'title' => 'Advanced Topics', 'content' => 'In-depth exploration'],
            ['number' => 5, 'title' => 'Conclusion', 'content' => 'Summary and next steps']
        ];
    }
}
?>