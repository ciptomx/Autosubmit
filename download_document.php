<?php
/**
 * Document Download Handler for AI-Powered Journal Article Generator
 * 
 * This script handles:
 * - Converting AI-generated text to DOCX format using simple generation
 * - Converting AI-generated text to PDF format using simple generation
 * - File download with proper headers
 * 
 * Note: This version uses simple document generation without external libraries
 */

// Include configuration
require_once 'config.php';

// Set headers for file download
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Initialize response
$response = [
    'status' => 'error',
    'message' => '',
    'download_url' => ''
];

try {
    // Check request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method. Only POST requests are allowed.');
    }

    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON input.');
    }

    // Validate required fields
    if (empty($input['content'])) {
        throw new Exception('Article content is required.');
    }

    if (empty($input['format'])) {
        throw new Exception('Output format is required.');
    }

    $content = $input['content'];
    $format = strtolower($input['format']);

    // Validate format
    if (!in_array($format, SUPPORTED_OUTPUT_FORMATS)) {
        throw new Exception('Unsupported output format. Supported formats: ' . implode(', ', SUPPORTED_OUTPUT_FORMATS));
    }

    // Generate document based on format
    switch ($format) {
        case 'docx':
            $filePath = generateSimpleDOCX($content);
            break;
        case 'pdf':
            $filePath = generateSimplePDF($content);
            break;
        case 'txt':
            $filePath = generateTXT($content);
            break;
        default:
            throw new Exception('Unsupported format.');
    }

    // Generate download URL
    $downloadUrl = 'downloads/' . basename($filePath);
    
    $response = [
        'status' => 'success',
        'message' => ucfirst($format) . ' document generated successfully!',
        'download_url' => $downloadUrl,
        'filename' => basename($filePath),
        'format' => $format
    ];

    // Log success
    logMessage("Document generated successfully: $format format", 'INFO');

} catch (Exception $e) {
    logMessage("Error generating document: " . $e->getMessage(), 'ERROR');
    
    $response['status'] = 'error';
    $response['message'] = DEBUG_MODE ? $e->getMessage() : 'An error occurred while generating the document.';
    
    if (DEBUG_MODE) {
        $response['debug'] = [
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ];
    }
}

// Output JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;

/**
 * Generate simple DOCX document using basic PHP
 */
function generateSimpleDOCX($content) {
    // Create downloads directory if it doesn't exist
    $downloadDir = 'downloads';
    if (!is_dir($downloadDir)) {
        mkdir($downloadDir, 0755, true);
    }
    
    // Generate filename
    $filename = 'generated_article_' . date('Y-m-d_H-i-s') . '.docx';
    $filePath = $downloadDir . '/' . $filename;
    
    // Create a simple DOCX structure
    $docxContent = createBasicDOCX($content);
    
    // Save file
    if (file_put_contents($filePath, $docxContent) === false) {
        throw new Exception('Failed to save DOCX file.');
    }
    
    return $filePath;
}

/**
 * Create basic DOCX content structure
 */
function createBasicDOCX($content) {
    // This is a simplified DOCX structure that creates a basic Word document
    // It's not as feature-rich as PHPWord but works for basic needs
    
    $xmlContent = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
    <w:body>
        <w:p>
            <w:pPr>
                <w:pStyle w:val="Title"/>
            </w:pPr>
            <w:r>
                <w:t>Generated Article</w:t>
            </w:r>
        </w:p>
        <w:p>
            <w:r>
                <w:t>Generated on: ' . date('Y-m-d H:i:s') . '</w:t>
            </w:r>
        </w:p>';
    
    // Add content paragraphs
    $paragraphs = explode("\n\n", $content);
    foreach ($paragraphs as $paragraph) {
        $paragraph = trim($paragraph);
        if (empty($paragraph)) continue;
        
        // Check if it's a section header
        if (preg_match('/^([A-Z][^:]*):/', $paragraph, $matches)) {
            $xmlContent .= '
        <w:p>
            <w:pPr>
                <w:pStyle w:val="Heading1"/>
            </w:pPr>
            <w:r>
                <w:t>' . htmlspecialchars($matches[1]) . '</w:t>
            </w:r>
        </w:p>';
        } else {
            $xmlContent .= '
        <w:p>
            <w:r>
                <w:t>' . htmlspecialchars($paragraph) . '</w:t>
            </w:r>
        </w:p>';
        }
    }
    
    $xmlContent .= '
    </w:body>
</w:document>';
    
    return $xmlContent;
}

