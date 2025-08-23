<?php
/**
 * AI-Powered Journal Article Generator - Main Backend Script
 * 
 * This script handles:
 * - Form data processing and validation
 * - Prompt construction for Gemini AI
 * - API calls to Gemini
 * - Response formatting and security
 */

// Include configuration and start session
require_once 'config.php';

// Set headers for JSON response
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Initialize response array
$response = [
    'status' => 'error',
    'message' => '',
    'article_text' => '',
    'generation_time' => 0,
    'word_count' => 0,
    'quality_score' => 0
];

try {
    // Check if request method is POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method. Only POST requests are allowed.');
    }

    // Check rate limiting
    $clientIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (!checkRateLimit($clientIP)) {
        throw new Exception('Rate limit exceeded. Please try again later.');
    }

    // Validate CSRF token if enabled
    if (CSRF_TOKEN_ENABLED && !validateCSRFToken($_POST['csrf_token'] ?? '')) {
        throw new Exception('Invalid security token. Please refresh the page and try again.');
    }

    // Start timing
    $startTime = microtime(true);

    // Get and validate form data
    $formData = validateAndSanitizeFormData($_POST);
    
    // Log the request
    logMessage("Article generation request from IP: $clientIP", 'INFO');
    logMessage("Form data: " . json_encode($formData), 'DEBUG');

    // Check if API key is valid
    if (!validateApiKey(GEMINI_API_KEY)) {
        throw new Exception('API key not configured. Please contact administrator.');
    }

    // Construct the prompt for Gemini AI
    $prompt = constructGeminiPrompt($formData);
    
    // Call Gemini API
    $aiResponse = callGeminiAPI($prompt);
    
    // Process and validate AI response
    $articleText = processAIResponse($aiResponse);
    
    // Calculate metrics
    $generationTime = round(microtime(true) - $startTime, 2);
    $wordCount = str_word_count(strip_tags($articleText));
    $qualityScore = calculateQualityScore($articleText, $formData);

    // Prepare success response
    $response = [
        'status' => 'success',
        'message' => 'Article generated successfully!',
        'article_text' => $articleText,
        'generation_time' => $generationTime,
        'word_count' => $wordCount,
        'quality_score' => $qualityScore,
        'metadata' => [
            'title' => $formData['title'],
            'keywords' => $formData['keywords'],
            'language' => $formData['language'] ?? DEFAULT_LANGUAGE,
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ];

    // Log success
    logMessage("Article generated successfully in {$generationTime}s with {$wordCount} words", 'INFO');

} catch (Exception $e) {
    // Log error
    logMessage("Error generating article: " . $e->getMessage(), 'ERROR');
    
    // Set error response
    $response['status'] = 'error';
    $response['message'] = DEBUG_MODE ? $e->getMessage() : 'An error occurred while generating the article. Please try again.';
    
    if (DEBUG_MODE) {
        $response['debug'] = [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ];
    }
} catch (Error $e) {
    // Handle fatal errors
    logMessage("Fatal error: " . $e->getMessage(), 'CRITICAL');
    
    $response['status'] = 'error';
    $response['message'] = DEBUG_MODE ? $e->getMessage() : 'A system error occurred. Please contact support.';
}

// Output JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit;

/**
 * Validate and sanitize form data
 */
