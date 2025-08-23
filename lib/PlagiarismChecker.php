<?php
/**
 * Plagiarism Checker - Simple Text Similarity Detection
 * Uses various algorithms to detect potential plagiarism
 */

class PlagiarismChecker {
    private $databases = [];
    private $threshold = 0.8; // Similarity threshold (0-1)
    private $chunkSize = 100; // Words per chunk
    
    public function __construct() {
        $this->initializeDatabases();
    }
    
    /**
     * Initialize available plagiarism detection services
     */
    private function initializeDatabases() {
        $this->databases = [
            'internal' => [
                'name' => 'Internal Database',
                'enabled' => true,
                'method' => 'similarity'
            ],
            'google' => [
                'name' => 'Google Search',
                'enabled' => true,
                'method' => 'search'
            ],
            'semantic_scholar' => [
                'name' => 'Semantic Scholar',
                'enabled' => true,
                'method' => 'academic'
            ]
        ];
    }
    
    /**
     * Check text for plagiarism
     */
    public function checkText($text, $options = []) {
        $results = [
            'overall_score' => 0,
            'is_plagiarized' => false,
            'matches' => [],
            'statistics' => [
                'total_words' => str_word_count($text),
                'chunks_checked' => 0,
                'suspicious_chunks' => 0,
                'processing_time' => 0
            ],
            'recommendations' => []
        ];
        
        $startTime = microtime(true);
        
        // Split text into chunks for analysis
        $chunks = $this->splitTextIntoChunks($text, $this->chunkSize);
        $results['statistics']['chunks_checked'] = count($chunks);
        
        $suspiciousChunks = 0;
        $totalSimilarity = 0;
        
        foreach ($chunks as $index => $chunk) {
            $chunkResults = $this->checkChunk($chunk, $index);
            
            if (!empty($chunkResults)) {
                $results['matches'] = array_merge($results['matches'], $chunkResults);
                
                foreach ($chunkResults as $match) {
                    if ($match['similarity'] >= $this->threshold) {
                        $suspiciousChunks++;
                    }
                    $totalSimilarity += $match['similarity'];
                }
            }
        }
        
        // Calculate overall score
        if (count($results['matches']) > 0) {
            $results['overall_score'] = $totalSimilarity / count($results['matches']);
        }
        
        $results['statistics']['suspicious_chunks'] = $suspiciousChunks;
        $results['is_plagiarized'] = $results['overall_score'] >= $this->threshold;
        $results['statistics']['processing_time'] = round(microtime(true) - $startTime, 2);
        
        // Generate recommendations
        $results['recommendations'] = $this->generateRecommendations($results);
        
        return $results;
    }
    
    /**
     * Split text into chunks for analysis
     */
    private function splitTextIntoChunks($text, $wordsPerChunk) {
        $words = explode(' ', $text);
        $chunks = [];
        
        for ($i = 0; $i < count($words); $i += $wordsPerChunk) {
            $chunk = array_slice($words, $i, $wordsPerChunk);
            if (count($chunk) >= 10) { // Minimum 10 words per chunk
                $chunks[] = [
                    'text' => implode(' ', $chunk),
                    'start_word' => $i,
                    'end_word' => $i + count($chunk) - 1
                ];
            }
        }
        
        return $chunks;
    }
    
    /**
     * Check individual chunk for plagiarism
     */
    private function checkChunk($chunk, $chunkIndex) {
        $matches = [];
        
        // Internal similarity check
        if ($this->databases['internal']['enabled']) {
            $internalMatches = $this->checkInternalSimilarity($chunk);
            $matches = array_merge($matches, $internalMatches);
        }
        
        // Google search check (simplified)
        if ($this->databases['google']['enabled']) {
            $googleMatches = $this->checkGoogleSimilarity($chunk);
            $matches = array_merge($matches, $googleMatches);
        }
        
        // Academic database check
        if ($this->databases['semantic_scholar']['enabled']) {
            $academicMatches = $this->checkAcademicSimilarity($chunk);
            $matches = array_merge($matches, $academicMatches);
        }
        
        // Add chunk information to matches
        foreach ($matches as &$match) {
            $match['chunk_index'] = $chunkIndex;
            $match['chunk_start'] = $chunk['start_word'];
            $match['chunk_end'] = $chunk['end_word'];
        }
        
        return $matches;
    }
    
