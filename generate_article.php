<?php
/**
 * AI-Powered Journal Article Generator - Main Backend Script
 * This script handles form data, constructs prompts, and calls Gemini AI API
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
    
    // Validate and sanitize input data
    $inputData = validateAndSanitizeInput();
    
    // Validate required fields
    if (!validateRequiredFields($inputData)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => ERROR_MESSAGES['INVALID_INPUT']
        ]);
        exit();
    }
    
    // Handle file upload if present
    $templateContent = '';
    if (isset($_FILES['template']) && $_FILES['template']['error'] === UPLOAD_ERR_OK) {
        $fileValidation = validateFileUpload($_FILES['template']);
        if (!$fileValidation['valid']) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => $fileValidation['message']
            ]);
            exit();
        }
        
        // For now, we'll just note that a template was uploaded
        // Full template parsing would require additional libraries
        $templateContent = "Template file uploaded: " . $_FILES['template']['name'];
    }
    
    // Construct the prompt for Gemini AI
    $prompt = constructArticlePrompt($inputData, $templateContent);
    
    // Generate article using Gemini AI
    $generatedArticle = callGeminiAPI($prompt);
    
    if ($generatedArticle === false) {
        throw new Exception(ERROR_MESSAGES['API_ERROR']);
    }
    
    // Return successful response
    echo json_encode([
        'status' => 'success',
        'article_text' => $generatedArticle,
        'word_count' => str_word_count($generatedArticle),
        'generated_at' => date('Y-m-d H:i:s'),
        'template_used' => !empty($templateContent)
    ]);
    
} catch (Exception $e) {
    logError('Generate Article Error', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'ip' => $clientIP ?? 'unknown'
    ]);
    
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => isDebugMode() ? $e->getMessage() : ERROR_MESSAGES['SERVER_ERROR']
    ]);
}

/**
 * Validate and sanitize all input data
 */
function validateAndSanitizeInput() {
    $data = [];
    
    // Get data from POST (form-data or JSON)
    if (isset($_POST['title'])) {
        // Form data
        $data['title'] = sanitizeInput($_POST['title'] ?? '');
        $data['abstract'] = sanitizeInput($_POST['abstract'] ?? '');
        $data['keywords'] = sanitizeInput($_POST['keywords'] ?? '');
        $data['references'] = sanitizeInput($_POST['references'] ?? '');
    } else {
        // JSON data
        $jsonInput = file_get_contents('php://input');
        $decodedData = json_decode($jsonInput, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON input');
        }
        
        $data['title'] = sanitizeInput($decodedData['title'] ?? '');
        $data['abstract'] = sanitizeInput($decodedData['abstract'] ?? '');
        $data['keywords'] = sanitizeInput($decodedData['keywords'] ?? '');
        $data['references'] = sanitizeInput($decodedData['references'] ?? '');
    }
    
    return $data;
}

/**
 * Validate required fields
 */
function validateRequiredFields($data) {
    $requiredFields = ['title', 'abstract', 'keywords'];
    
    foreach ($requiredFields as $field) {
        if (empty($data[$field]) || strlen($data[$field]) < 3) {
            return false;
        }
    }
    
    // Additional validations
    if (strlen($data['title']) < 5) {
        return false;
    }
    
    if (strlen($data['abstract']) < 50) {
        return false;
    }
    
    // Check if keywords contain at least 2 items
    $keywords = explode(',', $data['keywords']);
    if (count($keywords) < 2) {
        return false;
    }
    
    return true;
}

/**
 * Construct the article generation prompt
 */
