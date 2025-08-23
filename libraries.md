# Manual Library Installation Guide

This application can run without Composer by manually downloading the required libraries.

## 📚 Required Libraries

### PHPWord (for DOCX generation)
- **Download**: https://github.com/PHPOffice/PHPWord/releases
- **Version**: 1.0.0 or later
- **Installation**: Extract to `libs/phpword/` directory

### TCPDF (for PDF generation)
- **Download**: https://github.com/tecnickcom/TCPDF/releases
- **Version**: 6.6.0 or later
- **Installation**: Extract to `libs/tcpdf/` directory

## 📁 Directory Structure
```
libs/
├── phpword/          # PHPWord library files
├── tcpdf/            # TCPDF library files
└── autoload.php      # Custom autoloader
```

## 🚀 Quick Setup
1. Create `libs/` directory
2. Download and extract libraries
3. Run `php setup_libs.php` to verify installation
4. Start using the application

## 🔧 Alternative: Built-in Fallbacks
The application includes fallback methods for document generation:
- **DOCX**: Simple text-based generation
- **PDF**: Basic HTML to PDF conversion
- **TXT**: Plain text output (always available)

## 📖 Manual Installation Steps

### Step 1: Create Directories
```bash
mkdir -p libs/phpword
mkdir -p libs/tcpdf
```

### Step 2: Download Libraries
```bash
# Download PHPWord
wget https://github.com/PHPOffice/PHPWord/archive/refs/tags/1.0.0.zip
unzip 1.0.0.zip
mv PHPWord-1.0.0/src/* libs/phpword/

# Download TCPDF
wget https://github.com/tecnickcom/TCPDF/archive/refs/tags/6.6.0.zip
unzip 6.6.0.zip
mv TCPDF-6.6.0/* libs/tcpdf/
```

### Step 3: Create Autoloader
```bash
php setup_libs.php
```

### Step 4: Test Installation
```bash
php test_libs.php
```

## ⚠️ Important Notes
- Manual installation requires more setup time
- Version compatibility must be checked manually
- Updates need to be done manually
- Some advanced features may not work without proper library setup

## 🆘 Troubleshooting
- Check PHP version compatibility (PHP 7.4+)
- Verify file permissions on `libs/` directory
- Ensure all required PHP extensions are enabled
- Check error logs for specific library issues