    /**
     * Check against internal database (stored texts)
     */
    private function checkInternalSimilarity($chunk) {
        $matches = [];
        $dataDir = sys_get_temp_dir() . '/plagiarism_db';
        
        if (!is_dir($dataDir)) {
            return $matches;
        }
        
        $files = glob($dataDir . '/*.txt');
        
        foreach ($files as $file) {
            $storedText = file_get_contents($file);
            $similarity = $this->calculateTextSimilarity($chunk['text'], $storedText);
            
            if ($similarity >= 0.5) { // Lower threshold for internal check
                $matches[] = [
                    'source' => 'Internal Database',
                    'similarity' => $similarity,
                    'matched_text' => $this->findBestMatch($chunk['text'], $storedText),
                    'source_info' => basename($file, '.txt'),
                    'type' => 'internal'
                ];
            }
        }
        
        return $matches;
    }
    
    /**
     * Check using Google search (simplified approach)
     */
    private function checkGoogleSimilarity($chunk) {
        $matches = [];
        
        try {
            // Use a few key phrases from the chunk
            $keyPhrases = $this->extractKeyPhrases($chunk['text'], 3);
            
            foreach ($keyPhrases as $phrase) {
                if (strlen($phrase) > 20) { // Only check substantial phrases
                    $searchResults = $this->searchGoogle($phrase);
                    
                    foreach ($searchResults as $result) {
                        $similarity = $this->calculateTextSimilarity($phrase, $result['snippet']);
                        
                        if ($similarity >= 0.7) {
                            $matches[] = [
                                'source' => 'Web Search',
                                'similarity' => $similarity,
                                'matched_text' => $phrase,
                                'source_info' => $result['title'] . ' - ' . $result['url'],
                                'type' => 'web'
                            ];
                        }
                    }
                }
            }
        } catch (Exception $e) {
            // Silently fail for web search
        }
        
        return $matches;
    }
    
    /**
     * Check against academic databases
     */
    private function checkAcademicSimilarity($chunk) {
        $matches = [];
        
        try {
            // Search for similar academic content
            $keyPhrases = $this->extractKeyPhrases($chunk['text'], 2);
            
            foreach ($keyPhrases as $phrase) {
                if (strlen($phrase) > 30) { // Only check substantial academic phrases
                    $academicResults = $this->searchAcademicDatabase($phrase);
                    
                    foreach ($academicResults as $result) {
                        $similarity = $this->calculateTextSimilarity($phrase, $result['abstract']);
                        
                        if ($similarity >= 0.6) {
                            $matches[] = [
                                'source' => 'Academic Database',
                                'similarity' => $similarity,
                                'matched_text' => $phrase,
                                'source_info' => $result['title'] . ' by ' . implode(', ', $result['authors']),
                                'type' => 'academic'
                            ];
                        }
                    }
                }
            }
        } catch (Exception $e) {
            // Silently fail for academic search
        }
        
        return $matches;
    }
    
    /**
     * Calculate text similarity using multiple algorithms
     */
    private function calculateTextSimilarity($text1, $text2) {
        // Normalize texts
        $text1 = $this->normalizeText($text1);
        $text2 = $this->normalizeText($text2);
        
        // Use multiple similarity measures
        $similarities = [];
        
        // 1. Jaccard similarity (word-based)
        $similarities[] = $this->jaccardSimilarity($text1, $text2);
        
        // 2. Cosine similarity
        $similarities[] = $this->cosineSimilarity($text1, $text2);
        
        // 3. Levenshtein similarity (for shorter texts)
        if (strlen($text1) < 1000 && strlen($text2) < 1000) {
            $similarities[] = $this->levenshteinSimilarity($text1, $text2);
        }
        
        // 4. N-gram similarity
        $similarities[] = $this->ngramSimilarity($text1, $text2, 3);
        
        // Return average of all measures
        return array_sum($similarities) / count($similarities);
    }
    
