# Frequently Asked Questions (FAQ)

## 🤔 General Questions

### What is the AI-Powered Journal Article Generator?

The AI-Powered Journal Article Generator is a web application that uses Google's Gemini AI to automatically generate high-quality academic journal articles. It takes your research title, abstract, and keywords as input and produces a complete, well-structured academic paper.

### Who is this application for?

This application is designed for:
- **Academic researchers** writing journal papers
- **University students** working on theses or assignments
- **Lecturers** preparing course materials
- **Research institutions** generating research reports
- **Anyone** who needs well-structured academic content

### Is this application free to use?

The application itself is open-source and free to use. However, you'll need:
- A Google Gemini API key (free tier available)
- Web hosting or server to run the application
- Basic technical knowledge for setup

### What languages does it support?

Currently supports:
- **Indonesian** (default) - Formal academic Indonesian
- **English** - Academic English

More languages will be added in future versions.

## 🚀 Getting Started

### How do I get started?

1. **Clone the repository** from GitHub
2. **Install dependencies** using Composer
3. **Configure the application** with your API key
4. **Set up a web server** (Apache/Nginx)
5. **Start generating articles!**

### What do I need to run this application?

**Minimum Requirements:**
- PHP 7.4 or higher
- Web server (Apache/Nginx)
- Composer
- Google Gemini API key
- 512MB RAM
- 100MB disk space

**Recommended:**
- PHP 8.0+
- 1GB RAM
- 500MB disk space
- SSL certificate (HTTPS)

### How do I get a Google Gemini API key?

