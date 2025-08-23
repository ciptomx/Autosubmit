<?php
/**
 * AI-Powered Journal Article Generator - Document Download Script
 * This script generates DOCX and PDF files from article content
 */

require_once 'config.php';
require_once 'lib/SimpleDocx.php';
require_once 'lib/SimplePdf.php';

// Set CORS headers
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
    // Get input data
    $jsonInput = file_get_contents('php://input');
    $data = json_decode($jsonInput, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON input');
    }
    
    // Validate required fields
    if (empty($data['content'])) {
        throw new Exception('Content is required');
    }
    
    $content = $data['content'];
    $format = $data['format'] ?? 'docx';
    $filename = $data['filename'] ?? 'artikel_jurnal_' . date('YmdHis');
    
    // Generate document based on format
    switch ($format) {
        case 'docx':
            generateDOCXWithLibrary($content, $filename);
            break;
        case 'pdf':
            generatePDFWithLibrary($content, $filename);
            break;
        default:
            throw new Exception('Unsupported format. Use "docx" or "pdf".');
    }
    
} catch (Exception $e) {
    logError('Document Generation Error', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
    
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => isDebugMode() ? $e->getMessage() : ERROR_MESSAGES['SERVER_ERROR']
    ]);
}

/**
 * Generate DOCX document using internal library
 */
