#!/bin/bash

# AI-Powered Journal Article Generator - Simple Installation Script
# This script installs the application without Composer dependencies

echo "🚀 Installing AI-Powered Journal Article Generator (Simple Version)"
echo "================================================================"

# Check PHP version
echo "📋 Checking PHP requirements..."
if ! command -v php &> /dev/null; then
    echo "❌ PHP is not installed. Please install PHP 7.4 or higher."
    exit 1
fi

PHP_VERSION=$(php -r "echo PHP_VERSION;")
PHP_MAJOR=$(echo $PHP_VERSION | cut -d. -f1)
PHP_MINOR=$(echo $PHP_VERSION | cut -d. -f2)

if [ "$PHP_MAJOR" -lt 7 ] || ([ "$PHP_MAJOR" -eq 7 ] && [ "$PHP_MINOR" -lt 4 ]); then
    echo "❌ PHP version $PHP_VERSION is not supported. Please install PHP 7.4 or higher."
    exit 1
fi

echo "✅ PHP $PHP_VERSION detected"

# Check PHP extensions
echo "📋 Checking PHP extensions..."
REQUIRED_EXTENSIONS=("curl" "json" "mbstring" "session" "fileinfo")

for ext in "${REQUIRED_EXTENSIONS[@]}"; do
    if ! php -m | grep -q "^$ext$"; then
        echo "❌ PHP extension '$ext' is not installed. Please install it."
        exit 1
    fi
done

echo "✅ All required PHP extensions are available"

# Create necessary directories
echo "📁 Creating application directories..."
mkdir -p logs downloads cache uploads

# Set permissions
echo "🔐 Setting directory permissions..."
chmod 755 logs downloads cache uploads
chmod 644 *.php *.html *.css *.js

# Create config file if it doesn't exist
if [ ! -f "config.php" ]; then
    echo "⚙️  Creating configuration file..."
    if [ -f "config.php.example" ]; then
        cp config.php.example config.php
        echo "✅ Configuration file created from template"
        echo "⚠️  IMPORTANT: Please edit config.php and add your Gemini API key"
    else
        echo "⚠️  config.php.example not found. Please create config.php manually"
    fi
else
    echo "✅ Configuration file already exists"
fi

# Test PHP syntax
echo "🧪 Testing PHP files..."
for file in *.php; do
    if [ -f "$file" ]; then
        if php -l "$file" > /dev/null 2>&1; then
            echo "✅ $file - Syntax OK"
        else
            echo "❌ $file - Syntax Error"
            exit 1
        fi
    fi
done

# Create .htaccess if it doesn't exist
if [ ! -f ".htaccess" ]; then
    echo "📝 Creating .htaccess file..."
    cat > .htaccess << 'EOF'
# Security Headers
Header always set X-Frame-Options "DENY"
Header always set X-Content-Type-Options "nosniff"
Header always set X-XSS-Protection "1; mode=block"
Header always set Referrer-Policy "strict-origin-when-cross-origin"
Header always set Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data:;"

# Block access to sensitive files
<Files "config.php">
    Order allow,deny
    Deny from all
</Files>

<Files "*.log">
    Order allow,deny
    Deny from all
</Files>

# Block access to directories
RedirectMatch 404 /\.git
RedirectMatch 404 /vendor
RedirectMatch 404 /logs
RedirectMatch 404 /cache

# Allow access to downloads
<Directory "downloads">
    Options -Indexes
    Order allow,deny
    Allow from all
</Directory>

# Performance optimization
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/javascript "access plus 1 month"
    ExpiresByType image/png "access plus 1 month"
    ExpiresByType image/jpg "access plus 1 month"
    ExpiresByType image/jpeg "access plus 1 month"
</IfModule>

<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/plain
    AddOutputFilterByType DEFLATE text/html
    AddOutputFilterByType DEFLATE text/xml
    AddOutputFilterByType DEFLATE text/css
    AddOutputFilterByType DEFLATE application/xml
    AddOutputFilterByType DEFLATE application/xhtml+xml
    AddOutputFilterByType DEFLATE application/rss+xml
    AddOutputFilterByType DEFLATE application/javascript
    AddOutputFilterByType DEFLATE application/x-javascript
</IfModule>
EOF
    echo "✅ .htaccess file created"
else
    echo "✅ .htaccess file already exists"
fi

# Create simple test file
echo "🧪 Creating test file..."
cat > test.php << 'EOF'
<?php
echo "PHP is working correctly!";
echo "<br>PHP Version: " . PHP_VERSION;
echo "<br>Current time: " . date('Y-m-d H:i:s');
?>
EOF

echo "✅ Test file created"

# Final instructions
echo ""
echo "🎉 Installation completed successfully!"
echo "======================================"
echo ""
echo "📋 Next steps:"
echo "1. Edit config.php and add your Gemini API key"
echo "2. Make sure your web server can access this directory"
echo "3. Test the application by visiting test.php in your browser"
echo "4. Remove test.php when you're ready for production"
echo ""
echo "🔑 Get your Gemini API key from:"
echo "   https://makersuite.google.com/app/apikey"
echo ""
echo "📚 For more information, read README.md"
echo ""
echo "🚀 Happy generating!"