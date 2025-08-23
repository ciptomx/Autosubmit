<?php
/**
 * Library Setup Script for AI-Powered Journal Article Generator
 * 
 * This script helps set up required libraries without Composer
 * Run this script after manually downloading the libraries
 */

echo "🚀 AI Journal Generator - Library Setup\n";
echo "=====================================\n\n";

// Check PHP version
if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    echo "❌ Error: PHP 7.4 or higher is required. Current version: " . PHP_VERSION . "\n";
    exit(1);
}

echo "✅ PHP version: " . PHP_VERSION . "\n";

// Check required PHP extensions
$requiredExtensions = ['curl', 'json', 'mbstring', 'zip'];
$missingExtensions = [];

foreach ($requiredExtensions as $ext) {
    if (!extension_loaded($ext)) {
        $missingExtensions[] = $ext;
    }
}

if (!empty($missingExtensions)) {
    echo "❌ Missing PHP extensions: " . implode(', ', $missingExtensions) . "\n";
    echo "Please install these extensions and try again.\n";
    exit(1);
}

echo "✅ All required PHP extensions are available\n";

// Create necessary directories
$directories = [
    'libs',
    'libs/phpword',
    'libs/tcpdf',
    'downloads',
    'logs',
    'cache',
    'uploads'
];

echo "\n📁 Creating directories...\n";
foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "✅ Created: $dir\n";
        } else {
            echo "❌ Failed to create: $dir\n";
        }
    } else {
        echo "ℹ️  Directory exists: $dir\n";
    }
}

// Check if libraries are available
echo "\n📚 Checking library availability...\n";

$phpwordAvailable = file_exists('libs/phpword/src/PhpWord/PhpWord.php');
$tcpdfAvailable = file_exists('libs/tcpdf/tcpdf.php');

if ($phpwordAvailable) {
    echo "✅ PHPWord library found\n";
} else {
    echo "⚠️  PHPWord library not found\n";
    echo "   Download from: https://github.com/PHPOffice/PHPWord/releases\n";
    echo "   Extract to: libs/phpword/\n";
}

if ($tcpdfAvailable) {
    echo "✅ TCPDF library found\n";
} else {
    echo "⚠️  TCPDF library not found\n";
    echo "   Download from: https://github.com/tecnickcom/TCPDF/releases\n";
    echo "   Extract to: libs/tcpdf/\n";
}

// Create autoloader if libraries are available
if ($phpwordAvailable || $tcpdfAvailable) {
    echo "\n🔧 Creating autoloader...\n";
    
    $autoloader = "<?php\n";
    $autoloader .= "/**\n";
    $autoloader .= " * Custom Autoloader for AI Journal Generator\n";
    $autoloader .= " * Generated on: " . date('Y-m-d H:i:s') . "\n";
    $autoloader .= " */\n\n";
    
    if ($phpwordAvailable) {
        $autoloader .= "// PHPWord autoloader\n";
        $autoloader .= "require_once __DIR__ . '/phpword/src/PhpWord/Autoloader.php';\n";
        $autoloader .= "\\PhpOffice\\PhpWord\\Autoloader::register();\n\n";
    }
    
    if ($tcpdfAvailable) {
        $autoloader .= "// TCPDF autoloader\n";
        $autoloader .= "require_once __DIR__ . '/tcpdf/tcpdf.php';\n\n";
    }
    
    $autoloader .= "// Custom autoloader function\n";
    $autoloader .= "spl_autoload_register(function (\$class) {\n";
    $autoloader .= "    // Convert namespace separators to directory separators\n";
    $autoloader .= "    \$file = __DIR__ . '/' . str_replace('\\\\', '/', \$class) . '.php';\n";
    $autoloader .= "    if (file_exists(\$file)) {\n";
    $autoloader .= "        require_once \$file;\n";
    $autoloader .= "    }\n";
    $autoloader .= "});\n";
    
    if (file_put_contents('libs/autoload.php', $autoloader)) {
        echo "✅ Autoloader created: libs/autoload.php\n";
    } else {
        echo "❌ Failed to create autoloader\n";
    }
}

// Test basic functionality
echo "\n🧪 Testing basic functionality...\n";

try {
    // Test downloads directory
    $testFile = 'downloads/test_' . time() . '.txt';
    if (file_put_contents($testFile, 'Test content')) {
        echo "✅ Downloads directory is writable\n";
        unlink($testFile);
    } else {
        echo "❌ Downloads directory is not writable\n";
    }
    
    // Test logs directory
    $testLog = 'logs/test_' . time() . '.log';
    if (file_put_contents($testLog, 'Test log entry')) {
        echo "✅ Logs directory is writable\n";
        unlink($testLog);
    } else {
        echo "❌ Logs directory is not writable\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error during testing: " . $e->getMessage() . "\n";
}

// Create sample configuration
echo "\n⚙️  Setting up configuration...\n";

if (!file_exists('config.php')) {
    if (file_exists('config.php.example')) {
        copy('config.php.example', 'config.php');
        echo "✅ Configuration file created from example\n";
        echo "⚠️  Please edit config.php and add your Gemini API key\n";
    } else {
        echo "⚠️  config.php.example not found. Please create config.php manually\n";
    }
} else {
    echo "ℹ️  Configuration file already exists\n";
}

// Final status
echo "\n🎯 Setup Summary:\n";
echo "================\n";

if ($phpwordAvailable && $tcpdfAvailable) {
    echo "✅ Full library support available\n";
    echo "   - DOCX generation: Available\n";
    echo "   - PDF generation: Available\n";
    echo "   - TXT generation: Available\n";
} elseif ($phpwordAvailable || $tcpdfAvailable) {
    echo "⚠️  Partial library support available\n";
    if ($phpwordAvailable) echo "   - DOCX generation: Available\n";
    if ($tcpdfAvailable) echo "   - PDF generation: Available\n";
    echo "   - TXT generation: Available (fallback)\n";
} else {
    echo "⚠️  No external libraries available\n";
    echo "   - DOCX generation: Basic fallback\n";
    echo "   - PDF generation: Basic fallback\n";
    echo "   - TXT generation: Available\n";
}

echo "\n🚀 Next steps:\n";
echo "1. Edit config.php and add your Gemini API key\n";
echo "2. Test the application: php -S localhost:8080\n";
echo "3. Open http://localhost:8080 in your browser\n";

if (!$phpwordAvailable || !$tcpdfAvailable) {
    echo "\n📚 To enable full functionality, download libraries:\n";
    echo "   - PHPWord: https://github.com/PHPOffice/PHPWord/releases\n";
    echo "   - TCPDF: https://github.com/tecnickcom/TCPDF/releases\n";
}

echo "\n✨ Setup completed!\n";
?>