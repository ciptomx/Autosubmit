<?php
/**
 * Simple PDF Generator - No External Dependencies
 * Compatible with shared hosting environments
 */

class SimplePdf {
    private $content = [];
    private $pageWidth = 595.28; // A4 width in points
    private $pageHeight = 841.89; // A4 height in points
    private $marginLeft = 50;
    private $marginRight = 50;
    private $marginTop = 50;
    private $marginBottom = 50;
    private $currentY = 0;
    private $fontSize = 12;
    private $lineHeight = 14;
    private $pageNumber = 1;
    private $fonts = [];
    
    public function __construct() {
        $this->currentY = $this->pageHeight - $this->marginTop;
        $this->initializeFonts();
    }
    
    /**
     * Initialize font definitions
     */
    private function initializeFonts() {
        $this->fonts = [
            'Times-Roman' => [
                'name' => 'Times-Roman',
                'type' => 'Type1'
            ],
            'Times-Bold' => [
                'name' => 'Times-Bold',
                'type' => 'Type1'
            ],
            'Times-Italic' => [
                'name' => 'Times-Italic',
                'type' => 'Type1'
            ],
            'Helvetica' => [
                'name' => 'Helvetica',
                'type' => 'Type1'
            ]
        ];
    }
    
    /**
     * Add title to PDF
     */
    public function addTitle($text, $fontSize = 16) {
        $this->addText($text, $fontSize, 'Times-Bold', 'center');
        $this->currentY -= 20;
        return $this;
    }
    
    /**
     * Add heading to PDF
     */
    public function addHeading($text, $level = 1) {
        $fontSize = $level == 1 ? 14 : 12;
        $this->currentY -= 10;
        $this->addText($text, $fontSize, 'Times-Bold', 'left');
        $this->currentY -= 5;
        return $this;
    }
    
    /**
     * Add paragraph to PDF
     */
    public function addParagraph($text, $fontSize = 11, $align = 'justify') {
        $this->addText($text, $fontSize, 'Times-Roman', $align);
        $this->currentY -= 10;
        return $this;
    }
    
    /**
     * Add text with word wrapping
     */
    private function addText($text, $fontSize, $fontName, $align = 'left') {
        $this->fontSize = $fontSize;
        $this->lineHeight = $fontSize + 2;
        
        // Calculate available width
        $availableWidth = $this->pageWidth - $this->marginLeft - $this->marginRight;
        
        // Split text into lines
        $lines = $this->wrapText($text, $availableWidth, $fontSize);
        
        foreach ($lines as $line) {
            // Check if we need a new page
            if ($this->currentY - $this->lineHeight < $this->marginBottom) {
                $this->addPage();
            }
            
            // Calculate X position based on alignment
            $x = $this->calculateXPosition(trim($line), $align, $availableWidth, $fontSize);
            
            // Add text to content
            $this->content[] = [
                'type' => 'text',
                'x' => $x,
                'y' => $this->currentY,
                'text' => trim($line),
                'font' => $fontName,
                'size' => $fontSize
            ];
            
            $this->currentY -= $this->lineHeight;
        }
    }
    
    /**
     * Wrap text to fit within available width
     */
    private function wrapText($text, $availableWidth, $fontSize) {
        $words = explode(' ', $text);
        $lines = [];
        $currentLine = '';
        
        foreach ($words as $word) {
            $testLine = empty($currentLine) ? $word : $currentLine . ' ' . $word;
            $testWidth = $this->getTextWidth($testLine, $fontSize);
            
            if ($testWidth <= $availableWidth) {
                $currentLine = $testLine;
            } else {
                if (!empty($currentLine)) {
                    $lines[] = $currentLine;
                    $currentLine = $word;
                } else {
                    // Word is too long, break it
                    $lines[] = $word;
                }
            }
        }
        
        if (!empty($currentLine)) {
            $lines[] = $currentLine;
        }
        
        return $lines;
    }
    
    /**
     * Calculate text width (approximation)
     */
    private function getTextWidth($text, $fontSize) {
        // Approximate character width (varies by font)
        $avgCharWidth = $fontSize * 0.6;
        return strlen($text) * $avgCharWidth;
    }
    
    /**
     * Calculate X position based on alignment
     */
    private function calculateXPosition($text, $align, $availableWidth, $fontSize) {
        $textWidth = $this->getTextWidth($text, $fontSize);
        
        switch ($align) {
            case 'center':
                return $this->marginLeft + ($availableWidth - $textWidth) / 2;
            case 'right':
                return $this->marginLeft + $availableWidth - $textWidth;
            case 'justify':
                return $this->marginLeft; // Justification would require word spacing adjustment
            default: // left
                return $this->marginLeft;
        }
    }
    
    /**
     * Add new page
     */
    private function addPage() {
        $this->pageNumber++;
        $this->currentY = $this->pageHeight - $this->marginTop;
        
        $this->content[] = [
            'type' => 'page_break',
            'page' => $this->pageNumber
        ];
    }
    
