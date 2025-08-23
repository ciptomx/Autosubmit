<?php
/**
 * AI-Powered Journal Article Generator - Reference Search Script
 * This script searches for academic references from Semantic Scholar and Google Scholar
 */

require_once 'config.php';

// Set response headers
header('Content-Type: application/json');
setCORSHeaders();

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'Method not allowed. Only POST requests are accepted.'
    ]);
    exit();
}

try {
    // Get client IP for rate limiting
    $clientIP = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'];
    
    // Check rate limiting
    if (!checkRateLimit($clientIP)) {
        http_response_code(429);
        echo json_encode([
            'status' => 'error',
            'message' => ERROR_MESSAGES['RATE_LIMIT']
        ]);
        exit();
    }
    
    // Get and validate input
    $jsonInput = file_get_contents('php://input');
    $data = json_decode($jsonInput, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON input');
    }
    
    if (empty($data['keywords'])) {
        throw new Exception('Keywords are required');
    }
    
    $keywords = sanitizeInput($data['keywords']);
    $maxResults = min(intval($data['max_results'] ?? 10), 20); // Limit to 20 results max
    
    // Search references from multiple sources
    $references = searchReferences($keywords, $maxResults);
    
    if (empty($references)) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Tidak ditemukan referensi yang relevan untuk kata kunci tersebut',
            'references' => [],
            'count' => 0
        ]);
    } else {
        echo json_encode([
            'status' => 'success',
            'message' => 'Berhasil menemukan ' . count($references) . ' referensi yang relevan',
            'references' => $references,
            'count' => count($references),
            'keywords' => $keywords
        ]);
    }
    
} catch (Exception $e) {
    logError('Reference Search Error', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'ip' => $clientIP ?? 'unknown'
    ]);
    
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => isDebugMode() ? $e->getMessage() : 'Terjadi kesalahan saat mencari referensi'
    ]);
}

/**
 * Main function to search references from multiple sources
 */
function searchReferences($keywords, $maxResults = 10) {
    $allReferences = [];
    
    try {
        // Search from Semantic Scholar (more reliable)
        $semanticScholarRefs = searchSemanticScholar($keywords, $maxResults);
        $allReferences = array_merge($allReferences, $semanticScholarRefs);
        
        // If we don't have enough results, try Google Scholar (less reliable)
        if (count($allReferences) < $maxResults) {
            $remaining = $maxResults - count($allReferences);
            $googleScholarRefs = searchGoogleScholar($keywords, $remaining);
            $allReferences = array_merge($allReferences, $googleScholarRefs);
        }
        
    } catch (Exception $e) {
        logError('Search References Error', ['error' => $e->getMessage()]);
        // Continue with whatever results we have
    }
    
    // Remove duplicates and limit results
    $uniqueReferences = removeDuplicateReferences($allReferences);
    $limitedReferences = array_slice($uniqueReferences, 0, $maxResults);
    
    return $limitedReferences;
}

/**
 * Search references from Semantic Scholar API
 */
function searchSemanticScholar($keywords, $limit = 10) {
    $references = [];
    
    try {
        // Prepare search query
        $query = urlencode($keywords);
        $url = SEMANTIC_SCHOLAR_API_URL . "?query={$query}&limit={$limit}&fields=title,authors,year,abstract,journal,citationCount,url";
        
        // Make API request
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'User-Agent: AI-Article-Generator/1.0',
                'Accept: application/json'
            ],
            CURLOPT_SSL_VERIFYPEER => true
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            throw new Exception("Semantic Scholar cURL error: " . $curlError);
        }
        
        if ($httpCode !== 200) {
            throw new Exception("Semantic Scholar API returned HTTP code: " . $httpCode);
        }
        
        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid JSON response from Semantic Scholar");
        }
        
        // Process results
        if (isset($data['data']) && is_array($data['data'])) {
            foreach ($data['data'] as $paper) {
                $reference = [
                    'title' => $paper['title'] ?? 'Unknown Title',
                    'authors' => extractAuthors($paper['authors'] ?? []),
                    'year' => $paper['year'] ?? null,
                    'abstract' => truncateText($paper['abstract'] ?? '', 300),
                    'journal' => $paper['journal']['name'] ?? 'Unknown Journal',
                    'citation_count' => $paper['citationCount'] ?? 0,
                    'url' => $paper['url'] ?? '',
                    'source' => 'Semantic Scholar'
                ];
                
                // Only add if we have essential information
                if (!empty($reference['title']) && !empty($reference['authors'])) {
                    $references[] = $reference;
                }
            }
        }
        
    } catch (Exception $e) {
        logError('Semantic Scholar Search Error', ['error' => $e->getMessage()]);
        // Return empty array on error, don't throw exception
    }
    
    return $references;
}