function constructArticlePrompt($data, $templateContent = '') {
    $prompt = ARTICLE_PROMPT_TEMPLATE;
    
    // Replace placeholders with actual data
    $prompt = str_replace('{TITLE}', $data['title'], $prompt);
    $prompt = str_replace('{ABSTRACT}', $data['abstract'], $prompt);
    $prompt = str_replace('{KEYWORDS}', $data['keywords'], $prompt);
    
    // Handle references
    $references = $data['references'];
    if (empty($references)) {
        $references = "Tidak ada referensi spesifik yang diberikan. Gunakan referensi umum yang relevan dengan topik dan pastikan untuk mencantumkannya dalam format APA yang benar.";
    }
    $prompt = str_replace('{REFERENCES}', $references, $prompt);
    
    // Add template information if available
    if (!empty($templateContent)) {
        $prompt .= "\n\nCATATAN TEMPLATE: " . $templateContent;
    }
    
    // Add additional instructions based on the field/topic
    $keywords = strtolower($data['keywords']);
    if (strpos($keywords, 'teknologi') !== false || strpos($keywords, 'artificial intelligence') !== false || strpos($keywords, 'machine learning') !== false) {
        $prompt .= "\n\nINSTRUKSI TAMBAHAN: Karena ini adalah topik teknologi, pastikan untuk:\n";
        $prompt .= "- Jelaskan aspek teknis dengan detail yang memadai\n";
        $prompt .= "- Sertakan diagram atau pseudocode jika relevan (dalam bentuk deskripsi)\n";
        $prompt .= "- Diskusikan implikasi etis dan sosial dari teknologi yang dibahas\n";
        $prompt .= "- Bandingkan dengan teknologi atau metode alternatif\n";
    } elseif (strpos($keywords, 'sosial') !== false || strpos($keywords, 'masyarakat') !== false) {
        $prompt .= "\n\nINSTRUKSI TAMBAHAN: Karena ini adalah topik sosial, pastikan untuk:\n";
        $prompt .= "- Gunakan pendekatan multidisipliner\n";
        $prompt .= "- Sertakan perspektif dari berbagai stakeholder\n";
        $prompt .= "- Diskusikan implikasi kebijakan publik\n";
        $prompt .= "- Pertimbangkan aspek budaya dan konteks lokal\n";
    }
    
    return $prompt;
}

/**
 * Call Gemini AI API to generate article
 */
function callGeminiAPI($prompt) {
    // Check if API key is configured
    if (GEMINI_API_KEY === 'YOUR_GEMINI_API_KEY_HERE') {
        throw new Exception('Gemini API key not configured. Please set your API key in config.php');
    }
    
    // Prepare the request payload
    $payload = [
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
        CURLOPT_URL => GEMINI_API_URL . '?key=' . GEMINI_API_KEY,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT => 120, // 2 minutes timeout
        CURLOPT_CONNECTTIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'AI-Article-Generator/1.0'
    ]);
    
    // Execute request
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    
    curl_close($ch);
    
    // Check for cURL errors
    if ($curlError) {
        logError('cURL Error', ['error' => $curlError]);
        return false;
    }
    
    // Check HTTP status code
    if ($httpCode !== 200) {
        logError('Gemini API HTTP Error', [
            'http_code' => $httpCode,
            'response' => $response
        ]);
        return false;
    }
    
    // Parse response
    $responseData = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        logError('JSON Decode Error', ['response' => $response]);
        return false;
    }
    
    // Extract generated text
    if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
        $generatedText = $responseData['candidates'][0]['content']['parts'][0]['text'];
        
        // Clean up the generated text
        $generatedText = cleanGeneratedText($generatedText);
        
        return $generatedText;
    } else {
        logError('Unexpected API Response Structure', ['response' => $responseData]);
        return false;
    }
}

/**
 * Clean and format the generated text
 */
function cleanGeneratedText($text) {
    // Remove excessive whitespace
    $text = preg_replace('/\s+/', ' ', $text);
    
    // Fix line breaks
    $text = str_replace(['\n', '\\n'], "\n", $text);
    
    // Ensure proper paragraph breaks
    $text = preg_replace('/\n\s*\n/', "\n\n", $text);
    
    // Trim and return
    return trim($text);
}

/**
 * Log request for analytics (optional)
 */
function logRequest($data) {
    if (!isDebugMode()) {
        return;
    }
    
    $logData = [
        'timestamp' => date('Y-m-d H:i:s'),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'title_length' => strlen($data['title']),
        'abstract_length' => strlen($data['abstract']),
        'keywords_count' => count(explode(',', $data['keywords'])),
        'has_references' => !empty($data['references']),
        'has_template' => isset($_FILES['template']) && $_FILES['template']['error'] === UPLOAD_ERR_OK
    ];
    
    $logFile = sys_get_temp_dir() . '/article_generator_requests.log';
    file_put_contents($logFile, json_encode($logData) . "\n", FILE_APPEND | LOCK_EX);
}

?>