<?php
/**
 * Article Templates System
 * Provides various journal article templates and formatting styles
 */

class ArticleTemplates {
    private $templates = [];
    
    public function __construct() {
        $this->initializeTemplates();
    }
    
    /**
     * Initialize all available templates
     */
    private function initializeTemplates() {
        $this->templates = [
            'ieee' => [
                'name' => 'IEEE Format',
                'description' => 'Institute of Electrical and Electronics Engineers format',
                'structure' => $this->getIEEEStructure(),
                'citation_style' => 'ieee',
                'formatting' => $this->getIEEEFormatting()
            ],
            'apa' => [
                'name' => 'APA Format',
                'description' => 'American Psychological Association format',
                'structure' => $this->getAPAStructure(),
                'citation_style' => 'apa',
                'formatting' => $this->getAPAFormatting()
            ],
            'elsevier' => [
                'name' => 'Elsevier Format',
                'description' => 'Elsevier journal format',
                'structure' => $this->getElsevierStructure(),
                'citation_style' => 'elsevier',
                'formatting' => $this->getElsevierFormatting()
            ],
            'springer' => [
                'name' => 'Springer Format',
                'description' => 'Springer journal format',
                'structure' => $this->getSpringerStructure(),
                'citation_style' => 'springer',
                'formatting' => $this->getSpringerFormatting()
            ],
            'acm' => [
                'name' => 'ACM Format',
                'description' => 'Association for Computing Machinery format',
                'structure' => $this->getACMStructure(),
                'citation_style' => 'acm',
                'formatting' => $this->getACMFormatting()
            ],
            'nature' => [
                'name' => 'Nature Format',
                'description' => 'Nature journal format',
                'structure' => $this->getNatureStructure(),
                'citation_style' => 'nature',
                'formatting' => $this->getNatureFormatting()
            ],
            'indonesian_standard' => [
                'name' => 'Format Jurnal Indonesia',
                'description' => 'Format standar jurnal ilmiah Indonesia',
                'structure' => $this->getIndonesianStructure(),
                'citation_style' => 'indonesian',
                'formatting' => $this->getIndonesianFormatting()
            ]
        ];
    }
    
    /**
     * Get all available templates
     */
    public function getAllTemplates() {
        return array_map(function($template) {
            return [
                'name' => $template['name'],
                'description' => $template['description'],
                'citation_style' => $template['citation_style']
            ];
        }, $this->templates);
    }
    
    /**
     * Get specific template
     */
    public function getTemplate($templateId) {
        return $this->templates[$templateId] ?? null;
    }
    
    /**
     * Generate article using template
     */
    public function generateArticle($templateId, $data) {
        $template = $this->getTemplate($templateId);
        if (!$template) {
            throw new Exception("Template not found: $templateId");
        }
        
        $article = '';
        $structure = $template['structure'];
        
        foreach ($structure as $section) {
            $article .= $this->generateSection($section, $data, $template);
        }
        
        return $article;
    }
    
    /**
     * Generate individual section
     */
    private function generateSection($section, $data, $template) {
        $content = '';
        
        switch ($section['type']) {
            case 'title':
                $content = $this->formatTitle($data['title'] ?? '', $template);
                break;
            case 'authors':
                $content = $this->formatAuthors($data['authors'] ?? '', $template);
                break;
            case 'abstract':
                $content = $this->formatAbstract($data['abstract'] ?? '', $template);
                break;
            case 'keywords':
                $content = $this->formatKeywords($data['keywords'] ?? '', $template);
                break;
            case 'introduction':
                $content = $this->formatSection('PENDAHULUAN', $section['content'] ?? '', $template);
                break;
            case 'literature_review':
                $content = $this->formatSection('TINJAUAN PUSTAKA', $section['content'] ?? '', $template);
                break;
            case 'methodology':
                $content = $this->formatSection('METODOLOGI', $section['content'] ?? '', $template);
                break;
            case 'results':
                $content = $this->formatSection('HASIL DAN PEMBAHASAN', $section['content'] ?? '', $template);
                break;
            case 'conclusion':
                $content = $this->formatSection('KESIMPULAN', $section['content'] ?? '', $template);
                break;
            case 'references':
                $content = $this->formatReferences($data['references'] ?? [], $template);
                break;
        }
        
        return $content . "\n\n";
    }
    
