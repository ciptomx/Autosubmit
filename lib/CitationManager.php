<?php
/**
 * Citation Manager - Advanced Citation Management System
 * Handles multiple citation styles and automatic formatting
 */

class CitationManager {
    private $citations = [];
    private $styles = [];
    private $currentStyle = 'apa';
    
    public function __construct() {
        $this->initializeStyles();
    }
    
    /**
     * Initialize citation styles
     */
    private function initializeStyles() {
        $this->styles = [
            'apa' => [
                'name' => 'APA Style',
                'in_text' => '({author}, {year})',
                'bibliography' => '{author} ({year}). {title}. {journal}, {volume}({issue}), {pages}. {doi}',
                'sort_by' => 'author'
            ],
            'ieee' => [
                'name' => 'IEEE Style',
                'in_text' => '[{number}]',
                'bibliography' => '[{number}] {author}, "{title}," {journal}, vol. {volume}, no. {issue}, pp. {pages}, {year}. {doi}',
                'sort_by' => 'order'
            ],
            'mla' => [
                'name' => 'MLA Style',
                'in_text' => '({author} {page})',
                'bibliography' => '{author}. "{title}." {journal}, vol. {volume}, no. {issue}, {year}, pp. {pages}. {doi}',
                'sort_by' => 'author'
            ],
            'chicago' => [
                'name' => 'Chicago Style',
                'in_text' => '({author} {year}, {page})',
                'bibliography' => '{author}. "{title}." {journal} {volume}, no. {issue} ({year}): {pages}. {doi}',
                'sort_by' => 'author'
            ],
            'harvard' => [
                'name' => 'Harvard Style',
                'in_text' => '({author}, {year})',
                'bibliography' => '{author} {year}, \'{title}\', {journal}, vol. {volume}, no. {issue}, pp. {pages}. {doi}',
                'sort_by' => 'author'
            ],
            'vancouver' => [
                'name' => 'Vancouver Style',
                'in_text' => '({number})',
                'bibliography' => '{number}. {author}. {title}. {journal}. {year};{volume}({issue}):{pages}. {doi}',
                'sort_by' => 'order'
            ]
        ];
    }
    
    /**
     * Set citation style
     */
    public function setStyle($style) {
        if (isset($this->styles[$style])) {
            $this->currentStyle = $style;
            return true;
        }
        return false;
    }
    
    /**
     * Get available styles
     */
    public function getAvailableStyles() {
        return array_map(function($style) {
            return $style['name'];
        }, $this->styles);
    }
    
    /**
     * Add citation from structured data
     */
    public function addCitation($data) {
        $citation = $this->normalizeCitation($data);
        $citation['id'] = $this->generateCitationId($citation);
        $this->citations[] = $citation;
        return $citation['id'];
    }
    
    /**
     * Add citation from text
     */
    public function addCitationFromText($text) {
        $parsed = $this->parseCitationText($text);
        return $this->addCitation($parsed);
    }
    
