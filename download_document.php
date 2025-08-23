<?php
/**
 * Document Download Handler for AI-Powered Journal Article Generator
 * 
 * This script handles:
 * - Converting AI-generated text to DOCX format using PHPWord
 * - Converting AI-generated text to PDF format using TCPDF
 * - File download with proper headers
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
            $filePath = generateDOCX($content);
            break;
        case 'pdf':
            $filePath = generatePDF($content);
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
 * Generate DOCX document using PHPWord or fallback
 */
function generateDOCX($content) {
    // Check if PHPWord is available in libs directory
    if (file_exists('libs/phpword/src/PhpWord/PhpWord.php')) {
        try {
            require_once 'libs/autoload.php';
            
            // Create new PHPWord instance
            $phpWord = new \PhpOffice\PhpWord\PhpWord();
            
            // Add styles
            $phpWord->addTitleStyle(1, ['bold' => true, 'size' => 16], ['spaceAfter' => 240]);
            $phpWord->addTitleStyle(2, ['bold' => true, 'size' => 14], ['spaceAfter' => 240]);
            $phpWord->addTitleStyle(3, ['bold' => true, 'size' => 12], ['spaceAfter' => 240]);
            
            // Add paragraph style
            $paragraphStyle = [
                'spaceAfter' => 120,
                'spaceBefore' => 120,
                'indent' => 0.5
            ];
            
            // Create section
            $section = $phpWord->addSection();
            
            // Add title
            $section->addTitle('Generated Article', 1);
            $section->addTextBreak(1);
            
            // Process content and add to document
            $paragraphs = explode("\n\n", $content);
            
            foreach ($paragraphs as $paragraph) {
                $paragraph = trim($paragraph);
                if (empty($paragraph)) continue;
                
                // Check if it's a section header
                if (preg_match('/^([A-Z][^:]*):/', $paragraph, $matches)) {
                    $section->addTitle($matches[1], 2);
                } else {
                    $section->addText($paragraph, null, $paragraphStyle);
                }
            }
            
            // Create downloads directory if it doesn't exist
            $downloadDir = 'downloads';
            if (!is_dir($downloadDir)) {
                mkdir($downloadDir, 0755, true);
            }
            
            // Generate filename
            $filename = 'generated_article_' . date('Y-m-d_H-i-s') . '.docx';
            $filePath = $downloadDir . '/' . $filename;
            
            // Save document
            $objWriter = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
            $objWriter->save($filePath);
            
            return $filePath;
            
        } catch (Exception $e) {
            logMessage("PHPWord error: " . $e->getMessage(), 'ERROR');
            // Fallback to simple DOCX generation
        }
    }
    

}

/**
 * Generate simple DOCX using basic PHP (fallback)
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
    // This is a simplified DOCX structure
    // In production, you should use proper libraries like PHPWord
    
    $xmlContent = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
    <w:body>
        <w:p>
            <w:r>
                <w:t>Generated Article</w:t>
            </w:r>
        </w:p>';
    
    // Add content paragraphs
    $paragraphs = explode("\n\n", $content);
    foreach ($paragraphs as $paragraph) {
        $paragraph = trim($paragraph);
        if (empty($paragraph)) continue;
        
        $xmlContent .= '
        <w:p>
            <w:r>
                <w:t>' . htmlspecialchars($paragraph) . '</w:t>
            </w:r>
        </w:p>';
    }
    
    $xmlContent .= '
    </w:body>
</w:document>';
    
    return $xmlContent;
}

/**
 * Generate PDF document using TCPDF or fallback
 */
function generatePDF($content) {
    // Check if TCPDF is available in libs directory
    if (file_exists('libs/tcpdf/tcpdf.php')) {
        try {
            require_once 'libs/tcpdf/tcpdf.php';
            
            // Create new PDF document
            $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
            
            // Set document information
            $pdf->SetCreator('AI Journal Generator');
            $pdf->SetAuthor('AI System');
            $pdf->SetTitle('Generated Article');
            $pdf->SetSubject('Academic Article');
            
            // Set default header data
            $pdf->SetHeaderData('', 0, 'AI-Powered Journal Article Generator', 'Generated on ' . date('Y-m-d H:i:s'));
            
            // Set header and footer fonts
            $pdf->setHeaderFont([PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN]);
            $pdf->setFooterFont([PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA]);
            
            // Set default monospaced font
            $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
            
            // Set margins
            $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
            $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
            $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
            
            // Set auto page breaks
            $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
            
            // Set image scale factor
            $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
            
            // Add a page
            $pdf->AddPage();
            
            // Set font
            $pdf->SetFont('helvetica', '', 12);
            
            // Add title
            $pdf->Cell(0, 10, 'Generated Article', 0, 1, 'C');
            $pdf->Ln(10);
            
            // Process content
            $paragraphs = explode("\n\n", $content);
            
            foreach ($paragraphs as $paragraph) {
                $paragraph = trim($paragraph);
                if (empty($paragraph)) continue;
                
                // Check if it's a section header
                if (preg_match('/^([A-Z][^:]*):/', $paragraph, $matches)) {
                    $pdf->SetFont('helvetica', 'B', 14);
                    $pdf->Cell(0, 10, $matches[1], 0, 1, 'L');
                    $pdf->SetFont('helvetica', '', 12);
                    $pdf->Ln(5);
                } else {
                    // Add paragraph with word wrapping
                    $pdf->MultiCell(0, 10, $paragraph, 0, 'J');
                    $pdf->Ln(5);
                }
            }
            
            // Create downloads directory if it doesn't exist
            $downloadDir = 'downloads';
            if (!is_dir($downloadDir)) {
                mkdir($downloadDir, 0755, true);
            }
            
            // Generate filename
            $filename = 'generated_article_' . date('Y-m-d_H-i-s') . '.pdf';
            $filePath = $downloadDir . '/' . $filename;
            
            // Save PDF
            $pdf->Output($filePath, 'F');
            
            return $filePath;
            
        } catch (Exception $e) {
            logMessage("TCPDF error: " . $e->getMessage(), 'ERROR');
            // Fallback to simple PDF generation
        }
    }
    

}

/**
 * Generate simple PDF using basic PHP (fallback)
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
    // This is a simplified PDF structure
    // In production, you should use proper libraries like TCPDF
    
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
/Length 100
>>
stream
BT
/F1 12 Tf
72 720 Td
(Generated Article) Tj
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
297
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