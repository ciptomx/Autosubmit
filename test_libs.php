<?php
/**
 * Library Test Script for AI-Powered Journal Article Generator
 * 
 * This script tests the functionality of manually installed libraries
 * Run this after setup_libs.php to verify everything works
 */

echo "🧪 AI Journal Generator - Library Test\n";
echo "====================================\n\n";

// Include configuration if available
if (file_exists('config.php')) {
    require_once 'config.php';
    echo "✅ Configuration loaded\n";
} else {
    echo "⚠️  Configuration file not found\n";
}

// Test PHPWord functionality
echo "\n📝 Testing PHPWord (DOCX generation)...\n";
if (file_exists('libs/autoload.php')) {
    try {
        require_once 'libs/autoload.php';
        
        if (class_exists('PhpOffice\PhpWord\PhpWord')) {
            echo "✅ PHPWord class loaded successfully\n";
            
            // Test basic PHPWord functionality
            try {
                $phpWord = new \PhpOffice\PhpWord\PhpWord();
                $section = $phpWord->addSection();
                $section->addText('Test Document');
                
                echo "✅ PHPWord instance created successfully\n";
                echo "✅ Basic document structure works\n";
                
            } catch (Exception $e) {
                echo "❌ PHPWord functionality test failed: " . $e->getMessage() . "\n";
            }
        } else {
            echo "❌ PHPWord class not found\n";
        }
    } catch (Exception $e) {
        echo "❌ Error loading PHPWord: " . $e->getMessage() . "\n";
    }
} else {
    echo "⚠️  Autoloader not found\n";
}

// Test TCPDF functionality
echo "\n📄 Testing TCPDF (PDF generation)...\n";
if (file_exists('libs/tcpdf/tcpdf.php')) {
    try {
        require_once 'libs/tcpdf/tcpdf.php';
        
        if (class_exists('TCPDF')) {
            echo "✅ TCPDF class loaded successfully\n";
            
            // Test basic TCPDF functionality
            try {
                $pdf = new TCPDF();
                $pdf->AddPage();
                $pdf->SetFont('helvetica', '', 12);
                $pdf->Cell(0, 10, 'Test PDF');
                
                echo "✅ TCPDF instance created successfully\n";
                echo "✅ Basic PDF structure works\n";
                
            } catch (Exception $e) {
                echo "❌ TCPDF functionality test failed: " . $e->getMessage() . "\n";
            }
        } else {
            echo "❌ TCPDF class not found\n";
        }
    } catch (Exception $e) {
        echo "❌ Error loading TCPDF: " . $e->getMessage() . "\n";
    }
} else {
    echo "⚠️  TCPDF library not found\n";
}

// Test document generation functions
echo "\n🔧 Testing document generation functions...\n";

// Test TXT generation (always available)
try {
    $testContent = "This is a test article content.\n\nIt has multiple paragraphs.\n\nAnd should work without external libraries.";
    
    if (!is_dir('downloads')) {
        mkdir('downloads', 0755, true);
    }
    
    $testFile = 'downloads/test_' . time() . '.txt';
    if (file_put_contents($testFile, $testContent)) {
        echo "✅ TXT generation test passed\n";
        unlink($testFile);
    } else {
        echo "❌ TXT generation test failed\n";
    }
} catch (Exception $e) {
    echo "❌ TXT generation test error: " . $e->getMessage() . "\n";
}

// Test fallback DOCX generation
echo "\n📝 Testing fallback DOCX generation...\n";
try {
    $testContent = "Test article content for fallback DOCX generation.";
    
    // Create a simple XML-based structure
    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $xml .= '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">';
    $xml .= '<w:body>';
    $xml .= '<w:p><w:r><w:t>Test Document</w:t></w:r></w:p>';
    $xml .= '<w:p><w:r><w:t>' . htmlspecialchars($testContent) . '</w:t></w:r></w:p>';
    $xml .= '</w:body>';
    $xml .= '</w:document>';
    
    $testFile = 'downloads/test_' . time() . '.docx';
    if (file_put_contents($testFile, $xml)) {
        echo "✅ Fallback DOCX generation test passed\n";
        unlink($testFile);
    } else {
        echo "❌ Fallback DOCX generation test failed\n";
    }
} catch (Exception $e) {
    echo "❌ Fallback DOCX generation test error: " . $e->getMessage() . "\n";
}