function validateAndSanitizeFormData($postData) {
    $requiredFields = ['title', 'abstract', 'keywords'];
    $formData = [];
    
    // Check required fields
    foreach ($requiredFields as $field) {
        if (empty($postData[$field])) {
            throw new Exception("Required field '$field' is missing.");
        }
        $formData[$field] = sanitizeInput($postData[$field]);
    }
    
    // Validate title length
    if (strlen($formData['title']) < 10 || strlen($formData['title']) > 200) {
        throw new Exception('Title must be between 10 and 200 characters.');
    }
    
    // Validate abstract length
    $abstractWords = str_word_count($formData['abstract']);
    if ($abstractWords < MIN_ABSTRACT_WORDS || $abstractWords > MAX_ABSTRACT_WORDS) {
        throw new Exception("Abstract must be between " . MIN_ABSTRACT_WORDS . " and " . MAX_ABSTRACT_WORDS . " words.");
    }
    
    // Validate keywords
    $keywords = array_map('trim', explode(',', $formData['keywords']));
    $keywords = array_filter($keywords); // Remove empty elements
    
    if (count($keywords) < 1 || count($keywords) > MAX_KEYWORDS) {
        throw new Exception("Please provide between 1 and " . MAX_KEYWORDS . " keywords.");
    }
    
    $formData['keywords'] = implode(', ', $keywords);
    
    // Optional fields
    $formData['references'] = sanitizeInput($postData['references'] ?? '');
    $formData['language'] = sanitizeInput($postData['language'] ?? DEFAULT_LANGUAGE);
    $formData['article_length'] = sanitizeInput($postData['article_length'] ?? DEFAULT_ARTICLE_LENGTH);
    
    // Validate language
    $allowedLanguages = ['id', 'en'];
    if (!in_array($formData['language'], $allowedLanguages)) {
        $formData['language'] = DEFAULT_LANGUAGE;
    }
    
    // Validate article length
    $allowedLengths = ['short', 'medium', 'long'];
    if (!in_array($formData['article_length'], $allowedLengths)) {
        $formData['article_length'] = DEFAULT_ARTICLE_LENGTH;
    }
    
    // Handle file upload if present
    if (isset($_FILES['template']) && $_FILES['template']['error'] === UPLOAD_ERR_OK) {
        if (!validateFileUpload($_FILES['template'])) {
            throw new Exception('Invalid template file. Please check file type and size.');
        }
        $formData['template_file'] = $_FILES['template'];
    }
    
    return $formData;
}

/**
 * Construct comprehensive prompt for Gemini AI
 */
function constructGeminiPrompt($formData) {
    $language = $formData['language'] === 'id' ? 'Bahasa Indonesia' : 'English';
    $length = $formData['article_length'];
    
    // Determine target word count based on length preference
    $targetWords = [
        'short' => [800, 1200],
        'medium' => [1500, 2500],
        'long' => [3000, 5000]
    ][$length];
    
    $prompt = "Sebagai seorang penulis akademis ahli dengan pengalaman lebih dari 20 tahun dalam penulisan jurnal ilmiah, tulis sebuah artikel jurnal ilmiah yang koheren, terstruktur dengan baik, dan memenuhi standar akademis internasional berdasarkan informasi berikut. 

**INSTRUKSI KHUSUS:**
- Gunakan bahasa {$language} yang formal dan ilmiah
- Target panjang artikel: {$targetWords[0]}-{$targetWords[1]} kata
- Ikuti struktur standar artikel ilmiah yang lengkap
- Pastikan setiap bagian saling terhubung dan mengalir dengan baik
- Gunakan bahasa yang tepat untuk audiens akademis

**INFORMASI ARTIKEL:**

**Judul Artikel:** {$formData['title']}

**Abstrak:** {$formData['abstract']}

**Kata Kunci:** {$formData['keywords']}

**Referensi yang Disediakan:** " . ($formData['references'] ? $formData['references'] : 'Tidak ada referensi yang disediakan. Gunakan referensi yang relevan dan terkini.') . "

**STRUKTUR YANG HARUS DIIKUTI:**

1. **PENDAHULUAN (Introduction)**
   - Latar belakang penelitian
   - Identifikasi gap penelitian
   - Tujuan dan signifikansi penelitian
   - Hipotesis atau pertanyaan penelitian

2. **TINJAUAN PUSTAKA (Literature Review)**
   - Kajian teori yang relevan
   - Penelitian terdahulu yang terkait
   - Analisis gap penelitian
   - Kerangka konseptual

3. **METODE PENELITIAN (Research Methodology)**
   - Desain penelitian
   - Populasi dan sampel
   - Teknik pengumpulan data
   - Teknik analisis data
   - Validitas dan reliabilitas

4. **HASIL DAN PEMBAHASAN (Results and Discussion)**
   - Deskripsi hasil penelitian
   - Analisis dan interpretasi hasil
   - Perbandingan dengan penelitian terdahulu
   - Implikasi temuan

5. **KESIMPULAN (Conclusion)**
   - Ringkasan temuan utama
   - Keterbatasan penelitian
   - Rekomendasi untuk penelitian selanjutnya
   - Kontribusi terhadap bidang ilmu

**KUALITAS YANG DIMINTA:**
- Gunakan bahasa yang jelas, logis, dan mudah dipahami
- Setiap paragraf harus memiliki satu ide utama
- Gunakan transisi yang halus antar paragraf
- Pastikan konsistensi dalam penggunaan terminologi
- Gunakan kutipan yang tepat untuk mendukung argumen
- Buat daftar pustaka yang lengkap dan sesuai format akademis

**FORMAT OUTPUT:**
- Berikan artikel lengkap dengan semua bagian yang diminta
- Gunakan format yang mudah dibaca dengan pemisah bagian yang jelas
- Pastikan setiap bagian diberi label yang sesuai
- Berikan daftar pustaka di akhir artikel

**CATATAN KHUSUS:**
Artikel ini harus siap untuk submit ke jurnal ilmiah bereputasi. Pastikan kualitas akademis yang tinggi, originalitas konten, dan kepatuhan terhadap standar penulisan ilmiah internasional.";

    return $prompt;
}