    /**
     * Add page number
     */
    private function addPageNumber($pageNum) {
        $this->content[] = [
            'type' => 'text',
            'x' => $this->pageWidth - $this->marginRight - 30,
            'y' => $this->marginBottom - 20,
            'text' => (string)$pageNum,
            'font' => 'Times-Roman',
            'size' => 10
        ];
    }
    
    /**
     * Generate PDF content
     */
    public function save($filename) {
        $pdf = $this->generatePDF();
        file_put_contents($filename, $pdf);
        return true;
    }
    
    /**
     * Output PDF to browser
     */
    public function output($filename = 'document.pdf') {
        $pdf = $this->generatePDF();
        
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        
        echo $pdf;
    }
    
    /**
     * Generate PDF string
     */
    private function generatePDF() {
        $objects = [];
        $objectCount = 0;
        
        // PDF Header
        $pdf = "%PDF-1.4\n";
        
        // Object 1: Catalog
        $objects[++$objectCount] = $this->getObjectOffset($pdf);
        $pdf .= "$objectCount 0 obj\n";
        $pdf .= "<< /Type /Catalog /Pages 2 0 R >>\n";
        $pdf .= "endobj\n";
        
        // Object 2: Pages
        $objects[++$objectCount] = $this->getObjectOffset($pdf);
        $pdf .= "$objectCount 0 obj\n";
        $pdf .= "<< /Type /Pages /Kids [3 0 R] /Count 1 >>\n";
        $pdf .= "endobj\n";
        
        // Object 3: Page
        $objects[++$objectCount] = $this->getObjectOffset($pdf);
        $pdf .= "$objectCount 0 obj\n";
        $pdf .= "<< /Type /Page /Parent 2 0 R ";
        $pdf .= "/MediaBox [0 0 {$this->pageWidth} {$this->pageHeight}] ";
        $pdf .= "/Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> ";
        $pdf .= "/Contents 6 0 R >>\n";
        $pdf .= "endobj\n";
        
        // Object 4: Font Times-Roman
        $objects[++$objectCount] = $this->getObjectOffset($pdf);
        $pdf .= "$objectCount 0 obj\n";
        $pdf .= "<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman >>\n";
        $pdf .= "endobj\n";
        
        // Object 5: Font Times-Bold
        $objects[++$objectCount] = $this->getObjectOffset($pdf);
        $pdf .= "$objectCount 0 obj\n";
        $pdf .= "<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold >>\n";
        $pdf .= "endobj\n";
        
        // Object 6: Content Stream
        $contentStream = $this->generateContentStream();
        $objects[++$objectCount] = $this->getObjectOffset($pdf);
        $pdf .= "$objectCount 0 obj\n";
        $pdf .= "<< /Length " . strlen($contentStream) . " >>\n";
        $pdf .= "stream\n";
        $pdf .= $contentStream;
        $pdf .= "\nendstream\n";
        $pdf .= "endobj\n";
        
        // Cross-reference table
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n";
        $pdf .= "0 " . ($objectCount + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        
        for ($i = 1; $i <= $objectCount; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $objects[$i]);
        }
        
        // Trailer
        $pdf .= "trailer\n";
        $pdf .= "<< /Size " . ($objectCount + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n";
        $pdf .= "$xrefOffset\n";
        $pdf .= "%%EOF";
        
        return $pdf;
    }
    
    /**
     * Get current PDF offset
     */
    private function getObjectOffset($pdf) {
        return strlen($pdf);
    }
    
    /**
     * Generate content stream
     */
    private function generateContentStream() {
        $stream = "BT\n"; // Begin text
        $currentFont = '';
        $currentSize = 0;
        
        foreach ($this->content as $item) {
            if ($item['type'] === 'text') {
                // Set font if changed
                $fontRef = $this->getFontReference($item['font']);
                if ($currentFont !== $fontRef || $currentSize !== $item['size']) {
                    $stream .= "$fontRef {$item['size']} Tf\n";
                    $currentFont = $fontRef;
                    $currentSize = $item['size'];
                }
                
                // Position and show text
                $stream .= "{$item['x']} {$item['y']} Td\n";
                $stream .= "(" . $this->escapeText($item['text']) . ") Tj\n";
                $stream .= "-{$item['x']} -{$item['y']} Td\n"; // Reset position
            }
        }
        
        $stream .= "ET\n"; // End text
        
        return $stream;
    }
    
    /**
     * Get font reference
     */
    private function getFontReference($fontName) {
        switch ($fontName) {
            case 'Times-Bold':
                return '/F2';
            default:
                return '/F1';
        }
    }
    
    /**
     * Escape text for PDF
     */
    private function escapeText($text) {
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        return $text;
    }
    
    /**
     * Get content as string (for preview)
     */
    public function getContent() {
        $text = '';
        foreach ($this->content as $item) {
            if ($item['type'] === 'text') {
                $text .= $item['text'] . "\n";
            }
        }
        return $text;
    }
}

?>