<?php
/**
 * Academic Databases Integration
 * Extended integration with multiple scholarly databases
 */

class AcademicDatabases {
    private $databases = [];
    private $cache = [];
    private $cacheExpiry = 3600; // 1 hour
    
    public function __construct() {
        $this->initializeDatabases();
    }
    
    /**
     * Initialize available databases
     */
    private function initializeDatabases() {
        $this->databases = [
            'semantic_scholar' => [
                'name' => 'Semantic Scholar',
                'url' => 'https://api.semanticscholar.org/graph/v1/paper/search',
                'requires_key' => false,
                'rate_limit' => 100, // requests per minute
                'fields' => 'title,authors,year,abstract,journal,citationCount,url,doi'
            ],
            'crossref' => [
                'name' => 'Crossref',
                'url' => 'https://api.crossref.org/works',
                'requires_key' => false,
                'rate_limit' => 50,
                'fields' => 'title,author,published-print,abstract,container-title,DOI,URL'
            ],
            'arxiv' => [
                'name' => 'arXiv',
                'url' => 'http://export.arxiv.org/api/query',
                'requires_key' => false,
                'rate_limit' => 30,
                'fields' => 'title,author,published,summary,journal_ref,doi'
            ],
            'pubmed' => [
                'name' => 'PubMed',
                'url' => 'https://eutils.ncbi.nlm.nih.gov/entrez/eutils/esearch.fcgi',
                'requires_key' => false,
                'rate_limit' => 10,
                'fields' => 'title,authors,pubdate,abstract,journal,doi'
            ],
            'doaj' => [
                'name' => 'Directory of Open Access Journals',
                'url' => 'https://doaj.org/api/v2/search/articles',
                'requires_key' => false,
                'rate_limit' => 20,
                'fields' => 'title,author,year,abstract,journal,doi'
            ],
            'core' => [
                'name' => 'CORE',
                'url' => 'https://api.core.ac.uk/v3/search/works',
                'requires_key' => true,
                'api_key' => '', // Set in config
                'rate_limit' => 100,
                'fields' => 'title,authors,yearPublished,abstract,journals,doi'
            ],
            'openalex' => [
                'name' => 'OpenAlex',
                'url' => 'https://api.openalex.org/works',
                'requires_key' => false,
                'rate_limit' => 100,
                'fields' => 'title,authorships,publication_year,abstract,host_venue,doi'
            ]
        ];
    }
    
    /**
     * Search across multiple databases
     */
    public function searchMultiple($query, $databases = null, $maxResults = 50) {
        if ($databases === null) {
            $databases = ['semantic_scholar', 'crossref', 'arxiv'];
        }
        
        $allResults = [];
        $resultsPerDatabase = ceil($maxResults / count($databases));
        
        foreach ($databases as $dbName) {
            try {
                $results = $this->searchDatabase($dbName, $query, $resultsPerDatabase);
                $allResults = array_merge($allResults, $results);
            } catch (Exception $e) {
                error_log("Error searching $dbName: " . $e->getMessage());
                continue;
            }
        }
        
        // Remove duplicates and limit results
        $uniqueResults = $this->removeDuplicates($allResults);
        return array_slice($uniqueResults, 0, $maxResults);
    }
    
    /**
     * Search specific database
     */
    public function searchDatabase($database, $query, $limit = 20) {
        $cacheKey = md5($database . $query . $limit);
        
        // Check cache first
        if (isset($this->cache[$cacheKey]) && 
            (time() - $this->cache[$cacheKey]['timestamp']) < $this->cacheExpiry) {
            return $this->cache[$cacheKey]['data'];
        }
        
        $results = [];
        
        switch ($database) {
            case 'semantic_scholar':
                $results = $this->searchSemanticScholar($query, $limit);
                break;
            case 'crossref':
                $results = $this->searchCrossref($query, $limit);
                break;
            case 'arxiv':
                $results = $this->searchArxiv($query, $limit);
                break;
            case 'pubmed':
                $results = $this->searchPubMed($query, $limit);
                break;
            case 'doaj':
                $results = $this->searchDOAJ($query, $limit);
                break;
            case 'core':
                $results = $this->searchCORE($query, $limit);
                break;
            case 'openalex':
                $results = $this->searchOpenAlex($query, $limit);
                break;
            default:
                throw new Exception("Unknown database: $database");
        }
        
        // Cache results
        $this->cache[$cacheKey] = [
            'data' => $results,
            'timestamp' => time()
        ];
        
        return $results;
    }
    