    /**
     * Parse citation from text using various patterns
     */
    private function parseCitationText($text) {
        $citation = [
            'authors' => [],
            'title' => '',
            'journal' => '',
            'year' => '',
            'volume' => '',
            'issue' => '',
            'pages' => '',
            'doi' => '',
            'url' => ''
        ];
        
        // Pattern 1: APA style
        if (preg_match('/^(.+?)\s*\((\d{4})\)\.\s*(.+?)\.\s*(.+?)(?:,\s*(\d+)(?:\((\d+)\))?(?:,\s*(.+?))?)?\.?\s*(.*)$/', $text, $matches)) {
            $citation['authors'] = $this->parseAuthors($matches[1]);
            $citation['year'] = $matches[2];
            $citation['title'] = trim($matches[3]);
            $citation['journal'] = trim($matches[4]);
            if (isset($matches[5])) $citation['volume'] = $matches[5];
            if (isset($matches[6])) $citation['issue'] = $matches[6];
            if (isset($matches[7])) $citation['pages'] = $matches[7];
            if (isset($matches[8])) $citation['doi'] = $this->extractDOI($matches[8]);
        }
        // Pattern 2: IEEE style
        elseif (preg_match('/^(.+?),\s*"(.+?),"?\s*(.+?)(?:,\s*vol\.\s*(\d+))?(?:,\s*no\.\s*(\d+))?(?:,\s*pp\.\s*(.+?))?(?:,\s*(\d{4}))?\.?\s*(.*)$/', $text, $matches)) {
            $citation['authors'] = $this->parseAuthors($matches[1]);
            $citation['title'] = trim($matches[2]);
            $citation['journal'] = trim($matches[3]);
            if (isset($matches[4])) $citation['volume'] = $matches[4];
            if (isset($matches[5])) $citation['issue'] = $matches[5];
            if (isset($matches[6])) $citation['pages'] = $matches[6];
            if (isset($matches[7])) $citation['year'] = $matches[7];
            if (isset($matches[8])) $citation['doi'] = $this->extractDOI($matches[8]);
        }
        // Fallback: try to extract basic information
        else {
            $citation = $this->extractBasicInfo($text);
        }
        
        return $citation;
    }
    
    /**
     * Parse authors from text
     */
    private function parseAuthors($authorText) {
        $authors = [];
        
        // Split by common separators
        $authorList = preg_split('/(?:,\s*(?:and|&)\s*|,\s*|\s+and\s+|\s+&\s+)/', $authorText);
        
        foreach ($authorList as $author) {
            $author = trim($author);
            if (!empty($author)) {
                // Handle "Last, First" format
                if (strpos($author, ',') !== false) {
                    $parts = explode(',', $author, 2);
                    $lastName = trim($parts[0]);
                    $firstName = trim($parts[1]);
                    $authors[] = [
                        'first' => $firstName,
                        'last' => $lastName,
                        'full' => "$firstName $lastName"
                    ];
                } else {
                    // Handle "First Last" format
                    $parts = explode(' ', $author);
                    $lastName = array_pop($parts);
                    $firstName = implode(' ', $parts);
                    $authors[] = [
                        'first' => $firstName,
                        'last' => $lastName,
                        'full' => $author
                    ];
                }
            }
        }
        
        return $authors;
    }
    
    /**
     * Extract DOI from text
     */
    private function extractDOI($text) {
        if (preg_match('/(?:doi:|DOI:|https?:\/\/doi\.org\/|https?:\/\/dx\.doi\.org\/)?([0-9]{2}\.[0-9]{4,}\/[^\s]+)/i', $text, $matches)) {
            return $matches[1];
        }
        return '';
    }
    
    /**
     * Extract basic information from unstructured text
     */
    private function extractBasicInfo($text) {
        $citation = [
            'authors' => [],
            'title' => '',
            'journal' => '',
            'year' => '',
            'volume' => '',
            'issue' => '',
            'pages' => '',
            'doi' => '',
            'url' => ''
        ];
        
        // Extract year
        if (preg_match('/\b(19|20)\d{2}\b/', $text, $matches)) {
            $citation['year'] = $matches[0];
        }
        
        // Extract DOI
        $citation['doi'] = $this->extractDOI($text);
        
        // Extract URL
        if (preg_match('/https?:\/\/[^\s]+/', $text, $matches)) {
            $citation['url'] = $matches[0];
        }
        
        // The rest goes to title (simplified)
        $cleanText = preg_replace('/\b(19|20)\d{2}\b/', '', $text);
        $cleanText = preg_replace('/https?:\/\/[^\s]+/', '', $cleanText);
        $citation['title'] = trim($cleanText);
        
        return $citation;
    }
    