    /**
     * Normalize text for comparison
     */
    private function normalizeText($text) {
        // Convert to lowercase
        $text = strtolower($text);
        
        // Remove punctuation and extra whitespace
        $text = preg_replace('/[^\w\s]/', ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text);
        
        return trim($text);
    }
    
    /**
     * Jaccard similarity coefficient
     */
    private function jaccardSimilarity($text1, $text2) {
        $words1 = array_unique(explode(' ', $text1));
        $words2 = array_unique(explode(' ', $text2));
        
        $intersection = array_intersect($words1, $words2);
        $union = array_unique(array_merge($words1, $words2));
        
        return count($union) > 0 ? count($intersection) / count($union) : 0;
    }
    
    /**
     * Cosine similarity
     */
    private function cosineSimilarity($text1, $text2) {
        $words1 = explode(' ', $text1);
        $words2 = explode(' ', $text2);
        
        $freq1 = array_count_values($words1);
        $freq2 = array_count_values($words2);
        
        $allWords = array_unique(array_merge(array_keys($freq1), array_keys($freq2)));
        
        $dotProduct = 0;
        $magnitude1 = 0;
        $magnitude2 = 0;
        
        foreach ($allWords as $word) {
            $f1 = $freq1[$word] ?? 0;
            $f2 = $freq2[$word] ?? 0;
            
            $dotProduct += $f1 * $f2;
            $magnitude1 += $f1 * $f1;
            $magnitude2 += $f2 * $f2;
        }
        
        $magnitude = sqrt($magnitude1) * sqrt($magnitude2);
        
        return $magnitude > 0 ? $dotProduct / $magnitude : 0;
    }
    
    /**
     * Levenshtein similarity
     */
    private function levenshteinSimilarity($text1, $text2) {
        $maxLength = max(strlen($text1), strlen($text2));
        if ($maxLength === 0) return 1;
        
        $distance = levenshtein($text1, $text2);
        return 1 - ($distance / $maxLength);
    }
    
    /**
     * N-gram similarity
     */
    private function ngramSimilarity($text1, $text2, $n = 3) {
        $ngrams1 = $this->generateNgrams($text1, $n);
        $ngrams2 = $this->generateNgrams($text2, $n);
        
        if (empty($ngrams1) && empty($ngrams2)) return 1;
        if (empty($ngrams1) || empty($ngrams2)) return 0;
        
        $intersection = array_intersect($ngrams1, $ngrams2);
        $union = array_unique(array_merge($ngrams1, $ngrams2));
        
        return count($intersection) / count($union);
    }
    
    /**
     * Generate n-grams from text
     */
    private function generateNgrams($text, $n) {
        $words = explode(' ', $text);
        $ngrams = [];
        
        for ($i = 0; $i <= count($words) - $n; $i++) {
            $ngram = array_slice($words, $i, $n);
            $ngrams[] = implode(' ', $ngram);
        }
        
        return $ngrams;
    }
    
    /**
     * Extract key phrases from text
     */
    private function extractKeyPhrases($text, $count = 5) {
        $sentences = explode('.', $text);
        $phrases = [];
        
        foreach ($sentences as $sentence) {
            $sentence = trim($sentence);
            if (strlen($sentence) > 20) {
                $phrases[] = $sentence;
            }
        }
        
        // Sort by length (longer phrases first)
        usort($phrases, function($a, $b) {
            return strlen($b) - strlen($a);
        });
        
        return array_slice($phrases, 0, $count);
    }
    
    /**
     * Find best matching substring
     */
    private function findBestMatch($needle, $haystack) {
        $needleWords = explode(' ', $needle);
        $bestMatch = '';
        $bestScore = 0;
        
        for ($i = 0; $i < count($needleWords); $i++) {
            for ($j = $i + 5; $j <= count($needleWords); $j++) { // At least 5 words
                $phrase = implode(' ', array_slice($needleWords, $i, $j - $i));
                
                if (stripos($haystack, $phrase) !== false) {
                    $score = strlen($phrase);
                    if ($score > $bestScore) {
                        $bestMatch = $phrase;
                        $bestScore = $score;
                    }
                }
            }
        }
        
        return $bestMatch ?: substr($needle, 0, 100) . '...';
    }
    
