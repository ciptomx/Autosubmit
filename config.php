<?php
/**
 * Configuration file for AI-Powered Journal Article Generator
 * Store sensitive data like API keys here
 */

// ===== API Configuration =====
// Gemini API Configuration
define('GEMINI_API_KEY', 'YOUR_GEMINI_API_KEY_HERE'); // Replace with your actual Gemini API key
define('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash-latest:generateContent');

// Semantic Scholar API (no key required, but has rate limits)
define('SEMANTIC_SCHOLAR_API_URL', 'https://api.semanticscholar.org/graph/v1/paper/search');

// ===== Security Settings =====
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB max file upload
define('ALLOWED_FILE_TYPES', ['doc', 'docx', 'pdf']);
define('MAX_REQUEST_LENGTH', 50000); // Maximum characters in request
define('RATE_LIMIT_REQUESTS', 10); // Max requests per hour per IP
define('RATE_LIMIT_WINDOW', 3600); // Rate limit window in seconds

// ===== Application Settings =====
define('APP_NAME', 'AI-Powered Journal Article Generator');
define('APP_VERSION', '1.0.0');
define('DEBUG_MODE', false); // Set to true for development

// ===== Database Configuration (if needed for logging/rate limiting) =====
define('DB_HOST', 'localhost');
define('DB_NAME', 'article_generator');
define('DB_USER', 'root');
define('DB_PASS', '');

// ===== CORS Settings =====
define('ALLOWED_ORIGINS', [
    'http://localhost',
    'http://127.0.0.1',
    'https://yourdomain.com' // Add your production domain
]);

// ===== Error Messages =====
define('ERROR_MESSAGES', [
    'INVALID_INPUT' => 'Input tidak valid. Pastikan semua field wajib terisi.',
    'FILE_TOO_LARGE' => 'File terlalu besar. Maksimal ukuran file adalah 10MB.',
    'INVALID_FILE_TYPE' => 'Tipe file tidak didukung. Gunakan .doc, .docx, atau .pdf.',
    'API_ERROR' => 'Terjadi kesalahan saat menghubungi layanan AI. Silakan coba lagi.',
    'RATE_LIMIT' => 'Terlalu banyak permintaan. Silakan tunggu beberapa saat.',
    'SERVER_ERROR' => 'Terjadi kesalahan server. Silakan coba lagi nanti.'
]);

// ===== Prompt Templates =====
define('ARTICLE_PROMPT_TEMPLATE', '
Sebagai seorang penulis akademis ahli dengan pengalaman lebih dari 15 tahun dalam penulisan jurnal ilmiah, tulis sebuah artikel jurnal ilmiah yang komprehensif, koheren, dan terstruktur dengan baik berdasarkan informasi berikut.

INSTRUKSI PENULISAN:
1. Ikuti struktur standar artikel ilmiah: Pendahuluan, Tinjauan Pustaka, Metodologi, Hasil dan Pembahasan, Kesimpulan
2. Gunakan bahasa formal dan ilmiah yang sesuai dengan standar akademis
3. Pastikan setiap bagian memiliki alur logis dan kohesif
4. Gunakan referensi yang diberikan secara tepat dan relevan
5. Buat artikel dengan panjang minimal 3000-4000 kata
6. Tambahkan sub-judul yang jelas untuk setiap bagian
7. Pastikan ada transisi yang smooth antar paragraf dan bagian

INFORMASI ARTIKEL:
**Judul:** {TITLE}

**Abstrak:** {ABSTRACT}

**Kata Kunci:** {KEYWORDS}

**Referensi yang Harus Digunakan:**
{REFERENCES}

STRUKTUR YANG HARUS DIIKUTI:

1. **PENDAHULUAN**
   - Latar belakang masalah
   - Gap penelitian yang akan diisi
   - Tujuan penelitian
   - Kontribusi penelitian

2. **TINJAUAN PUSTAKA**
   - Review literatur terkait
   - Teori-teori yang mendukung
   - State of the art dalam bidang ini
   - Posisi penelitian ini dalam konteks literatur yang ada

3. **METODOLOGI**
   - Pendekatan penelitian yang digunakan
   - Metode pengumpulan data
   - Teknik analisis
   - Validitas dan reliabilitas

4. **HASIL DAN PEMBAHASAN**
   - Presentasi hasil penelitian
   - Analisis mendalam
   - Diskusi implikasi temuan
   - Perbandingan dengan penelitian sebelumnya

5. **KESIMPULAN**
   - Ringkasan temuan utama
   - Implikasi teoritis dan praktis
   - Keterbatasan penelitian
   - Saran untuk penelitian masa depan

6. **DAFTAR PUSTAKA**
   - Format semua referensi dengan konsisten (APA Style)
   - Pastikan semua referensi yang dikutip dalam teks tercantum di sini

CATATAN PENTING:
- Pastikan untuk mengutip referensi yang diberikan di dalam teks menggunakan format (Author, Year)
- Buat konten yang original dan tidak plagiat
- Gunakan terminologi yang tepat sesuai bidang keilmuan
- Pastikan artikel memiliki nilai akademis yang tinggi dan dapat dipublikasikan di jurnal bereputasi
');

// ===== Utility Functions =====
function getConfig($key, $default = null) {
    return defined($key) ? constant($key) : $default;
}

function isDebugMode() {
    return getConfig('DEBUG_MODE', false);
}

function logError($message, $context = []) {
    if (isDebugMode()) {
        error_log(date('Y-m-d H:i:s') . ' - ' . $message . ' - ' . json_encode($context));
    }
}

// ===== Security Functions =====
function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function validateFileUpload($file) {
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['valid' => true, 'message' => 'No file uploaded'];
    }
    
    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['valid' => false, 'message' => ERROR_MESSAGES['FILE_TOO_LARGE']];
    }
    
    // Check file type
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExtension, ALLOWED_FILE_TYPES)) {
        return ['valid' => false, 'message' => ERROR_MESSAGES['INVALID_FILE_TYPE']];
    }
    
    // Check if file is actually uploaded
    if (!is_uploaded_file($file['tmp_name'])) {
        return ['valid' => false, 'message' => 'Invalid file upload'];
    }
    
    return ['valid' => true, 'message' => 'File is valid'];
}

// ===== CORS Headers =====
function setCORSHeaders() {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (in_array($origin, ALLOWED_ORIGINS)) {
        header("Access-Control-Allow-Origin: $origin");
    }
    header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    header("Access-Control-Max-Age: 86400");
}

// ===== Rate Limiting (Simple file-based) =====
function checkRateLimit($ip) {
    $rateLimitFile = sys_get_temp_dir() . '/rate_limit_' . md5($ip) . '.json';
    $currentTime = time();
    
    if (file_exists($rateLimitFile)) {
        $data = json_decode(file_get_contents($rateLimitFile), true);
        
        // Clean old entries
        $data['requests'] = array_filter($data['requests'], function($timestamp) use ($currentTime) {
            return ($currentTime - $timestamp) < RATE_LIMIT_WINDOW;
        });
        
        // Check if rate limit exceeded
        if (count($data['requests']) >= RATE_LIMIT_REQUESTS) {
            return false;
        }
    } else {
        $data = ['requests' => []];
    }
    
    // Add current request
    $data['requests'][] = $currentTime;
    file_put_contents($rateLimitFile, json_encode($data));
    
    return true;
}

// Initialize error reporting based on debug mode
if (isDebugMode()) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set default timezone
date_default_timezone_set('Asia/Jakarta');

?>