    /**
     * Search Semantic Scholar
     */
    private function searchSemanticScholar($query, $limit) {
        $url = $this->databases['semantic_scholar']['url'];
        $fields = $this->databases['semantic_scholar']['fields'];
        
        $params = [
            'query' => $query,
            'limit' => $limit,
            'fields' => $fields
        ];
        
        $response = $this->makeRequest($url . '?' . http_build_query($params));
        $data = json_decode($response, true);
        
        if (!isset($data['data'])) {
            return [];
        }
        
        $results = [];
        foreach ($data['data'] as $paper) {
            $results[] = [
                'title' => $paper['title'] ?? '',
                'authors' => $this->extractSemanticScholarAuthors($paper['authors'] ?? []),
                'year' => $paper['year'] ?? '',
                'abstract' => $paper['abstract'] ?? '',
                'journal' => $paper['journal']['name'] ?? '',
                'doi' => $paper['doi'] ?? '',
                'url' => $paper['url'] ?? '',
                'citation_count' => $paper['citationCount'] ?? 0,
                'source' => 'Semantic Scholar'
            ];
        }
        
        return $results;
    }
    
    /**
     * Search Crossref
     */
    private function searchCrossref($query, $limit) {
        $url = $this->databases['crossref']['url'];
        
        $params = [
            'query' => $query,
            'rows' => $limit,
            'sort' => 'relevance',
            'order' => 'desc'
        ];
        
        $response = $this->makeRequest($url . '?' . http_build_query($params));
        $data = json_decode($response, true);
        
        if (!isset($data['message']['items'])) {
            return [];
        }
        
        $results = [];
        foreach ($data['message']['items'] as $item) {
            $results[] = [
                'title' => $item['title'][0] ?? '',
                'authors' => $this->extractCrossrefAuthors($item['author'] ?? []),
                'year' => $this->extractCrossrefYear($item),
                'abstract' => $item['abstract'] ?? '',
                'journal' => $item['container-title'][0] ?? '',
                'doi' => $item['DOI'] ?? '',
                'url' => $item['URL'] ?? '',
                'citation_count' => $item['is-referenced-by-count'] ?? 0,
                'source' => 'Crossref'
            ];
        }
        
        return $results;
    }
    
    /**
     * Search arXiv
     */
    private function searchArxiv($query, $limit) {
        $url = $this->databases['arxiv']['url'];
        
        $params = [
            'search_query' => "all:$query",
            'start' => 0,
            'max_results' => $limit,
            'sortBy' => 'relevance',
            'sortOrder' => 'descending'
        ];
        
        $response = $this->makeRequest($url . '?' . http_build_query($params));
        
        // Parse XML response
        $xml = simplexml_load_string($response);
        if (!$xml) {
            return [];
        }
        
        $results = [];
        foreach ($xml->entry as $entry) {
            $results[] = [
                'title' => (string)$entry->title,
                'authors' => $this->extractArxivAuthors($entry->author),
                'year' => $this->extractArxivYear((string)$entry->published),
                'abstract' => (string)$entry->summary,
                'journal' => (string)$entry->journal_ref ?? 'arXiv preprint',
                'doi' => $this->extractArxivDOI($entry->link),
                'url' => (string)$entry->id,
                'citation_count' => 0,
                'source' => 'arXiv'
            ];
        }
        
        return $results;
    }
    
