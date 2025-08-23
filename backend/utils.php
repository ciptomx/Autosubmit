<?php

function respond_json($status, $payload = []) {
    header('Content-Type: application/json');
    $body = array_merge(['status' => $status], $payload);
    echo json_encode($body);
    exit;
}

function sanitize_text($value) {
    if ($value === null) return '';
    $value = str_replace("\0", '', (string)$value);
    $value = trim($value);
    // Strip HTML tags and normalize whitespace
    $value = strip_tags($value);
    $value = preg_replace('/[\r\t]+/', ' ', $value);
    return $value;
}

function read_post_input() {
    $contentType = isset($_SERVER['CONTENT_TYPE']) ? strtolower($_SERVER['CONTENT_TYPE']) : '';
    if (strpos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }
    return $_POST;
}

function validate_required(array $data, array $requiredKeys) {
    $missing = [];
    foreach ($requiredKeys as $key) {
        if (!isset($data[$key]) || trim((string)$data[$key]) === '') {
            $missing[] = $key;
        }
    }
    return $missing;
}

function http_get($url, $headers = []) {
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36',
        ]);
        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($response === false) {
            throw new RuntimeException('HTTP GET error: ' . $err);
        }
        return [$status, $response];
    }

    // Fallback to file_get_contents
    $opts = [
        'http' => [
            'method' => 'GET',
            'timeout' => 20,
            'header' => implode("\r\n", array_merge($headers, [
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome Safari',
                'Accept: */*'
            ]))
        ]
    ];
    $context = stream_context_create($opts);
    $response = @file_get_contents($url, false, $context);
    if ($response === false) {
        throw new RuntimeException('HTTP GET failed');
    }
    // Parse status from $http_response_header if available
    $status = 200;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int)$m[1];
    }
    return [$status, $response];
}

function http_post_json($url, $payload, $headers = []) {
    $json = json_encode($payload);
    if (function_exists('curl_init')) {
        $ch = curl_init();
        $headers = array_merge(['Content-Type: application/json'], $headers);
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($response === false) {
            throw new RuntimeException('HTTP POST error: ' . $err);
        }
        return [$status, $response];
    }

    // Fallback
    $headers = array_merge(['Content-Type: application/json'], $headers);
    $opts = [
        'http' => [
            'method' => 'POST',
            'timeout' => 60,
            'content' => $json,
            'header' => implode("\r\n", $headers)
        ]
    ];
    $context = stream_context_create($opts);
    $response = @file_get_contents($url, false, $context);
    if ($response === false) {
        throw new RuntimeException('HTTP POST failed');
    }
    $status = 200;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int)$m[1];
    }
    return [$status, $response];
}

function searchReferences($keywords) {
    $keywords = sanitize_text($keywords);
    if ($keywords === '') return [];

    $results = [];

    // Semantic Scholar first (more stable)
    try {
        $sem = search_semantic_scholar($keywords, 5);
        $results = array_merge($results, $sem);
    } catch (Throwable $e) {
        // ignore
    }

    // Google Scholar scraping (best effort)
    try {
        $gs = search_google_scholar($keywords, 5);
        $results = array_merge($results, $gs);
    } catch (Throwable $e) {
        // ignore scraping errors
    }

    // Deduplicate by title + year
    $seen = [];
    $unique = [];
    foreach ($results as $item) {
        $key = strtolower(($item['title'] ?? '') . '|' . ($item['year'] ?? ''));
        if ($key && !isset($seen[$key])) {
            $unique[] = $item;
            $seen[$key] = true;
        }
    }

    return $unique;
}

function search_semantic_scholar($query, $limit = 5) {
    if (!defined('SEMANTIC_SCHOLAR_BASE')) {
        define('SEMANTIC_SCHOLAR_BASE', 'https://api.semanticscholar.org/graph/v1');
    }
    $url = SEMANTIC_SCHOLAR_BASE . '/paper/search?query=' . rawurlencode($query) . '&limit=' . intval($limit) . '&fields=title,authors,year,abstract';
    [$status, $body] = http_get($url, ['Accept: application/json']);
    if ($status < 200 || $status >= 300) return [];
    $data = json_decode($body, true);
    $items = $data['data'] ?? [];
    $out = [];
    foreach ($items as $p) {
        $out[] = [
            'title' => $p['title'] ?? '',
            'authors' => array_values(array_filter(array_map(function ($a) { return $a['name'] ?? null; }, $p['authors'] ?? []))),
            'year' => isset($p['year']) ? intval($p['year']) : null,
            'abstract' => $p['abstract'] ?? null,
            'source' => 'Semantic Scholar',
        ];
    }
    return $out;
}

function search_google_scholar($query, $limit = 5) {
    $url = 'https://scholar.google.com/scholar?hl=en&q=' . rawurlencode($query);
    [$status, $html] = http_get($url, [
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
    ]);
    if ($status !== 200) return [];

    if (!class_exists('DOMDocument') || !class_exists('DOMXPath')) {
        return [];
    }

    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML($html);
    libxml_clear_errors();

    $xpath = new DOMXPath($dom);
    $nodes = $xpath->query("//div[contains(@class,'gs_ri')]");
    $out = [];
    $count = 0;
    foreach ($nodes as $node) {
        if ($count >= $limit) break;
        $titleNode = $xpath->query(".//h3[contains(@class,'gs_rt')]", $node)->item(0);
        $metaNode = $xpath->query(".//div[contains(@class,'gs_a')]", $node)->item(0);
        $absNode = $xpath->query(".//div[contains(@class,'gs_rs')]", $node)->item(0);

        $title = '';
        if ($titleNode) {
            $title = trim($titleNode->textContent);
        }
        $meta = $metaNode ? trim($metaNode->textContent) : '';
        $abstract = $absNode ? trim($absNode->textContent) : '';

        // Parse authors and year from meta like: "A Author, B Author - Journal, 2021 - domain"
        $authors = [];
        $year = null;
        if ($meta) {
            if (preg_match('/(\d{4})/', $meta, $m)) {
                $year = intval($m[1]);
            }
            // authors part before the dash
            $parts = explode('-', $meta, 2);
            $authorsPart = trim($parts[0] ?? '');
            if ($authorsPart) {
                $authors = array_map('trim', preg_split('/,| and /i', $authorsPart));
            }
        }

        if ($title) {
            $out[] = [
                'title' => $title,
                'authors' => $authors,
                'year' => $year,
                'abstract' => $abstract ?: null,
                'source' => 'Google Scholar',
            ];
            $count++;
        }
    }

    return $out;
}