/**
 * Call Gemini API
 */
function callGeminiAPI($prompt) {
    $apiKey = GEMINI_API_KEY;
    $apiUrl = GEMINI_API_URL . "?key=" . $apiKey;
    
    // Prepare request data
    $requestData = [
        'contents' => [
            [
                'parts' => [
                    [
                        'text' => $prompt
                    ]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'topK' => 40,
            'topP' => 0.95,
            'maxOutputTokens' => 8192,
            'stopSequences' => []
        ],
        'safetySettings' => [
            [
                'category' => 'HARM_CATEGORY_HARASSMENT',
                'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
            ],
            [
                'category' => 'HARM_CATEGORY_HATE_SPEECH',
                'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
            ],
            [
                'category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT',
                'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
            ],
            [
                'category' => 'HARM_CATEGORY_DANGEROUS_CONTENT',
                'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
            ]
        ]
    ];
    
    // Initialize cURL
    $ch = curl_init();
    
    // Set cURL options
    curl_setopt_array($ch, [
        CURLOPT_URL => $apiUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($requestData),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json'
        ],
        CURLOPT_TIMEOUT => API_TIMEOUT,
        CURLOPT_CONNECTTIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'AI-Journal-Generator/1.0'
    ]);
    
    // Execute cURL request
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    
    curl_close($ch);
    
    // Handle cURL errors
    if ($error) {
        throw new Exception("cURL error: $error");
    }
    
    // Handle HTTP errors
    if ($httpCode !== 200) {
        $errorData = json_decode($response, true);
        $errorMessage = $errorData['error']['message'] ?? "HTTP error $httpCode";
        throw new Exception("API error: $errorMessage");
    }
    
    // Parse response
    $responseData = json_decode($response, true);
    
    if (!$responseData) {
        throw new Exception('Invalid response from API');
    }
    
    // Check for API errors
    if (isset($responseData['error'])) {
        throw new Exception('API error: ' . $responseData['error']['message']);
    }
    
    // Extract generated text
    if (!isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
        throw new Exception('No content generated by API');
    }
    
    return $responseData['candidates'][0]['content']['parts'][0]['text'];
}

/**
 * Process and validate AI response
 */
function processAIResponse($aiResponse) {
    // Basic validation
    if (empty($aiResponse) || strlen($aiResponse) < 100) {
        throw new Exception('Generated content is too short or empty.');
    }
    
    // Clean up the response
    $cleanedResponse = trim($aiResponse);
    
    // Remove any markdown formatting if present
    $cleanedResponse = preg_replace('/```[\s\S]*?```/', '', $cleanedResponse);
    
    // Ensure proper structure
    if (!preg_match('/(pendahuluan|introduction|tinjauan|literature|metode|methodology|hasil|results|kesimpulan|conclusion)/i', $cleanedResponse)) {
        throw new Exception('Generated content does not follow required academic structure.');
    }
    
    return $cleanedResponse;
}

/**
 * Calculate quality score for generated content
 */
function calculateQualityScore($content, $formData) {
    $score = 0;
    
    // Check word count
    $wordCount = str_word_count($content);
    if ($wordCount >= 800 && $wordCount <= 5000) {
        $score += 20;
    }
    
    // Check structure completeness
    $requiredSections = ['pendahuluan', 'tinjauan', 'metode', 'hasil', 'kesimpulan'];
    $contentLower = strtolower($content);
    foreach ($requiredSections as $section) {
        if (strpos($contentLower, $section) !== false) {
            $score += 15;
        }
    }
    
    // Check for academic language indicators
    $academicTerms = ['penelitian', 'metodologi', 'analisis', 'signifikansi', 'implikasi'];
    foreach ($academicTerms as $term) {
        if (strpos($contentLower, $term) !== false) {
            $score += 5;
        }
    }
    
    // Check for references
    if (preg_match('/\d+\.\s*[A-Z][^.]*\./', $content)) {
        $score += 10;
    }
    
    // Normalize score to 0-100 range
    $score = min(100, max(0, $score));
    
    return $score;
}
?>