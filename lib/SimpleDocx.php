<?php
/**
 * Simple DOCX Generator - No External Dependencies
 * Compatible with shared hosting environments
 */

class SimpleDocx {
    private $content = '';
    private $styles = [];
    private $footnotes = [];
    private $citations = [];
    private $footnotesContent = '';
    private $currentFootnoteId = 1;
    
    public function __construct() {
        $this->initializeStyles();
    }
    
    /**
     * Initialize default styles
     */
    private function initializeStyles() {
        $this->styles = [
            'title' => [
                'size' => '16',
                'bold' => true,
                'align' => 'center'
            ],
            'heading1' => [
                'size' => '14',
                'bold' => true,
                'align' => 'left'
            ],
            'heading2' => [
                'size' => '12',
                'bold' => true,
                'align' => 'left'
            ],
            'normal' => [
                'size' => '11',
                'bold' => false,
                'align' => 'justify'
            ],
            'abstract' => [
                'size' => '10',
                'bold' => false,
                'align' => 'justify',
                'italic' => true
            ],
            'citation' => [
                'size' => '9',
                'bold' => false,
                'align' => 'left'
            ]
        ];
    }
    
    /**
     * Add title to document
     */
    public function addTitle($text) {
        $this->content .= $this->createParagraph($text, 'title');
        return $this;
    }
    
    /**
     * Add heading to document
     */
    public function addHeading($text, $level = 1) {
        $style = $level == 1 ? 'heading1' : 'heading2';
        $this->content .= $this->createParagraph($text, $style);
        return $this;
    }
    
    /**
     * Add paragraph to document
     */
    public function addParagraph($text, $style = 'normal') {
        $this->content .= $this->createParagraph($text, $style);
        return $this;
    }
    
    /**
     * Add abstract section
     */
    public function addAbstract($text) {
        $this->addHeading('ABSTRAK', 2);
        $this->content .= $this->createParagraph($text, 'abstract');
        return $this;
    }
    
    /**
     * Add keywords section
     */
    public function addKeywords($keywords) {
        $this->addParagraph('Kata Kunci: ' . $keywords, 'normal');
        return $this;
    }
    
    /**
     * Add citation and return citation mark
     */
    public function addCitation($citation) {
        $citationId = count($this->citations) + 1;
        $this->citations[] = [
            'id' => $citationId,
            'text' => $citation
        ];
        return "[$citationId]";
    }
    
    /**
     * Add footnote and return footnote mark
     */
    public function addFootnote($text) {
        $footnoteId = $this->currentFootnoteId++;
        $this->footnotes[] = [
            'id' => $footnoteId,
            'text' => $text
        ];
        return "<w:r><w:rPr><w:vertAlign w:val=\"superscript\"/></w:rPr><w:t>$footnoteId</w:t></w:r>";
    }
    
    /**
     * Add bibliography section
     */
    public function addBibliography() {
        if (empty($this->citations)) {
            return $this;
        }
        
        $this->addHeading('DAFTAR PUSTAKA', 1);
        
        foreach ($this->citations as $citation) {
            $this->content .= $this->createParagraph(
                "[{$citation['id']}] {$citation['text']}", 
                'citation'
            );
        }
        
        return $this;
    }
    
    /**
     * Create formatted paragraph XML
     */
    private function createParagraph($text, $styleName) {
        $style = $this->styles[$styleName] ?? $this->styles['normal'];
        
        $alignment = $this->getAlignmentXML($style['align']);
        $runProperties = $this->getRunPropertiesXML($style);
        
        // Handle citations in text
        $text = $this->processCitationsInText($text);
        
        // Escape XML characters
        $text = htmlspecialchars($text, ENT_XML1, 'UTF-8');
        
        return "<w:p>
            <w:pPr>$alignment</w:pPr>
            <w:r>
                <w:rPr>$runProperties</w:rPr>
                <w:t xml:space=\"preserve\">$text</w:t>
            </w:r>
        </w:p>";
    }
    
    /**
     * Process citations in text
     */
    private function processCitationsInText($text) {
        // Look for citation patterns like (Author, Year) and replace with numbered citations
        $text = preg_replace_callback('/\(([^)]+,\s*\d{4})\)/', function($matches) {
            return $this->addCitation($matches[1]);
        }, $text);
        
        return $text;
    }
    
    /**
     * Get alignment XML
     */
    private function getAlignmentXML($align) {
        $alignments = [
            'left' => 'left',
            'center' => 'center',
            'right' => 'right',
            'justify' => 'both'
        ];
        
        $xmlAlign = $alignments[$align] ?? 'left';
        return "<w:jc w:val=\"$xmlAlign\"/>";
    }
    