1. Visit [Google AI Studio](https://makersuite.google.com/app/apikey)
2. Sign in with your Google account
3. Click "Create API Key"
4. Copy the generated key
5. Add it to your `config.php` file

### Can I run this locally on my computer?

Yes! You can run it locally using:
- **XAMPP/WAMP/MAMP** for Windows/Mac
- **PHP built-in server** for development
- **Docker** for containerized deployment

## 📝 Using the Application

### How do I generate an article?

1. **Fill in the form:**
   - Article title (required)
   - Abstract (required, 50-300 words)
   - Keywords (required, separated by commas)
   - References (optional)

2. **Click "Generate Article"**
3. **Wait for AI processing** (30-60 seconds)
4. **Review the generated content**
5. **Download in your preferred format**

### What article lengths are available?

- **Short**: 800-1200 words (conference papers, brief reports)
- **Medium**: 1500-2500 words (journal articles, thesis chapters)
- **Long**: 3000-5000 words (comprehensive research papers, theses)

### Can I upload my own template?

Yes! You can upload:
- **Word documents** (.doc, .docx)
- **PDF files** (.pdf)
- **Maximum size**: 10MB

The AI will use your template as a reference for structure and style.

### What output formats are supported?

- **DOCX**: Microsoft Word format with proper formatting
- **PDF**: Professional PDF document
- **TXT**: Plain text for easy editing

### How long does article generation take?

**Typical generation times:**
- Short articles: 25-35 seconds
- Medium articles: 35-50 seconds
- Long articles: 45-70 seconds

Times may vary based on:
- API response speed
- Internet connection
- Content complexity
- Server performance

## 🔧 Technical Questions

### How does the AI generation work?

1. **Input Processing**: Your form data is validated and sanitized
2. **Prompt Construction**: A detailed prompt is created for Gemini AI
3. **API Call**: The prompt is sent to Google's Gemini AI
4. **Content Generation**: AI generates structured academic content
5. **Response Processing**: Content is formatted and validated
6. **Output Delivery**: Article is displayed and made available for download

### What AI model is used?

- **Model**: Google Gemini Pro
- **Temperature**: 0.7 (balanced creativity and consistency)
- **Max Tokens**: 8192
- **Safety Settings**: Medium threshold for all categories

### Can I customize the AI prompts?

Yes! You can modify the prompt structure in `generate_article.php`. The system constructs comprehensive prompts that include:
- Academic writing instructions
- Structural requirements
- Language preferences
- Quality standards
- Reference formatting

### How is content quality ensured?

**Quality measures include:**
- **Structure validation**: Ensures all required sections are present
- **Content filtering**: Removes inappropriate or low-quality content
- **Academic language**: Uses formal, professional terminology
- **Reference integration**: Includes proper citations
- **Quality scoring**: Calculates content quality metrics

### What security features are implemented?

**Security measures include:**
- **Input sanitization**: Prevents XSS attacks
- **CSRF protection**: Prevents cross-site request forgery
- **Rate limiting**: Prevents API abuse (10 requests/hour)
- **File validation**: Secure file upload handling
- **Security headers**: Modern web security standards
- **Access control**: Restricted access to sensitive files

## 📊 Content and Quality

### How accurate is the generated content?

The AI generates content based on:
- **Your input data** (title, abstract, keywords)
- **Academic writing standards** and best practices
- **General knowledge** from Gemini's training data

**Important**: Always review and edit generated content before submission. The AI assists with structure and writing, but you're responsible for accuracy and originality.

### Can I edit the generated content?

Absolutely! The generated content is a starting point. You can:
- **Edit directly** in the web interface
- **Download and edit** in Word or other editors
- **Customize** to match your specific needs
- **Add your own research** and findings

### Does the AI plagiarize content?

No, the AI generates **original content** based on:
- **Your specific input** and requirements
- **General knowledge** and writing patterns
- **Academic standards** and structures

However, always:
- **Review content** for accuracy
- **Check for originality** using plagiarism detection tools
- **Add your own research** and insights

### How are references generated?

References are generated in several ways:
- **From your input**: If you provide references, they're integrated
- **AI-generated**: Relevant academic references are created
- **Format**: Standard academic citation format
- **Verification**: You should verify and supplement references

### What academic standards are followed?

The application follows:
- **Standard academic structure**: Introduction, Literature Review, Methodology, Results, Conclusion
- **Formal language**: Academic writing style and terminology
- **Proper formatting**: Consistent paragraph structure and flow
- **Citation practices**: Academic reference standards

## 🚨 Troubleshooting

### I'm getting an "API key not configured" error

**Solution:**
1. Check that `config.php` exists
2. Verify your Gemini API key is correct
3. Ensure the API key is not "YOUR_GEMINI_API_KEY"
4. Check file permissions and syntax

### Article generation is taking too long

**Possible causes:**
- Slow internet connection
- API rate limiting
- Server performance issues
- Large content requests

**Solutions:**
- Use shorter article length
- Check internet connection
- Verify API key validity
- Monitor server resources

### File uploads aren't working

**Check:**
- File size (must be < 10MB)
- File type (.doc, .docx, .pdf only)
- Directory permissions (uploads/ folder)
- Web server configuration

### Generated files won't download

**Solutions:**
- Check `downloads/` directory permissions
- Verify web server configuration
- Check file generation logs
- Ensure sufficient disk space

### The application shows errors

**Debugging steps:**
1. Check `logs/app.log` for error details
2. Enable debug mode in `config.php`
3. Verify PHP error reporting settings
4. Check web server error logs

## 💰 Costs and Pricing

### How much does the API cost?

**Google Gemini API pricing:**
- **Free tier**: 15 requests per minute
- **Paid tier**: $0.0005 per 1K characters input, $0.0015 per 1K characters output

**Typical costs:**
- Short article: ~$0.01-0.02
- Medium article: ~$0.02-0.05
- Long article: ~$0.05-0.10

### Are there usage limits?

**API limits:**
- **Rate limit**: 15 requests per minute
- **Application limit**: 10 requests per hour (configurable)
- **Token limit**: 8192 tokens per request

### Can I use this commercially?

Yes! The application is MIT licensed, which means:
- **Commercial use** is allowed
- **Modification** is permitted
- **Distribution** is allowed
- **Attribution** is required

## 🔮 Future Features

### What features are planned?

**Upcoming features:**
- **Multi-language support** expansion
- **Advanced templates** and formatting
- **Citation management** system
- **Collaborative editing** features
- **Analytics dashboard**
- **RESTful API** endpoints

### Can I request new features?

Yes! We welcome feature requests:
1. **Create an issue** on GitHub
2. **Describe the feature** clearly
3. **Provide use cases** and examples
4. **Discuss implementation** approach

### How often is the application updated?

**Update schedule:**
- **Bug fixes**: As needed
- **Minor features**: Monthly
- **Major releases**: Quarterly
- **Security updates**: Immediately

## 📚 Support and Community

### Where can I get help?

**Support channels:**
- **Documentation**: README.md and guides
- **GitHub Issues**: Bug reports and feature requests
- **GitHub Discussions**: Community support
- **Email**: Direct support for complex issues

### How can I contribute?

**Contribution opportunities:**
- **Code contributions**: Bug fixes and new features
- **Documentation**: Improving guides and examples
- **Testing**: Finding and reporting issues
- **Community**: Helping other users

### Is there a community forum?

Yes! We have:
- **GitHub Discussions**: General questions and discussions
- **GitHub Issues**: Bug reports and feature requests
- **Contributor community**: Active developers and users

### Can I use this in my organization?

Absolutely! The application is suitable for:
- **Universities** and research institutions
- **Companies** and organizations
- **Government agencies**
- **Non-profit organizations**

## 🔒 Privacy and Data

### Is my data secure?

**Security measures:**
- **No data storage**: Content is not permanently stored
- **Secure transmission**: HTTPS encryption
- **Input validation**: Prevents malicious input
- **Access control**: Restricted file access

### Does the application store my articles?

**Data handling:**
- **Generated content**: Temporarily stored for download
- **User inputs**: Not permanently stored
- **Logs**: Minimal logging for debugging
- **Cleanup**: Automatic cleanup of old files

### Can I use this offline?

**Offline capabilities:**
- **Limited functionality**: Requires internet for AI generation
- **Template processing**: Can work with uploaded files
- **Document generation**: Works offline for existing content
- **Future plans**: Offline AI models under consideration

## 🎯 Best Practices

### How can I get the best results?

**Tips for optimal results:**
1. **Clear title**: Specific and descriptive
2. **Detailed abstract**: Comprehensive summary
3. **Relevant keywords**: Use academic terminology
4. **Quality template**: Well-formatted reference document
5. **Review and edit**: Always customize generated content

### What should I avoid?

**Common mistakes:**
- **Vague titles**: Too broad or unclear
- **Short abstracts**: Insufficient detail
- **Generic keywords**: Too common or broad
- **No review**: Submitting without editing
- **Over-reliance**: Using AI as sole content source

### How should I use the generated content?

**Recommended workflow:**
1. **Generate content** using the AI
2. **Review and edit** for accuracy
3. **Add your research** and findings
4. **Customize** to your specific needs
5. **Verify** all information and references
6. **Submit** your final document

---

## 📞 Still Have Questions?

If you couldn't find the answer here:

1. **Check the documentation** in README.md
2. **Search existing issues** on GitHub
3. **Ask the community** in GitHub Discussions
4. **Create a new issue** for specific problems
5. **Contact the maintainers** directly

**Remember**: This FAQ is constantly updated based on user questions and feedback. If you have a question that should be added here, please let us know! 🚀