    /**
     * Search PubMed
     */
    private function searchPubMed($query, $limit) {
        // First, search for PMIDs
        $searchUrl = $this->databases['pubmed']['url'];
        $searchParams = [
            'db' => 'pubmed',
            'term' => $query,
            'retmax' => $limit,
            'retmode' => 'json'
        ];
        
        $searchResponse = $this->makeRequest($searchUrl . '?' . http_build_query($searchParams));
        $searchData = json_decode($searchResponse, true);
        
        if (!isset($searchData['esearchresult']['idlist'])) {
            return [];
        }
        
        $pmids = $searchData['esearchresult']['idlist'];
        if (empty($pmids)) {
            return [];
        }
        
        // Fetch details for each PMID
        $fetchUrl = 'https://eutils.ncbi.nlm.nih.gov/entrez/eutils/efetch.fcgi';
        $fetchParams = [
            'db' => 'pubmed',
            'id' => implode(',', $pmids),
            'retmode' => 'xml'
        ];
        
        $fetchResponse = $this->makeRequest($fetchUrl . '?' . http_build_query($fetchParams));
        
        // Parse XML and extract information
        return $this->parsePubMedXML($fetchResponse);
    }
    
    /**
     * Search DOAJ
     */
    private function searchDOAJ($query, $limit) {
        $url = $this->databases['doaj']['url'];
        
        $params = [
            'q' => $query,
            'pageSize' => $limit,
            'sort' => 'score:desc'
        ];
        
        $response = $this->makeRequest($url . '?' . http_build_query($params));
        $data = json_decode($response, true);
        
        if (!isset($data['results'])) {
            return [];
        }
        
        $results = [];
        foreach ($data['results'] as $item) {
            $bibjson = $item['bibjson'] ?? [];
            $results[] = [
                'title' => $bibjson['title'] ?? '',
                'authors' => $this->extractDOAJAuthors($bibjson['author'] ?? []),
                'year' => $bibjson['year'] ?? '',
                'abstract' => $bibjson['abstract'] ?? '',
                'journal' => $bibjson['journal']['title'] ?? '',
                'doi' => $this->extractDOAJDOI($bibjson['identifier'] ?? []),
                'url' => $bibjson['link'][0]['url'] ?? '',
                'citation_count' => 0,
                'source' => 'DOAJ'
            ];
        }
        
        return $results;
    }
    
    /**
     * Search CORE
     */
    private function searchCORE($query, $limit) {
        $config = $this->databases['core'];
        if (empty($config['api_key'])) {
            throw new Exception('CORE API key not configured');
        }
        
        $url = $config['url'];
        
        $params = [
            'q' => $query,
            'limit' => $limit,
            'apiKey' => $config['api_key']
        ];
        
        $response = $this->makeRequest($url . '?' . http_build_query($params));
        $data = json_decode($response, true);
        
        if (!isset($data['results'])) {
            return [];
        }
        
        $results = [];
        foreach ($data['results'] as $item) {
            $results[] = [
                'title' => $item['title'] ?? '',
                'authors' => $this->extractCoreAuthors($item['authors'] ?? []),
                'year' => $item['yearPublished'] ?? '',
                'abstract' => $item['abstract'] ?? '',
                'journal' => $item['journals'][0] ?? '',
                'doi' => $item['doi'] ?? '',
                'url' => $item['downloadUrl'] ?? '',
                'citation_count' => 0,
                'source' => 'CORE'
            ];
        }
        
        return $results;
    }
    
    /**
     * Search OpenAlex
     */
    private function searchOpenAlex($query, $limit) {
        $url = $this->databases['openalex']['url'];
        
        $params = [
            'search' => $query,
            'per-page' => $limit,
            'sort' => 'relevance_score:desc'
        ];
        
        $response = $this->makeRequest($url . '?' . http_build_query($params));
        $data = json_decode($response, true);
        
        if (!isset($data['results'])) {
            return [];
        }
        
        $results = [];
        foreach ($data['results'] as $item) {
            $results[] = [
                'title' => $item['title'] ?? '',
                'authors' => $this->extractOpenAlexAuthors($item['authorships'] ?? []),
                'year' => $item['publication_year'] ?? '',
                'abstract' => $item['abstract'] ?? '',
                'journal' => $item['host_venue']['display_name'] ?? '',
                'doi' => $item['doi'] ?? '',
                'url' => $item['id'] ?? '',
                'citation_count' => $item['cited_by_count'] ?? 0,
                'source' => 'OpenAlex'
            ];
        }
        
        return $results;
    }
    
