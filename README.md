# AI-Powered Journal Article Generator

A sophisticated web application that generates high-quality academic journal articles using Google's Gemini AI. Built with modern web technologies and designed specifically for academic researchers and writers.

## 🌟 Features

- **AI-Powered Generation**: Uses Google Gemini AI to create coherent, well-structured academic articles
- **Professional UI/UX**: Clean, responsive interface designed for academic users
- **Multiple Output Formats**: Generate articles in DOCX, PDF, and TXT formats
- **Template Upload**: Support for .doc, .docx, and .pdf template files
- **Smart Validation**: Comprehensive form validation and error handling
- **Security Features**: CSRF protection, rate limiting, and input sanitization
- **Responsive Design**: Works seamlessly on desktop, tablet, and mobile devices
- **Academic Structure**: Follows standard academic article format (Introduction, Literature Review, Methodology, Results, Conclusion)

## 🚀 Quick Start

### Prerequisites

- PHP 7.4 or higher
- Apache/Nginx web server (or PHP built-in server)
- Google Gemini API key
- **No Composer required!** 🎉

### Installation (No Composer Required)

#### Option 1: Automated Setup (Recommended)
1. **Clone the repository**
   ```bash
   git clone https://github.com/yourusername/ai-journal-generator.git
   cd ai-journal-generator
   ```

2. **Run the installation script**
   ```bash
   chmod +x install.sh
   ./install.sh
   ```