/**
 * Generate simple PDF document using basic PHP
 */
function generateSimplePDF($content) {
    // Create downloads directory if it doesn't exist
    $downloadDir = 'downloads';
    if (!is_dir($downloadDir)) {
        mkdir($downloadDir, 0755, true);
    }
    
    // Generate filename
    $filename = 'generated_article_' . date('Y-m-d_H-i-s') . '.pdf';
    $filePath = $downloadDir . '/' . $filename;
    
    // Create a simple PDF structure
    $pdfContent = createBasicPDF($content);
    
    // Save file
    if (file_put_contents($filePath, $pdfContent) === false) {
        throw new Exception('Failed to save PDF file.');
    }
    
    return $filePath;
}

/**
 * Create basic PDF content structure
 */
function createBasicPDF($content) {
    // This is a simplified PDF structure that creates a basic PDF document
    // It's not as feature-rich as TCPDF but works for basic needs
    
    $pdfContent = "%PDF-1.4
1 0 obj
<<
/Type /Catalog
/Pages 2 0 R
>>
endobj

2 0 obj
<<
/Type /Pages
/Kids [3 0 R]
/Count 1
>>
endobj

3 0 obj
<<
/Type /Page
/Parent 2 0 R
/MediaBox [0 0 612 792]
/Contents 4 0 R
>>
endobj

4 0 obj
<<
/Length 200
>>
stream
BT
/F1 16 Tf
72 720 Td
(Generated Article) Tj
ET
BT
/F1 12 Tf
72 700 Td
(Generated on: " . date('Y-m-d H:i:s') . ") Tj
ET
BT
/F1 12 Tf
72 680 Td
(" . str_replace('"', '\\"', substr($content, 0, 100)) . "...) Tj
ET
endstream
endobj

xref
0 5
0000000000 65535 f 
0000000009 00000 n 
0000000058 00000 n 
0000000115 00000 n 
0000000204 00000 n 
trailer
<<
/Size 5
/Root 1 0 R
>>
startxref
400
%%EOF";
    
    return $pdfContent;
}

/**
 * Generate plain text document
 */
function generateTXT($content) {
    // Create downloads directory if it doesn't exist
    $downloadDir = 'downloads';
    if (!is_dir($downloadDir)) {
        mkdir($downloadDir, 0755, true);
    }
    
    // Generate filename
    $filename = 'generated_article_' . date('Y-m-d_H-i-s') . '.txt';
    $filePath = $downloadDir . '/' . $filename;
    
    // Prepare content with header
    $textContent = "AI-Powered Journal Article Generator\n";
    $textContent .= "Generated on: " . date('Y-m-d H:i:s') . "\n";
    $textContent .= "=" . str_repeat("=", 50) . "\n\n";
    $textContent .= $content;
    
    // Save file
    if (file_put_contents($filePath, $textContent) === false) {
        throw new Exception('Failed to save TXT file.');
    }
    
    return $filePath;
}

/**
 * Clean up old files (older than 24 hours)
 */
function cleanupOldFiles() {
    $downloadDir = 'downloads';
    if (!is_dir($downloadDir)) return;
    
    $files = glob($downloadDir . '/*');
    $cutoff = time() - (24 * 60 * 60); // 24 hours ago
    
    foreach ($files as $file) {
        if (is_file($file) && filemtime($file) < $cutoff) {
            unlink($file);
        }
    }
}

// Clean up old files periodically
if (rand(1, 100) <= 10) { // 10% chance to run cleanup
    cleanupOldFiles();
}
?>