    /**
     * Normalize citation data
     */
    private function normalizeCitation($data) {
        $normalized = [
            'authors' => $data['authors'] ?? [],
            'title' => $data['title'] ?? '',
            'journal' => $data['journal'] ?? '',
            'year' => $data['year'] ?? '',
            'volume' => $data['volume'] ?? '',
            'issue' => $data['issue'] ?? '',
            'pages' => $data['pages'] ?? '',
            'doi' => $data['doi'] ?? '',
            'url' => $data['url'] ?? '',
            'type' => $data['type'] ?? 'journal'
        ];
        
        // Ensure authors is array
        if (is_string($normalized['authors'])) {
            $normalized['authors'] = $this->parseAuthors($normalized['authors']);
        }
        
        return $normalized;
    }
    
    /**
     * Generate unique citation ID
     */
    private function generateCitationId($citation) {
        $authors = is_array($citation['authors']) && !empty($citation['authors']) 
            ? $citation['authors'][0]['last'] ?? 'Unknown'
            : 'Unknown';
        $year = $citation['year'] ?: 'n.d.';
        
        $baseId = strtolower($authors . $year);
        $baseId = preg_replace('/[^a-z0-9]/', '', $baseId);
        
        // Check for duplicates
        $counter = 1;
        $id = $baseId;
        while ($this->citationExists($id)) {
            $id = $baseId . chr(96 + $counter); // a, b, c, etc.
            $counter++;
        }
        
        return $id;
    }
    
