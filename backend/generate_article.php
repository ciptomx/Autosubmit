<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/utils.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    respond_json('error', ['message' => 'Method not allowed']);
}

if (!GEMINI_API_KEY) {
    http_response_code(500);
    respond_json('error', ['message' => 'Server not configured: missing GEMINI_API_KEY']);
}

$data = read_post_input();

$judul = sanitize_text($data['judul'] ?? '');
$abstrak = sanitize_text($data['abstrak'] ?? '');
$kata_kunci = sanitize_text($data['kata_kunci'] ?? '');
$referensi = sanitize_text($data['referensi'] ?? '');

$missing = validate_required([
    'judul' => $judul,
    'abstrak' => $abstrak,
    'kata_kunci' => $kata_kunci,
    'referensi' => $referensi,
], ['judul','abstrak','kata_kunci','referensi']);

if (!empty($missing)) {
    http_response_code(400);
    respond_json('error', ['message' => 'Field wajib: ' . implode(', ', $missing)]);
}

// Optional: basic validation for uploaded template (not used for v1)
if (!empty($_FILES['template']) && is_uploaded_file($_FILES['template']['tmp_name'])) {
    $filename = $_FILES['template']['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (!in_array($ext, ['doc', 'docx', 'pdf'])) {
        http_response_code(400);
        respond_json('error', ['message' => 'Format template tidak didukung']);
    }
    // For now we do not process the template file
}

// Fetch additional references automatically
$autoRefs = [];
try {
    $autoRefs = searchReferences($kata_kunci);
} catch (Throwable $e) {
    $autoRefs = [];
}

$autoRefsText = '';
if (!empty($autoRefs)) {
    $lines = [];
    foreach ($autoRefs as $r) {
        $title = $r['title'] ?? '';
        $authors = !empty($r['authors']) ? implode(', ', $r['authors']) : '';
        $year = $r['year'] ?? '';
        $abstract = $r['abstract'] ?? '';
        $lines[] = trim("- {$title} ({$year}). {$authors}. " . ($abstract ? "Abstrak: {$abstract}" : ''));
    }
    $autoRefsText = implode("\n", $lines);
}

$prompt = "Sebagai seorang penulis akademis ahli, tulis sebuah artikel jurnal ilmiah yang koheren dan terstruktur dengan baik berdasarkan informasi berikut. Ikuti struktur umum sebuah artikel ilmiah (Pendahuluan, Tinjauan Pustaka, Metode Penelitian, Hasil dan Pembahasan, Kesimpulan).\n\n" .
"**Judul:** {$judul}\n\n" .
"**Abstrak:** {$abstrak}\n\n" .
"**Kata Kunci:** {$kata_kunci}\n\n" .
"**Gunakan Referensi Berikut sebagai Dasar Utama Tulisan:**\n{$referensi}\n\n" .
($autoRefsText ? ("Tambahan referensi yang ditemukan secara otomatis (opsional untuk dirujuk):\n{$autoRefsText}\n\n") : '') .
"Pastikan untuk mengutip referensi yang diberikan di dalam teks jika relevan dan buat daftar pustaka di akhir. Bahasa yang digunakan harus formal dan ilmiah.";

// Call Gemini API
$url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode(GEMINI_MODEL) . ':generateContent?key=' . rawurlencode(GEMINI_API_KEY);
$payload = [
    'contents' => [
        [
            'role' => 'user',
            'parts' => [ ['text' => $prompt] ]
        ]
    ]
];

try {
    [$status, $body] = http_post_json($url, $payload);
    if ($status < 200 || $status >= 300) {
        http_response_code(502);
        respond_json('error', ['message' => 'Gagal menghubungi layanan AI', 'details' => $body]);
    }
    $resp = json_decode($body, true);
    $articleText = '';
    if (isset($resp['candidates'][0]['content']['parts'][0]['text'])) {
        $articleText = $resp['candidates'][0]['content']['parts'][0]['text'];
    } elseif (isset($resp['output_text'])) {
        $articleText = $resp['output_text'];
    }

    if (!$articleText) {
        http_response_code(500);
        respond_json('error', ['message' => 'Respons AI tidak valid']);
    }

    respond_json('success', ['article_text' => $articleText]);
} catch (Throwable $e) {
    http_response_code(500);
    respond_json('error', ['message' => 'Kesalahan server: ' . $e->getMessage()]);
}