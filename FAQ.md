# AI Journal Generator - Frequently Asked Questions

## 🚀 Installation & Setup

### Q: Do I need Composer to install this application?
**A: No!** This application is designed to work without Composer. You can install it manually by downloading the required libraries and running the setup scripts.

### Q: How do I install without Composer?
**A:**
1. Clone the repository
2. Run `./install.sh` (automated setup)
3. Or manually create directories and run `php setup_libs.php`
4. Download libraries manually (see `libraries.md`)

### Q: What libraries do I need to download manually?
**A:**
- **PHPWord**: For DOCX generation (optional)
- **TCPDF**: For PDF generation (optional)
- **Core functionality**: Works without external libraries

### Q: Can I use the application without downloading libraries?
**A: Yes!** The application includes fallback methods for document generation:
- **DOCX**: Basic XML-based generation
- **PDF**: HTML-based generation
- **TXT**: Always available

## 🔧 Configuration

### Q: Where do I get a Gemini API key?
**A:** Visit [Google AI Studio](https://makersuite.google.com/app/apikey) to create your API key.

### Q: How do I configure the application?
**A:** Edit `config.php` and add your Gemini API key. The file is created automatically during setup.

### Q: What are the default settings?
**A:** Default settings include:
- Rate limiting: 10 requests per hour
- File upload limit: 10MB
- Supported formats: .doc, .docx, .pdf
- Language: Indonesian (configurable)

## 📝 Usage

### Q: How do I generate an article?
**A:**
1. Fill in the form (title, abstract, keywords)
2. Upload template (optional)
3. Click "Generate Article"
4. Wait for AI processing (30-60 seconds)
5. Download in your preferred format

### Q: What formats can I download?
**A:** DOCX, PDF, and TXT formats are supported.

### Q: How long does generation take?
**A:** Typically 30-60 seconds, depending on article length and complexity.

### Q: Can I customize the article length?
**A:** Yes, you can specify short, medium, or long articles in the configuration.

## 🛠️ Technical Issues

### Q: The application shows "Library not found" errors
**A:** This is normal if you haven't downloaded external libraries. The application will use fallback methods.

### Q: How do I enable full library support?
**A:** Download PHPWord and TCPDF from their GitHub releases and extract to the `libs/` directory.

### Q: What PHP version do I need?
**A:** PHP 7.4 or higher is required.

### Q: What PHP extensions are required?
**A:** curl, json, mbstring, and zip extensions are required.

### Q: How do I check if my setup is working?
**A:** Run `php test_libs.php` to verify your installation.

## 🔒 Security

### Q: Is my API key secure?
**A:** Yes, API keys are stored in `config.php` which is protected by `.htaccess` rules.

### Q: What security features are included?
**A:** CSRF protection, rate limiting, input sanitization, and security headers.

### Q: Can I use this in production?
**A:** Yes, but ensure proper security configuration and HTTPS setup.

## 🐳 Docker

### Q: Can I use Docker with this application?
**A:** Yes! Docker support is included with `docker-compose.yml`.

### Q: How do I run with Docker?
**A:** Run `make docker-build` and `make docker-run` or use `docker-compose up`.

### Q: Do I need to install libraries in Docker?
**A:** No, the Docker setup handles library management automatically.

## 📱 Compatibility

### Q: Does it work on mobile devices?
**A:** Yes, the interface is fully responsive and works on all devices.

### Q: What browsers are supported?
**A:** Modern browsers (Chrome, Firefox, Safari, Edge) with JavaScript enabled.

### Q: Can I use it offline?
**A:** No, an internet connection is required for AI generation and API calls.

## 🔄 Updates & Maintenance

### Q: How do I update the application?
**A:** Pull the latest changes from Git and run `php setup_libs.php` again.

### Q: How do I backup my data?
**A:** Backup the `downloads/`, `logs/`, and `config.php` files.

### Q: How do I clean up old files?
**A:** The application automatically cleans up files older than 24 hours.

## 🆘 Troubleshooting

### Q: I get "Rate limit exceeded" errors
**A:** This means you've exceeded 10 requests per hour. Wait for the limit to reset.

### Q: File uploads fail
**A:** Check file size (max 10MB) and type (.doc, .docx, .pdf only).

### Q: The page doesn't load
**A:** Check if your web server is running and PHP is properly configured.

### Q: I get permission errors
**A:** Ensure the `downloads/`, `logs/`, and `cache/` directories are writable.

## 🌟 Advanced Features

### Q: Can I customize the AI prompt?
**A:** Yes, edit the prompt construction in `generate_article.php`.

### Q: Can I add new output formats?
**A:** Yes, extend the `download_document.php` file with new format handlers.

### Q: Can I integrate with other AI services?
**A:** Yes, modify the API integration in `generate_article.php`.

### Q: How do I add user authentication?
**A:** This requires additional development. See the roadmap in `README.md`.

## 📚 Support & Community

### Q: Where can I get help?
**A:** Check the documentation, create an issue on GitHub, or contact the community.

### Q: Can I contribute to the project?
**A:** Yes! See `CONTRIBUTING.md` for guidelines.

### Q: Is this open source?
**A:** Yes, this project is open source under the MIT License.

### Q: Where can I report bugs?
**A:** Create an issue on GitHub with detailed information about the problem.

---

**Still have questions?** Check the documentation or create an issue on GitHub!