    /**
     * Check if citation ID exists
     */
    private function citationExists($id) {
        foreach ($this->citations as $citation) {
            if ($citation['id'] === $id) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * Format in-text citation
     */
    public function formatInText($citationId, $page = '') {
        $citation = $this->getCitation($citationId);
        if (!$citation) return '';
        
        $style = $this->styles[$this->currentStyle];
        $template = $style['in_text'];
        
        $replacements = [
            '{author}' => $this->formatAuthorsForInText($citation['authors']),
            '{year}' => $citation['year'],
            '{page}' => $page,
            '{number}' => $this->getCitationNumber($citationId)
        ];
        
        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }
    
    /**
     * Format bibliography entry
     */
    public function formatBibliography($citationId) {
        $citation = $this->getCitation($citationId);
        if (!$citation) return '';
        
        $style = $this->styles[$this->currentStyle];
        $template = $style['bibliography'];
        
        $replacements = [
            '{author}' => $this->formatAuthorsForBibliography($citation['authors']),
            '{title}' => $citation['title'],
            '{journal}' => $citation['journal'],
            '{year}' => $citation['year'],
            '{volume}' => $citation['volume'],
            '{issue}' => $citation['issue'],
            '{pages}' => $citation['pages'],
            '{doi}' => $citation['doi'] ? "doi: {$citation['doi']}" : '',
            '{url}' => $citation['url'],
            '{number}' => $this->getCitationNumber($citationId)
        ];
        
        $formatted = str_replace(array_keys($replacements), array_values($replacements), $template);
        
        // Clean up empty fields
        $formatted = preg_replace('/,\s*,/', ',', $formatted);
        $formatted = preg_replace('/\.\s*\./', '.', $formatted);
        $formatted = preg_replace('/\s+/', ' ', $formatted);
        $formatted = trim($formatted);
        
        return $formatted;
    }
    
    /**
     * Get citation by ID
     */
    private function getCitation($id) {
        foreach ($this->citations as $citation) {
            if ($citation['id'] === $id) {
                return $citation;
            }
        }
        return null;
    }
    
    /**
     * Get citation number (for numbered styles)
     */
    private function getCitationNumber($id) {
        foreach ($this->citations as $index => $citation) {
            if ($citation['id'] === $id) {
                return $index + 1;
            }
        }
        return 0;
    }
    
    /**
     * Format authors for in-text citation
     */
    private function formatAuthorsForInText($authors) {
        if (empty($authors)) return 'Unknown';
        
        if (count($authors) == 1) {
            return $authors[0]['last'] ?? $authors[0]['full'] ?? 'Unknown';
        } elseif (count($authors) == 2) {
            $first = $authors[0]['last'] ?? $authors[0]['full'] ?? 'Unknown';
            $second = $authors[1]['last'] ?? $authors[1]['full'] ?? 'Unknown';
            return "$first & $second";
        } else {
            $first = $authors[0]['last'] ?? $authors[0]['full'] ?? 'Unknown';
            return "$first et al.";
        }
    }
    
    /**
     * Format authors for bibliography
     */
    private function formatAuthorsForBibliography($authors) {
        if (empty($authors)) return 'Unknown Author';
        
        $formatted = [];
        foreach ($authors as $index => $author) {
            if ($index == 0) {
                // First author: Last, First
                $last = $author['last'] ?? '';
                $first = $author['first'] ?? '';
                $formatted[] = "$last, $first";
            } else {
                // Other authors: First Last
                $formatted[] = $author['full'] ?? 'Unknown';
            }
        }
        
        if (count($formatted) == 1) {
            return $formatted[0];
        } elseif (count($formatted) == 2) {
            return $formatted[0] . ', & ' . $formatted[1];
        } else {
            $last = array_pop($formatted);
            return implode(', ', $formatted) . ', & ' . $last;
        }
    }
    
    /**
     * Get all citations
     */
    public function getAllCitations() {
        return $this->citations;
    }
    
    /**
     * Generate complete bibliography
     */
    public function generateBibliography() {
        $style = $this->styles[$this->currentStyle];
        
        // Sort citations based on style
        $sortedCitations = $this->citations;
        if ($style['sort_by'] === 'author') {
            usort($sortedCitations, function($a, $b) {
                $authorA = !empty($a['authors']) ? $a['authors'][0]['last'] ?? '' : '';
                $authorB = !empty($b['authors']) ? $b['authors'][0]['last'] ?? '' : '';
                return strcasecmp($authorA, $authorB);
            });
        }
        
        $bibliography = [];
        foreach ($sortedCitations as $citation) {
            $bibliography[] = $this->formatBibliography($citation['id']);
        }
        
        return $bibliography;
    }
    
    /**
     * Import citations from file
     */
    public function importFromFile($filePath) {
        if (!file_exists($filePath)) {
            throw new Exception("File not found: $filePath");
        }
        
        $content = file_get_contents($filePath);
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        
        switch ($extension) {
            case 'bib':
                return $this->importFromBibTeX($content);
            case 'ris':
                return $this->importFromRIS($content);
            case 'txt':
                return $this->importFromPlainText($content);
            default:
                throw new Exception("Unsupported file format: $extension");
        }
    }
    
    /**
     * Import from BibTeX format
     */
    private function importFromBibTeX($content) {
        // Simplified BibTeX parser
        $entries = [];
        if (preg_match_all('/@\w+\{[^,]+,([^}]+)\}/s', $content, $matches)) {
            foreach ($matches[1] as $entry) {
                $citation = $this->parseBibTeXEntry($entry);
                if ($citation) {
                    $this->addCitation($citation);
                    $entries[] = $citation;
                }
            }
        }
        return $entries;
    }
    
    /**
     * Parse single BibTeX entry
     */
    private function parseBibTeXEntry($entry) {
        $citation = [];
        
        // Extract fields
        if (preg_match('/author\s*=\s*["{]([^"}]+)["}]/', $entry, $matches)) {
            $citation['authors'] = $matches[1];
        }
        if (preg_match('/title\s*=\s*["{]([^"}]+)["}]/', $entry, $matches)) {
            $citation['title'] = $matches[1];
        }
        if (preg_match('/journal\s*=\s*["{]([^"}]+)["}]/', $entry, $matches)) {
            $citation['journal'] = $matches[1];
        }
        if (preg_match('/year\s*=\s*["{]?(\d{4})["}]?/', $entry, $matches)) {
            $citation['year'] = $matches[1];
        }
        if (preg_match('/volume\s*=\s*["{]?([^"}]+)["}]?/', $entry, $matches)) {
            $citation['volume'] = $matches[1];
        }
        if (preg_match('/pages\s*=\s*["{]([^"}]+)["}]/', $entry, $matches)) {
            $citation['pages'] = $matches[1];
        }
        if (preg_match('/doi\s*=\s*["{]([^"}]+)["}]/', $entry, $matches)) {
            $citation['doi'] = $matches[1];
        }
        
        return !empty($citation) ? $citation : null;
    }
    
    /**
     * Import from plain text
     */
    private function importFromPlainText($content) {
        $lines = explode("\n", $content);
        $entries = [];
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line) && !preg_match('/^\d+\.\s*$/', $line)) {
                $citation = $this->parseCitationText($line);
                if (!empty($citation['title']) || !empty($citation['authors'])) {
                    $this->addCitation($citation);
                    $entries[] = $citation;
                }
            }
        }
        