    /**
     * Make HTTP request with error handling
     */
    private function makeRequest($url, $headers = []) {
        $defaultHeaders = [
            'User-Agent: AI-Article-Generator/1.0',
            'Accept: application/json'
        ];
        
        $allHeaders = array_merge($defaultHeaders, $headers);
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => $allHeaders,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("cURL error: $error");
        }
        
        if ($httpCode !== 200) {
            throw new Exception("HTTP error: $httpCode");
        }
        
        return $response;
    }
    
    /**
     * Remove duplicate papers based on title similarity
     */
    private function removeDuplicates($papers) {
        $unique = [];
        $seenTitles = [];
        
        foreach ($papers as $paper) {
            $normalizedTitle = strtolower(preg_replace('/[^a-z0-9\s]/', '', $paper['title']));
            
            $isDuplicate = false;
            foreach ($seenTitles as $seenTitle) {
                $similarity = similar_text($normalizedTitle, $seenTitle);
                $maxLength = max(strlen($normalizedTitle), strlen($seenTitle));
                if ($maxLength > 0 && ($similarity / $maxLength) > 0.85) {
                    $isDuplicate = true;
                    break;
                }
            }
            
            if (!$isDuplicate) {
                $unique[] = $paper;
                $seenTitles[] = $normalizedTitle;
            }
        }
        
        return $unique;
    }
    
    // ===== Author extraction methods =====
    
    private function extractSemanticScholarAuthors($authors) {
        $result = [];
        foreach ($authors as $author) {
            $result[] = $author['name'] ?? 'Unknown';
        }
        return $result;
    }
    
    private function extractCrossrefAuthors($authors) {
        $result = [];
        foreach ($authors as $author) {
            $name = ($author['given'] ?? '') . ' ' . ($author['family'] ?? '');
            $result[] = trim($name) ?: 'Unknown';
        }
        return $result;
    }
    
    private function extractArxivAuthors($authors) {
        $result = [];
        if (is_array($authors)) {
            foreach ($authors as $author) {
                $result[] = (string)$author->name;
            }
        } else {
            $result[] = (string)$authors->name;
        }
        return $result;
    }
    
    private function extractDOAJAuthors($authors) {
        $result = [];
        foreach ($authors as $author) {
            $result[] = $author['name'] ?? 'Unknown';
        }
        return $result;
    }
    
    private function extractCoreAuthors($authors) {
        $result = [];
        foreach ($authors as $author) {
            $result[] = $author['name'] ?? 'Unknown';
        }
        return $result;
    }
    
    private function extractOpenAlexAuthors($authorships) {
        $result = [];
        foreach ($authorships as $authorship) {
            $result[] = $authorship['author']['display_name'] ?? 'Unknown';
        }
        return $result;
    }
    
    // ===== Year extraction methods =====
    
    private function extractCrossrefYear($item) {
        if (isset($item['published-print']['date-parts'][0][0])) {
            return $item['published-print']['date-parts'][0][0];
        }
        if (isset($item['published-online']['date-parts'][0][0])) {
            return $item['published-online']['date-parts'][0][0];
        }
        return '';
    }
    
    private function extractArxivYear($published) {
        return date('Y', strtotime($published));
    }
    
    // ===== DOI extraction methods =====
    
    private function extractArxivDOI($links) {
        foreach ($links as $link) {
            if (isset($link->attributes()->title) && (string)$link->attributes()->title === 'doi') {
                return str_replace('http://dx.doi.org/', '', (string)$link->attributes()->href);
            }
        }
        return '';
    }
    
    private function extractDOAJDOI($identifiers) {
        foreach ($identifiers as $identifier) {
            if ($identifier['type'] === 'doi') {
                return $identifier['id'];
            }
        }
        return '';
    }
    
    /**
     * Parse PubMed XML response
     */
    private function parsePubMedXML($xml) {
        $results = [];
        
        try {
            $dom = new DOMDocument();
            $dom->loadXML($xml);
            
            $articles = $dom->getElementsByTagName('PubmedArticle');
            
            foreach ($articles as $article) {
                $medlineCitation = $article->getElementsByTagName('MedlineCitation')->item(0);
                if (!$medlineCitation) continue;
                
                $articleNode = $medlineCitation->getElementsByTagName('Article')->item(0);
                if (!$articleNode) continue;
                
                $title = '';
                $titleNode = $articleNode->getElementsByTagName('ArticleTitle')->item(0);
                if ($titleNode) {
                    $title = $titleNode->textContent;
                }
                
                $authors = [];
                $authorList = $articleNode->getElementsByTagName('AuthorList')->item(0);
                if ($authorList) {
                    foreach ($authorList->getElementsByTagName('Author') as $authorNode) {
                        $lastName = $authorNode->getElementsByTagName('LastName')->item(0);
                        $foreName = $authorNode->getElementsByTagName('ForeName')->item(0);
                        if ($lastName && $foreName) {
                            $authors[] = $foreName->textContent . ' ' . $lastName->textContent;
                        }
                    }
                }
                
                $abstract = '';
                $abstractNode = $articleNode->getElementsByTagName('Abstract')->item(0);
                if ($abstractNode) {
                    $abstractText = $abstractNode->getElementsByTagName('AbstractText');
                    $abstractParts = [];
                    foreach ($abstractText as $part) {
                        $abstractParts[] = $part->textContent;
                    }
                    $abstract = implode(' ', $abstractParts);
                }
                
                $journal = '';
                $journalNode = $articleNode->getElementsByTagName('Journal')->item(0);
                if ($journalNode) {
                    $titleNode = $journalNode->getElementsByTagName('Title')->item(0);
                    if ($titleNode) {
                        $journal = $titleNode->textContent;
                    }
                }
                
                $year = '';
                $pubDateNode = $articleNode->getElementsByTagName('PubDate')->item(0);
                if ($pubDateNode) {
                    $yearNode = $pubDateNode->getElementsByTagName('Year')->item(0);
                    if ($yearNode) {
                        $year = $yearNode->textContent;
                    }
                }
                
                $results[] = [
                    'title' => $title,
                    'authors' => $authors,
                    'year' => $year,
                    'abstract' => $abstract,
                    'journal' => $journal,
                    'doi' => '',
                    'url' => '',
                    'citation_count' => 0,
                    'source' => 'PubMed'
                ];
            }
        } catch (Exception $e) {
            error_log('PubMed XML parsing error: ' . $e->getMessage());
        }
        
        return $results;
    }
    
    /**
     * Get available databases
     */
    public function getAvailableDatabases() {
        return array_map(function($db) {
            return [
                'name' => $db['name'],
                'requires_key' => $db['requires_key'],
                'rate_limit' => $db['rate_limit']
            ];
        }, $this->databases);
    }
    
    /**
     * Get search statistics
     */
    public function getSearchStatistics($results) {
        $stats = [
            'total_results' => count($results),
            'by_source' => [],
            'by_year' => [],
            'with_doi' => 0,
            'with_abstract' => 0,
            'avg_citation_count' => 0
        ];
        
        $totalCitations = 0;
        
        foreach ($results as $result) {
            // By source
            $source = $result['source'] ?? 'Unknown';
            $stats['by_source'][$source] = ($stats['by_source'][$source] ?? 0) + 1;
            
            // By year
            $year = $result['year'] ?? 'Unknown';
            $stats['by_year'][$year] = ($stats['by_year'][$year] ?? 0) + 1;
            
            // DOI availability
            if (!empty($result['doi'])) {
                $stats['with_doi']++;
            }
            
            // Abstract availability
            if (!empty($result['abstract'])) {
                $stats['with_abstract']++;
            }
            
            // Citation count
            $totalCitations += $result['citation_count'] ?? 0;
        }
        
        if (count($results) > 0) {
            $stats['avg_citation_count'] = round($totalCitations / count($results), 1);
        }
        
        return $stats;
    }
}

?>