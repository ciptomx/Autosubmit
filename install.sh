#!/bin/bash

# AI-Powered Journal Article Generator - Installation Script
# This script automates the installation and setup process

set -e  # Exit on any error

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Function to print colored output
print_status() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Function to check if command exists
command_exists() {
    command -v "$1" >/dev/null 2>&1
}

# Function to check PHP version
check_php_version() {
    if command_exists php; then
        PHP_VERSION=$(php -r "echo PHP_VERSION;" 2>/dev/null)
        if [ $? -eq 0 ]; then
            PHP_MAJOR=$(echo $PHP_VERSION | cut -d. -f1)
            PHP_MINOR=$(echo $PHP_VERSION | cut -d. -f2)
            if [ $PHP_MAJOR -ge 7 ] && [ $PHP_MINOR -ge 4 ]; then
                print_success "PHP version $PHP_VERSION is compatible"
                return 0
            else
                print_error "PHP version $PHP_VERSION is too old. Required: PHP 7.4+"
                return 1
            fi
        else
            print_error "Could not determine PHP version"
            return 1
        fi
    else
        print_error "PHP is not installed"
        return 1
    fi
}

# Function to check Composer
check_composer() {
    if command_exists composer; then
        print_success "Composer is installed"
        return 0
    else
        print_warning "Composer is not installed. Installing..."
        install_composer
    fi
}

# Function to install Composer
install_composer() {
    print_status "Installing Composer..."
    
    if command_exists curl; then
        curl -sS https://getcomposer.org/installer | php
        sudo mv composer.phar /usr/local/bin/composer
        print_success "Composer installed successfully"
    elif command_exists wget; then
        wget -O - https://getcomposer.org/installer | php
        sudo mv composer.phar /usr/local/bin/composer
        print_success "Composer installed successfully"
    else
        print_error "Neither curl nor wget is available. Please install Composer manually."
        print_status "Visit: https://getcomposer.org/download/"
        exit 1
    fi
}