    /**
     * Format title according to template
     */
    private function formatTitle($title, $template) {
        $formatting = $template['formatting'];
        return $formatting['title_prefix'] . $title . $formatting['title_suffix'];
    }
    
    /**
     * Format authors according to template
     */
    private function formatAuthors($authors, $template) {
        if (empty($authors)) return '';
        
        $formatting = $template['formatting'];
        return $formatting['authors_prefix'] . $authors . $formatting['authors_suffix'];
    }
    
    /**
     * Format abstract according to template
     */
    private function formatAbstract($abstract, $template) {
        if (empty($abstract)) return '';
        
        $formatting = $template['formatting'];
        return $formatting['abstract_title'] . "\n" . $abstract;
    }
    
    /**
     * Format keywords according to template
     */
    private function formatKeywords($keywords, $template) {
        if (empty($keywords)) return '';
        
        $formatting = $template['formatting'];
        return $formatting['keywords_title'] . $keywords;
    }
    
    /**
     * Format section according to template
     */
    private function formatSection($title, $content, $template) {
        $formatting = $template['formatting'];
        return $formatting['section_title_prefix'] . $title . $formatting['section_title_suffix'] . "\n" . $content;
    }
    
    /**
     * Format references according to template
     */
    private function formatReferences($references, $template) {
        if (empty($references)) return '';
        
        $formatting = $template['formatting'];
        $content = $formatting['references_title'] . "\n";
        
        foreach ($references as $index => $reference) {
            $content .= $this->formatSingleReference($reference, $index + 1, $template['citation_style']);
        }
        
        return $content;
    }
    
    /**
     * Format single reference based on citation style
     */
    private function formatSingleReference($reference, $number, $style) {
        switch ($style) {
            case 'ieee':
                return "[$number] " . $this->formatIEEEReference($reference) . "\n";
            case 'apa':
                return $this->formatAPAReference($reference) . "\n";
            case 'nature':
                return "$number. " . $this->formatNatureReference($reference) . "\n";
            default:
                return "[$number] " . $this->formatDefaultReference($reference) . "\n";
        }
    }
    
    // ===== IEEE Template =====
    private function getIEEEStructure() {
        return [
            ['type' => 'title'],
            ['type' => 'authors'],
            ['type' => 'abstract'],
            ['type' => 'keywords'],
            ['type' => 'introduction'],
            ['type' => 'literature_review'],
            ['type' => 'methodology'],
            ['type' => 'results'],
            ['type' => 'conclusion'],
            ['type' => 'references']
        ];
    }
    
    private function getIEEEFormatting() {
        return [
            'title_prefix' => '',
            'title_suffix' => '',
            'authors_prefix' => '',
            'authors_suffix' => '',
            'abstract_title' => 'Abstract—',
            'keywords_title' => 'Index Terms—',
            'section_title_prefix' => '',
            'section_title_suffix' => '',
            'references_title' => 'REFERENCES'
        ];
    }
    
    private function formatIEEEReference($ref) {
        if (is_string($ref)) return $ref;
        
        $authors = is_array($ref['authors']) ? implode(', ', $ref['authors']) : $ref['authors'];
        $title = '"' . $ref['title'] . ',"';
        $journal = $ref['journal'] ?? '';
        $year = $ref['year'] ?? '';
        
        return "$authors, $title $journal, $year.";
    }
    
    // ===== APA Template =====
    private function getAPAStructure() {
        return [
            ['type' => 'title'],
            ['type' => 'authors'],
            ['type' => 'abstract'],
            ['type' => 'keywords'],
            ['type' => 'introduction'],
            ['type' => 'literature_review'],
            ['type' => 'methodology'],
            ['type' => 'results'],
            ['type' => 'conclusion'],
            ['type' => 'references']
        ];
    }
    