3. **Configure the application**
   - Edit `config.php` and add your Gemini API key
   - Get your API key from [Google AI Studio](https://makersuite.google.com/app/apikey)

#### Option 2: Manual Setup
1. **Create directories**
   ```bash
   mkdir -p libs/phpword libs/tcpdf logs downloads cache uploads
   ```

2. **Download libraries manually** (see `libraries.md` for details)
   - Download PHPWord and TCPDF from their GitHub releases
   - Extract to `libs/phpword/` and `libs/tcpdf/` respectively

3. **Run setup script**
   ```bash
   php setup_libs.php
   php test_libs.php
   ```

4. **Configure the application**
   - Copy `config.php.example` to `config.php`
   - Edit `config.php` and add your Gemini API key

### Start the Application
```bash
# Using PHP built-in server
php -S localhost:8080

# Or using Apache/Nginx
# Point your web server to the project directory
# Ensure the `downloads/`, `logs/`, and `cache/` directories are writable
```

## ⚙️ Configuration

### API Configuration

Edit `config.php` and update the following:

```php
// Replace with your actual Gemini API key
define('GEMINI_API_KEY', 'YOUR_ACTUAL_API_KEY_HERE');

// API endpoint (usually doesn't need to change)
define('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent');
```

### Application Settings

```php
// Article length preferences
define('DEFAULT_ARTICLE_LENGTH', 'medium'); // short, medium, long

// Language settings
define('DEFAULT_LANGUAGE', 'id'); // id for Indonesian, en for English

// Security settings
define('CSRF_TOKEN_ENABLED', true);
define('RATE_LIMIT_ENABLED', true);
define('MAX_REQUESTS_PER_HOUR', 10);
```

## 📖 Usage Guide

### 1. Article Information

Fill in the required fields:
- **Article Title**: Enter a descriptive title for your research
- **Abstract**: Provide a comprehensive summary (50-300 words)
- **Keywords**: Enter relevant keywords separated by commas
- **References**: Optionally paste existing references or leave empty for AI-generated ones

### 2. Template Upload (Optional)

- Upload a template file (.doc, .docx, or .pdf)
- The AI will use this as a reference for structure and style
- Supported file size: up to 10MB

### 3. Generate Article

- Click "Generate Article" button
- Wait for AI processing (usually 30-60 seconds)
- Review the generated content

### 4. Download Options

- **DOCX**: Microsoft Word format with proper formatting
- **PDF**: Professional PDF document
- **TXT**: Plain text format for easy editing

## 🏗️ Architecture

### Frontend
- **HTML5**: Semantic markup with modern structure
- **CSS3**: Responsive design using Flexbox and Grid
- **JavaScript**: ES6+ with async/await for API calls
- **Font Awesome**: Professional icons
- **Google Fonts**: Inter font family for readability

### Backend
- **PHP 7.4+**: Modern PHP with type hints and error handling
- **cURL**: HTTP client for API communication
- **PHPWord**: DOCX document generation (optional, with fallback)
- **TCPDF**: PDF document generation (optional, with fallback)
- **Manual Library Management**: No Composer required

### Security Features
- **Input Sanitization**: XSS protection
- **CSRF Protection**: Cross-site request forgery prevention
- **Rate Limiting**: API abuse prevention
- **File Upload Validation**: Secure file handling
- **Security Headers**: Modern web security standards

## 🔧 Development

### Project Structure

```
ai-journal-generator/
├── index.html              # Main application interface
├── style.css               # Application styling
├── script.js               # Frontend functionality
├── config.php              # Configuration and settings
├── generate_article.php    # Main AI generation script
├── download_document.php   # Document generation script
├── setup_libs.php          # Library setup script
├── test_libs.php           # Library testing script
├── libraries.md            # Manual library installation guide
├── .htaccess               # Apache configuration
├── libs/                   # External libraries (optional)
│   ├── phpword/           # PHPWord for DOCX generation
│   ├── tcpdf/             # TCPDF for PDF generation
│   └── autoload.php       # Custom autoloader
├── downloads/              # Generated documents
├── logs/                   # Application logs
├── cache/                  # Temporary files
└── README.md               # This file
```

### Adding New Features

1. **New Output Format**: Add format handling in `download_document.php`
2. **Additional AI Models**: Extend `generate_article.php` with new API endpoints
3. **Enhanced Validation**: Update validation functions in `config.php`
4. **UI Improvements**: Modify `style.css` and `script.js`

### Testing

```bash
# Run PHP unit tests
composer test

# Check code quality
composer cs-check

# Fix code style issues
composer cs-fix

# Static analysis
composer stan
```

## 🌐 API Integration

### Gemini AI API

The application integrates with Google's Gemini AI API:

- **Model**: gemini-pro
- **Temperature**: 0.7 (balanced creativity and consistency)
- **Max Tokens**: 8192
- **Safety Settings**: Medium threshold for all categories

### Custom Prompts

The system constructs detailed prompts that include:
- Academic writing instructions
- Structural requirements
- Language preferences
- Quality standards
- Reference formatting

## 📱 Responsive Design

The application is fully responsive and works on:
- **Desktop**: Full-featured interface with side-by-side layout
- **Tablet**: Optimized for touch interaction
- **Mobile**: Stacked layout with touch-friendly controls

## 🔒 Security Considerations

- **API Key Protection**: Never expose your Gemini API key in client-side code
- **Input Validation**: All user inputs are sanitized and validated
- **File Upload Security**: Strict file type and size restrictions
- **Rate Limiting**: Prevents API abuse and ensures fair usage
- **HTTPS Recommended**: Use SSL/TLS in production environments

## 🚨 Troubleshooting

### Common Issues

1. **API Key Error**
   - Verify your Gemini API key in `config.php`
   - Check API key permissions and quotas

2. **File Generation Fails**
   - Ensure `downloads/` directory is writable
   - Check PHP memory limits and execution time

3. **Upload Issues**
   - Verify file size limits in `.htaccess`
   - Check file type restrictions

4. **Performance Issues**
   - Enable caching in `config.php`
   - Monitor API response times

### Debug Mode

Enable debug mode in `config.php`:

```php
define('DEBUG_MODE', true);
```

This will show detailed error messages and stack traces.

## 📊 Performance Optimization

- **Caching**: Built-in caching for API responses
- **Compression**: Gzip compression for static assets
- **Minification**: Optimized CSS and JavaScript delivery
- **CDN Ready**: Font Awesome and Google Fonts from CDN

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests if applicable
5. Submit a pull request

### Coding Standards

- Follow PSR-12 coding standards
- Use meaningful variable and function names
- Add comments for complex logic
- Include error handling for all external calls

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🙏 Acknowledgments

- **Google Gemini AI**: For providing the AI generation capabilities
- **PHPWord**: For DOCX document generation
- **TCPDF**: For PDF document generation
- **Font Awesome**: For professional icons
- **Google Fonts**: For typography

## 📞 Support

- **Issues**: Report bugs via GitHub Issues
- **Documentation**: Check this README and inline code comments
- **Community**: Join our discussion forum

## 🔮 Future Enhancements

- **Multi-language Support**: Additional language options
- **Citation Management**: Integration with reference managers
- **Collaborative Editing**: Real-time collaboration features
- **Advanced Templates**: More sophisticated template processing
- **Analytics Dashboard**: Usage statistics and insights
- **API Endpoints**: RESTful API for third-party integration

---

**Built with ❤️ for the academic community**

*This application is designed to assist researchers and writers in creating high-quality academic content. Always review and edit generated content before submission to ensure accuracy and compliance with journal requirements.*