// Test fallback PDF generation
echo "\n📄 Testing fallback PDF generation...\n";
try {
    $testContent = "Test article content for fallback PDF generation.";
    
    // Create a simple HTML structure
    $html = '<!DOCTYPE html>';
    $html .= '<html><head><meta charset="UTF-8"><title>Test Document</title>';
    $html .= '<style>body{font-family:Arial,sans-serif;margin:40px;}h1{color:#333;}';
    $html .= '.content{margin-top:20px;}</style></head>';
    $html .= '<body><h1>Test Document</h1>';
    $html .= '<div class="content">' . nl2br(htmlspecialchars($testContent)) . '</div>';
    $html .= '</body></html>';
    
    $testFile = 'downloads/test_' . time() . '.html';
    if (file_put_contents($testFile, $html)) {
        echo "✅ Fallback HTML generation test passed\n";
        unlink($testFile);
    } else {
        echo "❌ Fallback HTML generation test failed\n";
    }
} catch (Exception $e) {
    echo "❌ Fallback HTML generation test error: " . $e->getMessage() . "\n";
}

// Test API functionality
echo "\n🌐 Testing API functionality...\n";

if (defined('GEMINI_API_KEY') && GEMINI_API_KEY !== 'YOUR_GEMINI_API_KEY') {
    echo "✅ Gemini API key configured\n";
    
    // Test basic cURL functionality
    if (function_exists('curl_init')) {
        echo "✅ cURL extension available\n";
        
        // Test a simple HTTP request
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://httpbin.org/get');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($response !== false && $httpCode === 200) {
            echo "✅ HTTP request test passed\n";
        } else {
            echo "❌ HTTP request test failed\n";
        }
    } else {
        echo "❌ cURL extension not available\n";
    }
} else {
    echo "⚠️  Gemini API key not configured\n";
    echo "   Please edit config.php and add your API key\n";
}

// Test file permissions
echo "\n🔐 Testing file permissions...\n";

$testDirs = ['downloads', 'logs', 'cache', 'uploads'];
foreach ($testDirs as $dir) {
    if (is_dir($dir)) {
        if (is_writable($dir)) {
            echo "✅ $dir directory is writable\n";
        } else {
            echo "❌ $dir directory is not writable\n";
        }
    } else {
        echo "⚠️  $dir directory not found\n";
    }
}

// Final test summary
echo "\n🎯 Test Summary:\n";
echo "================\n";

$tests = [
    'PHPWord' => class_exists('PhpOffice\PhpWord\PhpWord'),
    'TCPDF' => class_exists('TCPDF'),
    'cURL' => function_exists('curl_init'),
    'JSON' => function_exists('json_encode'),
    'MBString' => function_exists('mb_strlen'),
    'File Write' => is_writable('downloads')
];

$passed = 0;
$total = count($tests);

foreach ($tests as $test => $result) {
    $status = $result ? '✅' : '❌';
    echo "$status $test: " . ($result ? 'PASSED' : 'FAILED') . "\n";
    if ($result) $passed++;
}

echo "\n📊 Test Results: $passed/$total tests passed\n";

if ($passed === $total) {
    echo "🎉 All tests passed! Your setup is ready.\n";
} elseif ($passed >= $total * 0.8) {
    echo "⚠️  Most tests passed. Some features may not work optimally.\n";
} else {
    echo "❌ Many tests failed. Please check your setup.\n";
}

echo "\n🚀 Next steps:\n";
echo "1. If tests failed, run setup_libs.php again\n";
echo "2. Download missing libraries if needed\n";
echo "3. Test the full application\n";
echo "4. Check error logs for any issues\n";

echo "\n✨ Testing completed!\n";
?>