/**
 * Search references from Google Scholar (web scraping - use with caution)
 */
function searchGoogleScholar($keywords, $limit = 5) {
    $references = [];
    
    try {
        // Note: Google Scholar scraping is fragile and may break
        // Use this as a fallback only
        
        $query = urlencode($keywords);
        $url = "https://scholar.google.com/scholar?q={$query}&num={$limit}";
        
        // Make request with proper headers to avoid blocking
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
                'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                'Accept-Language: en-US,en;q=0.5',
                'Accept-Encoding: gzip, deflate',
                'Connection: keep-alive',
                'Upgrade-Insecure-Requests: 1'
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            throw new Exception("Google Scholar cURL error: " . $curlError);
        }
        
        if ($httpCode !== 200) {
            throw new Exception("Google Scholar returned HTTP code: " . $httpCode);
        }
        
        // Parse HTML response
        $references = parseGoogleScholarHTML($response);
        
    } catch (Exception $e) {
        logError('Google Scholar Search Error', ['error' => $e->getMessage()]);
        // Return empty array on error
    }
    
    return $references;
}

/**
 * Parse Google Scholar HTML response
 * Note: This is fragile and may break if Google changes their HTML structure
 */
function parseGoogleScholarHTML($html) {
    $references = [];
    
    try {
        // Use DOMDocument to parse HTML
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        
        $xpath = new DOMXPath($dom);
        
        // Find result containers
        $results = $xpath->query('//div[@class="gs_ri"]');
        
        foreach ($results as $result) {
            $reference = [
                'title' => '',
                'authors' => [],
                'year' => null,
                'abstract' => '',
                'journal' => '',
                'citation_count' => 0,
                'url' => '',
                'source' => 'Google Scholar'
            ];
            
            // Extract title
            $titleNodes = $xpath->query('.//h3[@class="gs_rt"]/a', $result);
            if ($titleNodes->length > 0) {
                $reference['title'] = trim($titleNodes->item(0)->textContent);
                $reference['url'] = $titleNodes->item(0)->getAttribute('href');
            }
            
            // Extract authors and other metadata
            $metaNodes = $xpath->query('.//div[@class="gs_a"]', $result);
            if ($metaNodes->length > 0) {
                $metaText = $metaNodes->item(0)->textContent;
                $reference = array_merge($reference, parseGoogleScholarMeta($metaText));
            }
            
            // Extract abstract/snippet
            $snippetNodes = $xpath->query('.//div[@class="gs_rs"]', $result);
            if ($snippetNodes->length > 0) {
                $reference['abstract'] = truncateText(trim($snippetNodes->item(0)->textContent), 300);
            }
            
            // Only add if we have essential information
            if (!empty($reference['title'])) {
                $references[] = $reference;
            }
        }
        
    } catch (Exception $e) {
        logError('Google Scholar HTML Parse Error', ['error' => $e->getMessage()]);
    }
    
    return $references;
}

/**
 * Parse Google Scholar metadata string
 */
function parseGoogleScholarMeta($metaText) {
    $result = [
        'authors' => [],
        'year' => null,
        'journal' => ''
    ];
    
    // Try to extract year (4 digits)
    if (preg_match('/(\d{4})/', $metaText, $yearMatches)) {
        $result['year'] = intval($yearMatches[1]);
    }
    
    // Try to extract authors (before the year or dash)
    $parts = explode('-', $metaText);
    if (count($parts) > 0) {
        $authorPart = trim($parts[0]);
        // Remove year if present
        $authorPart = preg_replace('/\d{4}/', '', $authorPart);
        $authorPart = trim($authorPart, ' ,-');
        
        if (!empty($authorPart)) {
            // Split authors by comma
            $authors = array_map('trim', explode(',', $authorPart));
            $result['authors'] = array_filter($authors, function($author) {
                return !empty($author) && strlen($author) > 1;
            });
        }
    }
    
    // Try to extract journal/conference (usually after the dash)
    if (count($parts) > 1) {
        $journalPart = trim($parts[1]);
        // Remove year and other numbers
        $journalPart = preg_replace('/\d+/', '', $journalPart);
        $journalPart = trim($journalPart, ' ,-');
        
        if (!empty($journalPart)) {
            $result['journal'] = $journalPart;
        }
    }
    
    return $result;
}