function generateDOCXWithLibrary($content, $filename) {
    $docx = new SimpleDocx();
    
    // Parse content and add to document
    $sections = explode("\n\n", $content);
    $isFirstSection = true;
    
    foreach ($sections as $section) {
        $section = trim($section);
        if (empty($section)) continue;
        
        // Detect if it's a title (first section or all caps)
        if ($isFirstSection || preg_match('/^[A-Z\s]+$/', $section)) {
            if ($isFirstSection) {
                $docx->addTitle($section);
                $isFirstSection = false;
            } else {
                $docx->addHeading($section, 1);
            }
        }
        // Detect if it's a heading (starts with number)
        elseif (preg_match('/^\d+\./', $section)) {
            $docx->addHeading($section, 2);
        }
        // Regular paragraph
        else {
            $docx->addParagraph($section);
        }
    }
    
    // Save and send to browser
    $tempFile = sys_get_temp_dir() . '/' . $filename;
    $docx->save($tempFile);
    
    sendFileToClient($tempFile, $filename, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    unlink($tempFile);
}

/**
 * Generate PDF document using internal library
 */
function generatePDFWithLibrary($content, $filename) {
    $pdf = new SimplePdf();
    
    // Parse content and add to document
    $sections = explode("\n\n", $content);
    $isFirstSection = true;
    
    foreach ($sections as $section) {
        $section = trim($section);
        if (empty($section)) continue;
        
        // Detect if it's a title (first section or all caps)
        if ($isFirstSection || preg_match('/^[A-Z\s]+$/', $section)) {
            if ($isFirstSection) {
                $pdf->addTitle($section);
                $isFirstSection = false;
            } else {
                $pdf->addHeading($section, 1);
            }
        }
        // Detect if it's a heading (starts with number)
        elseif (preg_match('/^\d+\./', $section)) {
            $pdf->addHeading($section, 2);
        }
        // Regular paragraph
        else {
            $pdf->addParagraph($section);
        }
    }
    
    // Save and send to browser
    $tempFile = sys_get_temp_dir() . '/' . $filename;
    $pdf->save($tempFile);
    
    sendFileToClient($tempFile, $filename, 'application/pdf');
    unlink($tempFile);
}

/**
 * Generate DOCX document using a simple approach (fallback)
 * Note: For production, consider using PHPWord library
 */
function generateDOCX($content, $filename) {
    // Simple DOCX generation without external libraries
    // This creates a basic XML structure that Word can read
    
    $docxContent = createDOCXContent($content);
    
    // Create temporary directory for DOCX files
    $tempDir = sys_get_temp_dir() . '/docx_' . uniqid();
    mkdir($tempDir);
    
    // Create DOCX structure
    createDOCXStructure($tempDir, $docxContent);
    
    // Create ZIP file (DOCX is essentially a ZIP file)
    $zipFile = sys_get_temp_dir() . '/' . $filename;
    createZipFromDirectory($tempDir, $zipFile);
    
    // Clean up temporary directory
    deleteDirectory($tempDir);
    
    // Send file to browser
    sendFileToClient($zipFile, $filename, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    
    // Clean up zip file
    unlink($zipFile);
}

/**
 * Generate PDF document using a simple HTML to PDF approach
 * Note: For production, consider using TCPDF or FPDF library
 */
function generatePDF($content, $filename) {
    // Simple PDF generation approach
    // For better results, use libraries like TCPDF, FPDF, or DomPDF
    
    // Convert content to HTML
    $html = convertContentToHTML($content);
    
    // Try to use wkhtmltopdf if available, otherwise use simple HTML output
    if (isCommandAvailable('wkhtmltopdf')) {
        generatePDFWithWkhtmltopdf($html, $filename);
    } else {
        // Fallback: Generate simple PDF using basic PHP approach
        generateSimplePDF($content, $filename);
    }
}

/**
 * Create DOCX content XML
 */
function createDOCXContent($content) {
    // Parse content and create proper XML structure
    $paragraphs = explode("\n\n", $content);
    $xmlContent = '';
    
    foreach ($paragraphs as $paragraph) {
        if (empty(trim($paragraph))) continue;
        
        $paragraph = htmlspecialchars(trim($paragraph), ENT_XML1, 'UTF-8');
        
        // Check if it's a heading (starts with number and dot, or is all caps)
        if (preg_match('/^\d+\.\s/', $paragraph) || preg_match('/^[A-Z\s]+$/', $paragraph)) {
            // This is likely a heading
            $xmlContent .= '<w:p><w:pPr><w:pStyle w:val="Heading1"/></w:pPr><w:r><w:t>' . $paragraph . '</w:t></w:r></w:p>';
        } else {
            // Regular paragraph
            $xmlContent .= '<w:p><w:r><w:t>' . $paragraph . '</w:t></w:r></w:p>';
        }
    }
    
    return $xmlContent;
}

/**
 * Create DOCX file structure
 */
function createDOCXStructure($tempDir, $content) {
    // Create directory structure
    mkdir($tempDir . '/word');
    mkdir($tempDir . '/_rels');
    mkdir($tempDir . '/word/_rels');
    
    // Create [Content_Types].xml
    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
</Types>';
    file_put_contents($tempDir . '/[Content_Types].xml', $contentTypes);
    
    // Create _rels/.rels
    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>';
    file_put_contents($tempDir . '/_rels/.rels', $rels);
    
    // Create word/_rels/document.xml.rels
    $docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
</Relationships>';
    file_put_contents($tempDir . '/word/_rels/document.xml.rels', $docRels);
    
    // Create word/document.xml
    $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
    <w:body>
        ' . $content . '
        <w:sectPr>
            <w:pgSz w:w="12240" w:h="15840"/>
            <w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440"/>
        </w:sectPr>
    </w:body>
</w:document>';
    file_put_contents($tempDir . '/word/document.xml', $document);
}

/**
 * Create ZIP file from directory
 */
function createZipFromDirectory($source, $destination) {
    if (!extension_loaded('zip')) {
        throw new Exception('ZIP extension not available');
    }
    
    $zip = new ZipArchive();
    if ($zip->open($destination, ZipArchive::CREATE) !== TRUE) {
        throw new Exception('Cannot create ZIP file');
    }
    
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source),
        RecursiveIteratorIterator::SELF_FIRST
    );
    
    foreach ($iterator as $file) {
        if ($file->isDir()) {
            $zip->addEmptyDir(str_replace($source . '/', '', $file . '/'));
        } elseif ($file->isFile()) {
            $zip->addFile($file, str_replace($source . '/', '', $file));
        }
    }
    
    $zip->close();
}

/**
 * Delete directory recursively
 */
function deleteDirectory($dir) {
    if (!is_dir($dir)) return;
    
    $files = array_diff(scandir($dir), array('.', '..'));
    foreach ($files as $file) {
        $path = $dir . '/' . $file;
        is_dir($path) ? deleteDirectory($path) : unlink($path);
    }
    rmdir($dir);
}

/**
 * Convert content to HTML for PDF generation
 */