# Function to check required PHP extensions
check_php_extensions() {
    print_status "Checking required PHP extensions..."
    
    REQUIRED_EXTENSIONS=("curl" "json" "mbstring" "openssl")
    MISSING_EXTENSIONS=()
    
    for ext in "${REQUIRED_EXTENSIONS[@]}"; do
        if php -m | grep -q "^$ext$"; then
            print_success "PHP extension '$ext' is installed"
        else
            print_warning "PHP extension '$ext' is missing"
            MISSING_EXTENSIONS+=("$ext")
        fi
    done
    
    if [ ${#MISSING_EXTENSIONS[@]} -gt 0 ]; then
        print_warning "Missing PHP extensions: ${MISSING_EXTENSIONS[*]}"
        print_status "Please install missing extensions and run this script again"
        return 1
    fi
    
    return 0
}

# Function to create directories
create_directories() {
    print_status "Creating required directories..."
    
    DIRS=("logs" "downloads" "cache" "uploads")
    
    for dir in "${DIRS[@]}"; do
        if [ ! -d "$dir" ]; then
            mkdir -p "$dir"
            print_success "Created directory: $dir"
        else
            print_status "Directory already exists: $dir"
        fi
    done
}

# Function to set permissions
set_permissions() {
    print_status "Setting directory permissions..."
    
    DIRS=("logs" "downloads" "cache" "uploads")
    
    for dir in "${DIRS[@]}"; do
        if [ -d "$dir" ]; then
            chmod 755 "$dir"
            print_success "Set permissions for: $dir"
        fi
    done
}

# Function to install dependencies
install_dependencies() {
    print_status "Installing PHP dependencies..."
    
    if [ -f "composer.json" ]; then
        composer install --no-dev --optimize-autoloader
        print_success "Dependencies installed successfully"
    else
        print_error "composer.json not found"
        exit 1
    fi
}

# Function to configure application
configure_application() {
    print_status "Configuring application..."
    
    if [ ! -f "config.php" ]; then
        print_error "config.php not found. Please create it manually."
        print_status "Use config.php.example as a template"
        return 1
    fi
    
    # Check if API key is configured
    if grep -q "YOUR_GEMINI_API_KEY" config.php; then
        print_warning "Please update your Gemini API key in config.php"
        print_status "Get your API key from: https://makersuite.google.com/app/apikey"
    else
        print_success "API key appears to be configured"
    fi
    
    return 0
}

# Function to check web server
check_web_server() {
    print_status "Checking web server configuration..."
    
    if [ -f ".htaccess" ]; then
        print_success ".htaccess file found"
    else
        print_warning ".htaccess file not found"
    fi
    
    # Check if running under web server
    if [ -n "$SERVER_SOFTWARE" ] || [ -n "$HTTP_HOST" ]; then
        print_success "Running under web server"
    else
        print_warning "Not running under web server"
        print_status "Please configure your web server to point to this directory"
    fi
}

# Function to run tests
run_tests() {
    print_status "Running basic tests..."
    
    # Test PHP syntax
    if php -l config.php > /dev/null 2>&1; then
        print_success "config.php syntax is valid"
    else
        print_error "config.php has syntax errors"
        return 1
    fi
    
    if php -l generate_article.php > /dev/null 2>&1; then
        print_success "generate_article.php syntax is valid"
    else
        print_error "generate_article.php has syntax errors"
        return 1
    fi
    
    if php -l download_document.php > /dev/null 2>&1; then
        print_success "download_document.php syntax is valid"
    else
        print_error "download_document.php has syntax errors"
        return 1
    fi
    
    return 0
}

# Function to display final instructions
display_instructions() {
    echo
    echo -e "${GREEN}========================================${NC}"
    echo -e "${GREEN}  INSTALLATION COMPLETED SUCCESSFULLY!${NC}"
    echo -e "${GREEN}========================================${NC}"
    echo
    echo -e "${BLUE}Next steps:${NC}"
    echo "1. Update your Gemini API key in config.php"
    echo "2. Configure your web server to point to this directory"
    echo "3. Ensure the web server has write permissions to logs/, downloads/, and cache/"
    echo "4. Test the application by opening it in your browser"
    echo
    echo -e "${BLUE}Important files:${NC}"
    echo "- config.php: Application configuration"
    echo "- .htaccess: Apache configuration"
    echo "- composer.json: PHP dependencies"
    echo
    echo -e "${BLUE}Support:${NC}"
    echo "- Check README.md for detailed documentation"
    echo "- Review logs/app.log for any errors"
    echo "- Ensure all required PHP extensions are installed"
    echo
}

# Main installation function
main() {
    echo -e "${BLUE}========================================${NC}"
    echo -e "${BLUE}  AI Journal Generator - Installer${NC}"
    echo -e "${BLUE}========================================${NC}"
    echo
    
    print_status "Starting installation process..."
    
    # Check system requirements
    print_status "Checking system requirements..."
    
    if ! check_php_version; then
        print_error "PHP version requirement not met"
        exit 1
    fi
    
    if ! check_php_extensions; then
        print_error "Required PHP extensions are missing"
        exit 1
    fi
    
    if ! check_composer; then
        print_error "Composer installation failed"
        exit 1
    fi
    
    # Create directories and set permissions
    create_directories
    set_permissions
    
    # Install dependencies
    install_dependencies
    
    # Configure application
    if ! configure_application; then
        print_warning "Application configuration incomplete"
    fi
    
    # Check web server
    check_web_server
    
    # Run tests
    if ! run_tests; then
        print_warning "Some tests failed. Please review the errors above."
    fi
    
    # Display final instructions
    display_instructions
    
    print_success "Installation completed!"
}

# Check if script is run with root privileges
if [ "$EUID" -eq 0 ]; then
    print_warning "This script is running as root. This is not recommended for security reasons."
    read -p "Do you want to continue? (y/N): " -n 1 -r
    echo
    if [[ ! $REPLY =~ ^[Yy]$ ]]; then
        print_status "Installation cancelled"
        exit 1
    fi
fi

# Run main installation
main "$@"