    /**
     * Search Google (simplified simulation)
     */
    private function searchGoogle($query) {
        // Simulate Google search results
        // In real implementation, you would use Google Custom Search API
        return [
            [
                'title' => 'Sample Academic Paper',
                'url' => 'https://example.com/paper1',
                'snippet' => 'This is a sample snippet that might match the query...'
            ]
        ];
    }
    
    /**
     * Search academic database (simplified)
     */
    private function searchAcademicDatabase($query) {
        // Simulate academic search
        // In real implementation, you would use Semantic Scholar API
        return [
            [
                'title' => 'Sample Research Article',
                'authors' => ['Dr. John Doe', 'Dr. Jane Smith'],
                'abstract' => 'This is a sample abstract that might contain similar content...'
            ]
        ];
    }
    
    /**
     * Generate recommendations based on results
     */
    private function generateRecommendations($results) {
        $recommendations = [];
        
        if ($results['is_plagiarized']) {
            $recommendations[] = [
                'type' => 'warning',
                'message' => 'High similarity detected. Review and revise the flagged sections.',
                'priority' => 'high'
            ];
            
            $recommendations[] = [
                'type' => 'action',
                'message' => 'Add proper citations for any referenced material.',
                'priority' => 'high'
            ];
            
            $recommendations[] = [
                'type' => 'action',
                'message' => 'Paraphrase similar content to make it more original.',
                'priority' => 'medium'
            ];
        } elseif ($results['overall_score'] > 0.5) {
            $recommendations[] = [
                'type' => 'caution',
                'message' => 'Moderate similarity detected. Consider adding more original content.',
                'priority' => 'medium'
            ];
        } else {
            $recommendations[] = [
                'type' => 'success',
                'message' => 'Low similarity detected. Content appears to be original.',
                'priority' => 'low'
            ];
        }
        
        // Add specific recommendations based on match types
        $webMatches = array_filter($results['matches'], function($m) { return $m['type'] === 'web'; });
        $academicMatches = array_filter($results['matches'], function($m) { return $m['type'] === 'academic'; });
        
        if (!empty($webMatches)) {
            $recommendations[] = [
                'type' => 'info',
                'message' => 'Similar content found on the web. Ensure proper attribution if using external sources.',
                'priority' => 'medium'
            ];
        }
        
        if (!empty($academicMatches)) {
            $recommendations[] = [
                'type' => 'info',
                'message' => 'Similar content found in academic literature. Consider citing relevant papers.',
                'priority' => 'medium'
            ];
        }
        
        return $recommendations;
    }
    
    /**
     * Store text in internal database for future comparison
     */
    public function storeText($text, $identifier) {
        $dataDir = sys_get_temp_dir() . '/plagiarism_db';
        
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0755, true);
        }
        
        $filename = $dataDir . '/' . md5($identifier) . '.txt';
        file_put_contents($filename, $text);
        
        return true;
    }
    
    /**
     * Get plagiarism statistics
     */
    public function getStatistics() {
        $dataDir = sys_get_temp_dir() . '/plagiarism_db';
        $files = is_dir($dataDir) ? glob($dataDir . '/*.txt') : [];
        
        return [
            'stored_documents' => count($files),
            'database_size' => $this->formatBytes($this->getDirectorySize($dataDir)),
            'threshold' => $this->threshold,
            'chunk_size' => $this->chunkSize
        ];
    }
    
    /**
     * Format bytes to human readable
     */
    private function formatBytes($bytes) {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }
    
    /**
     * Get directory size
     */
    private function getDirectorySize($directory) {
        $size = 0;
        
        if (is_dir($directory)) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory)) as $file) {
                $size += $file->getSize();
            }
        }
        
        return $size;
    }
    
    /**
     * Set similarity threshold
     */
    public function setThreshold($threshold) {
        $this->threshold = max(0, min(1, $threshold));
    }
    
    /**
     * Set chunk size
     */
    public function setChunkSize($size) {
        $this->chunkSize = max(50, min(500, $size));
    }
}

?>