    /**
     * Get run properties XML
     */
    private function getRunPropertiesXML($style) {
        $xml = "<w:sz w:val=\"{$style['size']}\"/><w:szCs w:val=\"{$style['size']}\"/>";
        
        if ($style['bold']) {
            $xml .= "<w:b/><w:bCs/>";
        }
        
        if (isset($style['italic']) && $style['italic']) {
            $xml .= "<w:i/><w:iCs/>";
        }
        
        return $xml;
    }
    
    /**
     * Generate complete DOCX file
     */
    public function save($filename) {
        // Create temporary directory
        $tempDir = sys_get_temp_dir() . '/docx_' . uniqid();
        if (!mkdir($tempDir)) {
            throw new Exception('Cannot create temporary directory');
        }
        
        try {
            $this->createDocxStructure($tempDir);
            $this->createZipFile($tempDir, $filename);
            $this->cleanupDirectory($tempDir);
            return true;
        } catch (Exception $e) {
            $this->cleanupDirectory($tempDir);
            throw $e;
        }
    }
    
    /**
     * Create DOCX directory structure and files
     */
    private function createDocxStructure($tempDir) {
        // Create directories
        mkdir($tempDir . '/word');
        mkdir($tempDir . '/_rels');
        mkdir($tempDir . '/word/_rels');
        
        // Create [Content_Types].xml
        $contentTypes = $this->getContentTypesXML();
        file_put_contents($tempDir . '/[Content_Types].xml', $contentTypes);
        
        // Create _rels/.rels
        $rels = $this->getMainRelsXML();
        file_put_contents($tempDir . '/_rels/.rels', $rels);
        
        // Create word/_rels/document.xml.rels
        $docRels = $this->getDocumentRelsXML();
        file_put_contents($tempDir . '/word/_rels/document.xml.rels', $docRels);
        
        // Create word/document.xml
        $document = $this->getDocumentXML();
        file_put_contents($tempDir . '/word/document.xml', $document);
        
        // Create word/styles.xml
        $styles = $this->getStylesXML();
        file_put_contents($tempDir . '/word/styles.xml', $styles);
    }
    
    /**
     * Get Content Types XML
     */
    private function getContentTypesXML() {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
    <Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>
</Types>';
    }
    
    /**
     * Get main relationships XML
     */
    private function getMainRelsXML() {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>';
    }
    
    /**
     * Get document relationships XML
     */
    private function getDocumentRelsXML() {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>';
    }
    
    /**
     * Get document XML
     */
    private function getDocumentXML() {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
    <w:body>
        ' . $this->content . '
        <w:sectPr>
            <w:pgSz w:w="12240" w:h="15840"/>
            <w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="720" w:footer="720" w:gutter="0"/>
            <w:cols w:space="720"/>
        </w:sectPr>
    </w:body>
</w:document>';
    }
    
    /**
     * Get styles XML
     */
    private function getStylesXML() {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
    <w:docDefaults>
        <w:rPrDefault>
            <w:rPr>
                <w:rFonts w:ascii="Times New Roman" w:eastAsia="Times New Roman" w:hAnsi="Times New Roman" w:cs="Times New Roman"/>
                <w:sz w:val="22"/>
                <w:szCs w:val="22"/>
                <w:lang w:val="id-ID" w:eastAsia="en-US" w:bidi="ar-SA"/>
            </w:rPr>
        </w:rPrDefault>
    </w:docDefaults>
</w:styles>';
    }
    
    /**
     * Create ZIP file
     */
    private function createZipFile($source, $destination) {
        if (!extension_loaded('zip')) {
            throw new Exception('ZIP extension not available');
        }
        
        $zip = new ZipArchive();
        if ($zip->open($destination, ZipArchive::CREATE) !== TRUE) {
            throw new Exception('Cannot create ZIP file');
        }
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source),
            RecursiveIteratorIterator::SELF_FIRST
        );
        
        foreach ($iterator as $file) {
            if ($file->isDir()) {
                $relativePath = str_replace($source . DIRECTORY_SEPARATOR, '', $file . DIRECTORY_SEPARATOR);
                if ($relativePath !== './') {
                    $zip->addEmptyDir(rtrim($relativePath, '/'));
                }
            } elseif ($file->isFile()) {
                $relativePath = str_replace($source . DIRECTORY_SEPARATOR, '', $file);
                $zip->addFile($file, $relativePath);
            }
        }
        
        $zip->close();
    }
    
    /**
     * Clean up directory
     */
    private function cleanupDirectory($dir) {
        if (!is_dir($dir)) return;
        
        $files = array_diff(scandir($dir), array('.', '..'));
        foreach ($files as $file) {
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            is_dir($path) ? $this->cleanupDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
    
    /**
     * Get content as string (for preview)
     */
    public function getContent() {
        return strip_tags($this->content);
    }
}

?>