    private function getAPAFormatting() {
        return [
            'title_prefix' => '',
            'title_suffix' => '',
            'authors_prefix' => '',
            'authors_suffix' => '',
            'abstract_title' => 'Abstract',
            'keywords_title' => 'Keywords: ',
            'section_title_prefix' => '',
            'section_title_suffix' => '',
            'references_title' => 'References'
        ];
    }
    
    private function formatAPAReference($ref) {
        if (is_string($ref)) return $ref;
        
        $authors = is_array($ref['authors']) ? implode(', ', $ref['authors']) : $ref['authors'];
        $year = isset($ref['year']) ? "({$ref['year']})" : '';
        $title = $ref['title'] ?? '';
        $journal = $ref['journal'] ?? '';
        
        return "$authors $year. $title. $journal.";
    }
    
    // ===== Elsevier Template =====
    private function getElsevierStructure() {
        return [
            ['type' => 'title'],
            ['type' => 'authors'],
            ['type' => 'abstract'],
            ['type' => 'keywords'],
            ['type' => 'introduction'],
            ['type' => 'literature_review'],
            ['type' => 'methodology'],
            ['type' => 'results'],
            ['type' => 'conclusion'],
            ['type' => 'references']
        ];
    }
    
    private function getElsevierFormatting() {
        return [
            'title_prefix' => '',
            'title_suffix' => '',
            'authors_prefix' => '',
            'authors_suffix' => '',
            'abstract_title' => 'Abstract',
            'keywords_title' => 'Keywords: ',
            'section_title_prefix' => '',
            'section_title_suffix' => '',
            'references_title' => 'References'
        ];
    }
    
    // ===== Springer Template =====
    private function getSpringerStructure() {
        return [
            ['type' => 'title'],
            ['type' => 'authors'],
            ['type' => 'abstract'],
            ['type' => 'keywords'],
            ['type' => 'introduction'],
            ['type' => 'literature_review'],
            ['type' => 'methodology'],
            ['type' => 'results'],
            ['type' => 'conclusion'],
            ['type' => 'references']
        ];
    }
    
    private function getSpringerFormatting() {
        return [
            'title_prefix' => '',
            'title_suffix' => '',
            'authors_prefix' => '',
            'authors_suffix' => '',
            'abstract_title' => 'Abstract',
            'keywords_title' => 'Keywords: ',
            'section_title_prefix' => '',
            'section_title_suffix' => '',
            'references_title' => 'References'
        ];
    }
    
    // ===== ACM Template =====
    private function getACMStructure() {
        return [
            ['type' => 'title'],
            ['type' => 'authors'],
            ['type' => 'abstract'],
            ['type' => 'keywords'],
            ['type' => 'introduction'],
            ['type' => 'literature_review'],
            ['type' => 'methodology'],
            ['type' => 'results'],
            ['type' => 'conclusion'],
            ['type' => 'references']
        ];
    }
    
    private function getACMFormatting() {
        return [
            'title_prefix' => '',
            'title_suffix' => '',
            'authors_prefix' => '',
            'authors_suffix' => '',
            'abstract_title' => 'ABSTRACT',
            'keywords_title' => 'Keywords: ',
            'section_title_prefix' => '',
            'section_title_suffix' => '',
            'references_title' => 'REFERENCES'
        ];
    }
    
    // ===== Nature Template =====
    private function getNatureStructure() {
        return [
            ['type' => 'title'],
            ['type' => 'authors'],
            ['type' => 'abstract'],
            ['type' => 'introduction'],
            ['type' => 'results'],
            ['type' => 'methodology'],
            ['type' => 'conclusion'],
            ['type' => 'references']
        ];
    }
    
    private function getNatureFormatting() {
        return [
            'title_prefix' => '',
            'title_suffix' => '',
            'authors_prefix' => '',
            'authors_suffix' => '',
            'abstract_title' => '',
            'keywords_title' => '',
            'section_title_prefix' => '',
            'section_title_suffix' => '',
            'references_title' => 'References'
        ];
    }
    