        return $entries;
    }
    
    /**
     * Export citations to various formats
     */
    public function export($format = 'text') {
        switch ($format) {
            case 'bibtex':
                return $this->exportToBibTeX();
            case 'ris':
                return $this->exportToRIS();
            case 'json':
                return json_encode($this->citations, JSON_PRETTY_PRINT);
            default:
                return $this->exportToText();
        }
    }
    
    /**
     * Export to plain text
     */
    private function exportToText() {
        $bibliography = $this->generateBibliography();
        return implode("\n\n", $bibliography);
    }
    
    /**
     * Export to BibTeX format
     */
    private function exportToBibTeX() {
        $bibtex = '';
        foreach ($this->citations as $citation) {
            $bibtex .= $this->formatBibTeXEntry($citation) . "\n\n";
        }
        return $bibtex;
    }
    
    /**
     * Format single BibTeX entry
     */
    private function formatBibTeXEntry($citation) {
        $entry = "@article{{$citation['id']},\n";
        
        if (!empty($citation['authors'])) {
            $authors = is_array($citation['authors']) 
                ? implode(' and ', array_map(function($a) { return $a['full'] ?? 'Unknown'; }, $citation['authors']))
                : $citation['authors'];
            $entry .= "  author = {{$authors}},\n";
        }
        
        if (!empty($citation['title'])) {
            $entry .= "  title = {{$citation['title']}},\n";
        }
        
        if (!empty($citation['journal'])) {
            $entry .= "  journal = {{$citation['journal']}},\n";
        }
        
        if (!empty($citation['year'])) {
            $entry .= "  year = {{$citation['year']}},\n";
        }
        
        if (!empty($citation['volume'])) {
            $entry .= "  volume = {{$citation['volume']}},\n";
        }
        
        if (!empty($citation['issue'])) {
            $entry .= "  number = {{$citation['issue']}},\n";
        }
        
        if (!empty($citation['pages'])) {
            $entry .= "  pages = {{$citation['pages']}},\n";
        }
        
        if (!empty($citation['doi'])) {
            $entry .= "  doi = {{$citation['doi']}},\n";
        }
        
        $entry = rtrim($entry, ",\n") . "\n}";
        return $entry;
    }
    
    /**
     * Validate DOI format
     */
    public function validateDOI($doi) {
        return preg_match('/^10\.[0-9]{4,}\/[^\s]+$/', $doi);
    }
    
    /**
     * Get citation statistics
     */
    public function getStatistics() {
        $stats = [
            'total_citations' => count($this->citations),
            'by_year' => [],
            'by_journal' => [],
            'with_doi' => 0,
            'citation_types' => []
        ];
        
        foreach ($this->citations as $citation) {
            // Year statistics
            $year = $citation['year'] ?: 'Unknown';
            $stats['by_year'][$year] = ($stats['by_year'][$year] ?? 0) + 1;
            
            // Journal statistics
            $journal = $citation['journal'] ?: 'Unknown';
            $stats['by_journal'][$journal] = ($stats['by_journal'][$journal] ?? 0) + 1;
            
            // DOI statistics
            if (!empty($citation['doi'])) {
                $stats['with_doi']++;
            }
            
            // Type statistics
            $type = $citation['type'] ?? 'journal';
            $stats['citation_types'][$type] = ($stats['citation_types'][$type] ?? 0) + 1;
        }
        
        return $stats;
    }
}

?>