/**
 * Extract authors from Semantic Scholar format
 */
function extractAuthors($authorsData) {
    $authors = [];
    
    if (is_array($authorsData)) {
        foreach ($authorsData as $author) {
            if (is_array($author) && isset($author['name'])) {
                $authors[] = $author['name'];
            } elseif (is_string($author)) {
                $authors[] = $author;
            }
        }
    }
    
    return $authors;
}

/**
 * Remove duplicate references based on title similarity
 */
function removeDuplicateReferences($references) {
    $unique = [];
    $seenTitles = [];
    
    foreach ($references as $ref) {
        $normalizedTitle = strtolower(trim($ref['title']));
        $normalizedTitle = preg_replace('/[^a-z0-9\s]/', '', $normalizedTitle);
        
        // Check if we've seen a similar title
        $isDuplicate = false;
        foreach ($seenTitles as $seenTitle) {
            if (similar_text($normalizedTitle, $seenTitle) > 0.85 * max(strlen($normalizedTitle), strlen($seenTitle))) {
                $isDuplicate = true;
                break;
            }
        }
        
        if (!$isDuplicate) {
            $unique[] = $ref;
            $seenTitles[] = $normalizedTitle;
        }
    }
    
    return $unique;
}

/**
 * Truncate text to specified length
 */
function truncateText($text, $maxLength) {
    if (strlen($text) <= $maxLength) {
        return $text;
    }
    
    $truncated = substr($text, 0, $maxLength);
    $lastSpace = strrpos($truncated, ' ');
    
    if ($lastSpace !== false) {
        $truncated = substr($truncated, 0, $lastSpace);
    }
    
    return $truncated . '...';
}

/**
 * Format reference for citation
 */
function formatReference($reference, $style = 'apa') {
    $formatted = '';
    
    switch ($style) {
        case 'apa':
            $authors = is_array($reference['authors']) ? implode(', ', $reference['authors']) : $reference['authors'];
            $year = $reference['year'] ? "({$reference['year']})" : '';
            $title = $reference['title'];
            $journal = $reference['journal'];
            
            $formatted = "{$authors} {$year}. {$title}. {$journal}.";
            break;
            
        case 'ieee':
            $authors = is_array($reference['authors']) ? implode(', ', $reference['authors']) : $reference['authors'];
            $title = "\"{$reference['title']},\"";
            $journal = $reference['journal'];
            $year = $reference['year'] ? ", {$reference['year']}" : '';
            
            $formatted = "{$authors}, {$title} {$journal}{$year}.";
            break;
            
        default:
            $formatted = formatReference($reference, 'apa');
    }
    
    return $formatted;
}

/**
 * Get reference statistics
 */
function getReferenceStats($references) {
    $stats = [
        'total_count' => count($references),
        'semantic_scholar_count' => 0,
        'google_scholar_count' => 0,
        'avg_citation_count' => 0,
        'year_range' => ['min' => null, 'max' => null],
        'top_journals' => []
    ];
    
    $citationSum = 0;
    $citationCount = 0;
    $years = [];
    $journals = [];
    
    foreach ($references as $ref) {
        // Count sources
        if ($ref['source'] === 'Semantic Scholar') {
            $stats['semantic_scholar_count']++;
        } elseif ($ref['source'] === 'Google Scholar') {
            $stats['google_scholar_count']++;
        }
        
        // Citation statistics
        if (isset($ref['citation_count']) && $ref['citation_count'] > 0) {
            $citationSum += $ref['citation_count'];
            $citationCount++;
        }
        
        // Year statistics
        if (!empty($ref['year'])) {
            $years[] = $ref['year'];
        }
        
        // Journal statistics
        if (!empty($ref['journal'])) {
            $journals[] = $ref['journal'];
        }
    }
    
    // Calculate averages and ranges
    if ($citationCount > 0) {
        $stats['avg_citation_count'] = round($citationSum / $citationCount, 1);
    }
    
    if (!empty($years)) {
        $stats['year_range']['min'] = min($years);
        $stats['year_range']['max'] = max($years);
    }
    
    // Top journals
    if (!empty($journals)) {
        $journalCounts = array_count_values($journals);
        arsort($journalCounts);
        $stats['top_journals'] = array_slice($journalCounts, 0, 5, true);
    }
    
    return $stats;
}

?>