function convertContentToHTML($content) {
    // Convert plain text to HTML with proper formatting
    $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Artikel Jurnal Ilmiah</title>
    <style>
        body {
            font-family: "Times New Roman", serif;
            font-size: 12pt;
            line-height: 1.6;
            margin: 2cm;
            color: #000;
        }
        h1, h2, h3 {
            font-weight: bold;
            margin-top: 1.5em;
            margin-bottom: 0.5em;
        }
        h1 { font-size: 16pt; text-align: center; }
        h2 { font-size: 14pt; }
        h3 { font-size: 12pt; }
        p {
            text-align: justify;
            margin-bottom: 1em;
        }
        .abstract {
            font-style: italic;
            margin: 2em 0;
        }
    </style>
</head>
<body>';
    
    // Parse content and convert to HTML
    $paragraphs = explode("\n\n", $content);
    foreach ($paragraphs as $paragraph) {
        $paragraph = trim($paragraph);
        if (empty($paragraph)) continue;
        
        // Convert to HTML entities
        $paragraph = htmlspecialchars($paragraph, ENT_QUOTES, 'UTF-8');
        
        // Detect headings and format accordingly
        if (preg_match('/^(PENDAHULUAN|TINJAUAN PUSTAKA|METODOLOGI|HASIL DAN PEMBAHASAN|KESIMPULAN|DAFTAR PUSTAKA)$/i', $paragraph)) {
            $html .= '<h2>' . $paragraph . '</h2>';
        } elseif (preg_match('/^\d+\.\s/', $paragraph)) {
            $html .= '<h3>' . $paragraph . '</h3>';
        } elseif (strpos($paragraph, 'Abstrak') === 0) {
            $html .= '<div class="abstract"><p>' . $paragraph . '</p></div>';
        } else {
            $html .= '<p>' . $paragraph . '</p>';
        }
    }
    
    $html .= '</body></html>';
    return $html;
}

/**
 * Check if a command is available
 */
function isCommandAvailable($command) {
    $return = shell_exec("which $command");
    return !empty($return);
}

/**
 * Generate PDF using wkhtmltopdf
 */
function generatePDFWithWkhtmltopdf($html, $filename) {
    $htmlFile = sys_get_temp_dir() . '/article_' . uniqid() . '.html';
    $pdfFile = sys_get_temp_dir() . '/' . $filename;
    
    file_put_contents($htmlFile, $html);
    
    $command = "wkhtmltopdf --page-size A4 --margin-top 20mm --margin-right 20mm --margin-bottom 20mm --margin-left 20mm '$htmlFile' '$pdfFile'";
    exec($command, $output, $returnCode);
    
    unlink($htmlFile);
    
    if ($returnCode !== 0) {
        throw new Exception('Failed to generate PDF');
    }
    
    sendFileToClient($pdfFile, $filename, 'application/pdf');
    unlink($pdfFile);
}

/**
 * Generate simple PDF (fallback method)
 */
function generateSimplePDF($content, $filename) {
    // This is a very basic PDF generation
    // For production use, implement proper PDF library
    
    // Create a simple text-based PDF structure
    $pdfContent = "%PDF-1.4\n";
    $pdfContent .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    $pdfContent .= "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
    $pdfContent .= "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n";
    $pdfContent .= "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman >>\nendobj\n";
    
    // Convert content to PDF text commands (simplified)
    $textContent = str_replace(["\n\n", "\n"], [" ", " "], $content);
    $textContent = substr($textContent, 0, 2000); // Limit content for simple PDF
    
    $pdfContent .= "5 0 obj\n<< /Length " . (strlen($textContent) + 100) . " >>\nstream\n";
    $pdfContent .= "BT\n/F1 12 Tf\n50 750 Td\n15 TL\n";
    $pdfContent .= "(" . addslashes($textContent) . ") Tj\n";
    $pdfContent .= "ET\nendstream\nendobj\n";
    
    $pdfContent .= "xref\n0 6\n0000000000 65535 f \n0000000010 00000 n \n0000000053 00000 n \n0000000125 00000 n \n0000000348 00000 n \n0000000445 00000 n \n";
    $pdfContent .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n" . strlen($pdfContent) . "\n%%EOF";
    
    $pdfFile = sys_get_temp_dir() . '/' . $filename;
    file_put_contents($pdfFile, $pdfContent);
    
    sendFileToClient($pdfFile, $filename, 'application/pdf');
    unlink($pdfFile);
}

/**
 * Send file to client for download
 */
function sendFileToClient($filePath, $filename, $mimeType) {
    if (!file_exists($filePath)) {
        throw new Exception('Generated file not found');
    }
    
    // Clear any previous output
    if (ob_get_level()) {
        ob_end_clean();
    }
    
    // Set headers for file download
    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($filePath));
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    
    // Output file
    readfile($filePath);
    exit();
}

/**
 * Install required packages message
 */
function showInstallationInstructions() {
    $message = "Untuk menggunakan fitur download dokumen secara optimal, install package berikut:\n\n";
    $message .= "Untuk DOCX yang lebih baik:\n";
    $message .= "composer require phpoffice/phpword\n\n";
    $message .= "Untuk PDF yang lebih baik:\n";
    $message .= "composer require tecnickcom/tcpdf\n";
    $message .= "atau install wkhtmltopdf: apt-get install wkhtmltopdf\n\n";
    $message .= "Saat ini menggunakan implementasi dasar yang mungkin memiliki keterbatasan.";
    
    return $message;
}

?>