    private function formatNatureReference($ref) {
        if (is_string($ref)) return $ref;
        
        $authors = is_array($ref['authors']) ? implode(', ', $ref['authors']) : $ref['authors'];
        $title = $ref['title'] ?? '';
        $journal = $ref['journal'] ?? '';
        $year = $ref['year'] ?? '';
        
        return "$authors. $title. $journal ($year).";
    }
    
    // ===== Indonesian Standard Template =====
    private function getIndonesianStructure() {
        return [
            ['type' => 'title'],
            ['type' => 'authors'],
            ['type' => 'abstract'],
            ['type' => 'keywords'],
            ['type' => 'introduction'],
            ['type' => 'literature_review'],
            ['type' => 'methodology'],
            ['type' => 'results'],
            ['type' => 'conclusion'],
            ['type' => 'references']
        ];
    }
    
    private function getIndonesianFormatting() {
        return [
            'title_prefix' => '',
            'title_suffix' => '',
            'authors_prefix' => '',
            'authors_suffix' => '',
            'abstract_title' => 'ABSTRAK',
            'keywords_title' => 'Kata Kunci: ',
            'section_title_prefix' => '',
            'section_title_suffix' => '',
            'references_title' => 'DAFTAR PUSTAKA'
        ];
    }
    
    // ===== Default Reference Formatting =====
    private function formatDefaultReference($ref) {
        if (is_string($ref)) return $ref;
        
        $authors = is_array($ref['authors']) ? implode(', ', $ref['authors']) : ($ref['authors'] ?? 'Unknown Author');
        $year = isset($ref['year']) ? "({$ref['year']})" : '';
        $title = $ref['title'] ?? 'Unknown Title';
        $journal = $ref['journal'] ?? '';
        
        return "$authors $year. $title. $journal.";
    }
    
    /**
     * Get template-specific prompt modifications
     */
    public function getTemplatePrompt($templateId, $basePrompt) {
        $template = $this->getTemplate($templateId);
        if (!$template) return $basePrompt;
        
        $modifications = '';
        
        switch ($templateId) {
            case 'ieee':
                $modifications = "\n\nFORMAT KHUSUS IEEE:\n";
                $modifications .= "- Gunakan format referensi IEEE dengan nomor [1], [2], dst\n";
                $modifications .= "- Abstract dimulai dengan 'Abstract—'\n";
                $modifications .= "- Gunakan 'Index Terms—' untuk kata kunci\n";
                $modifications .= "- Hindari penggunaan kata 'I', 'we', 'our' (gunakan passive voice)\n";
                break;
                
            case 'apa':
                $modifications = "\n\nFORMAT KHUSUS APA:\n";
                $modifications .= "- Gunakan format referensi APA (Author, Year)\n";
                $modifications .= "- Gunakan past tense untuk mendeskripsikan penelitian\n";
                $modifications .= "- Sertakan DOI jika tersedia\n";
                break;
                
            case 'nature':
                $modifications = "\n\nFORMAT KHUSUS NATURE:\n";
                $modifications .= "- Artikel harus singkat dan padat\n";
                $modifications .= "- Fokus pada hasil dan implikasi\n";
                $modifications .= "- Gunakan bahasa yang accessible untuk audiens luas\n";
                break;
                
            case 'indonesian_standard':
                $modifications = "\n\nFORMAT KHUSUS JURNAL INDONESIA:\n";
                $modifications .= "- Gunakan bahasa Indonesia yang baku\n";
                $modifications .= "- Sertakan abstrak dalam bahasa Indonesia\n";
                $modifications .= "- Format referensi mengikuti standar Indonesia\n";
                break;
        }
        
        return $basePrompt . $modifications;
    }
    
    /**
     * Validate template data
     */
    public function validateTemplateData($templateId, $data) {
        $template = $this->getTemplate($templateId);
        if (!$template) {
            return ['valid' => false, 'errors' => ['Template not found']];
        }
        
        $errors = [];
        $required = ['title', 'abstract'];
        
        foreach ($required as $field) {
            if (empty($data[$field])) {
                $errors[] = "Field '$field' is required";
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
}

?>