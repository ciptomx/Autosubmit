# AI Journal Generator - Support Guide

## 🆘 Getting Help

### 📚 Self-Help Resources

Before contacting support, please check these resources:

1. **📖 Documentation**
   - `README.md` - Complete setup and usage guide
   - `libraries.md` - Manual library installation guide
   - `FAQ.md` - Frequently asked questions
   - `demo.md` - Usage examples and demonstrations

2. **🔧 Troubleshooting Scripts**
   - `setup_libs.php` - Library setup and verification
   - `test_libs.php` - Comprehensive system testing
   - `install.sh` - Automated installation script

3. **📝 Configuration Files**
   - `config.php.example` - Configuration template
   - `.htaccess` - Web server configuration
   - `docker-compose.yml` - Docker deployment

### 🚨 Common Issues & Solutions

#### Installation Problems

**Issue**: "PHP version not supported"
```
❌ Error: PHP 7.4 or higher is required. Current version: 7.2.0
```
**Solution**: Upgrade PHP to version 7.4 or higher

**Issue**: "Missing PHP extensions"
```
❌ Missing PHP extensions: curl, json, mbstring
```
**Solution**: Install required PHP extensions:
```bash
# Ubuntu/Debian
sudo apt-get install php7.4-curl php7.4-json php7.4-mbstring php7.4-zip

# CentOS/RHEL
sudo yum install php-curl php-json php-mbstring php-zip

# macOS (with Homebrew)
brew install php@7.4
```

**Issue**: "Permission denied" errors
```
❌ Failed to create: downloads
❌ Downloads directory is not writable
```
**Solution**: Fix directory permissions:
```bash
chmod 755 downloads logs cache uploads libs
chown -R www-data:www-data downloads logs cache uploads libs
```

#### Library Issues

**Issue**: "PHPWord library not found"
```
⚠️  PHPWord library not found
   Download from: https://github.com/PHPOffice/PHPWord/releases
```
**Solution**: Download and install PHPWord manually:
```bash
# Download PHPWord
wget https://github.com/PHPOffice/PHPWord/archive/refs/tags/1.0.0.zip
unzip 1.0.0.zip
mv PHPWord-1.0.0/src/* libs/phpword/

# Run setup
php setup_libs.php
```

**Issue**: "TCPDF library not found"
```
⚠️  TCPDF library not found
   Download from: https://github.com/tecnickcom/TCPDF/releases
```
**Solution**: Download and install TCPDF manually:
```bash
# Download TCPDF
wget https://github.com/tecnickcom/TCPDF/archive/refs/tags/6.6.0.zip
unzip 6.6.0.zip
mv TCPDF-6.6.0/* libs/tcpdf/

# Run setup
php setup_libs.php
```

#### API Issues

**Issue**: "API key not configured"
```
❌ API key not configured
```
**Solution**: Configure your Gemini API key:
```bash
# Copy configuration template
cp config.php.example config.php

# Edit config.php and add your API key
nano config.php
```

**Issue**: "Rate limit exceeded"
```
❌ Rate limit exceeded
```
**Solution**: Wait for the hourly limit to reset or adjust limits in `config.php`

**Issue**: "cURL error: SSL certificate problem"
```
❌ cURL error: SSL certificate problem
```
**Solution**: Update SSL certificates or disable SSL verification (development only):
```php
// In generate_article.php, add to cURL options:
CURLOPT_SSL_VERIFYPEER => false,
CURLOPT_SSL_VERIFYHOST => false,
```

#### Document Generation Issues

**Issue**: "Failed to create DOCX file"
```
❌ Failed to create DOCX file
```
**Solution**: Check PHPWord installation or use fallback generation

**Issue**: "Failed to create PDF file"
```
❌ Failed to create PDF file
```
**Solution**: Check TCPDF installation or use fallback generation

**Issue**: "File download not working"
```
❌ File download not working
```
**Solution**: Check directory permissions and web server configuration

### 🛠️ Diagnostic Commands

#### System Information
```bash
# Check PHP version
php -v

# Check PHP extensions
php -m

# Check PHP configuration
php --ini

# Check web server status
systemctl status apache2  # or nginx
```

#### Application Testing
```bash
# Test library setup
php setup_libs.php

# Test library functionality
php test_libs.php

# Test PHP syntax
php -l config.php
php -l generate_article.php
php -l download_document.php

# Check file permissions
ls -la downloads/ logs/ cache/ uploads/ libs/
```

#### Log Analysis
```bash
# Check application logs
tail -f logs/app.log

# Check web server logs
tail -f /var/log/apache2/error.log  # Apache
tail -f /var/log/nginx/error.log    # Nginx

# Check PHP error log
tail -f /var/log/php/error.log
```

### 🔧 Manual Fixes

#### Reset Application State
```bash
# Clean up generated files
rm -rf downloads/* logs/*.log cache/*

# Recreate directories
mkdir -p downloads logs cache uploads libs/phpword libs/tcpdf

# Set permissions
chmod 755 downloads logs cache uploads libs
chown -R www-data:www-data downloads logs cache uploads libs

# Run setup again
php setup_libs.php
```

#### Fix Library Issues
```bash
# Remove corrupted libraries
rm -rf libs/phpword/* libs/tcpdf/*

# Reinstall libraries
php setup_libs.php

# Test functionality
php test_libs.php
```

#### Fix Configuration Issues
```bash
# Backup current config
cp config.php config.php.backup

# Restore from template
cp config.php.example config.php

# Edit configuration
nano config.php
```

### 🐳 Docker Support

#### Docker Issues
**Issue**: "Container won't start"
```bash
# Check container logs
docker logs ai-journal-generator

# Check container status
docker ps -a

# Restart container
docker-compose restart app
```

**Issue**: "Volume mounting problems"
```bash
# Check volume permissions
ls -la downloads/ logs/ cache/ uploads/ libs/

# Fix volume permissions
chmod 755 downloads logs cache uploads libs
chown -R 1000:1000 downloads logs cache uploads libs
```

**Issue**: "Port conflicts"
```bash
# Check port usage
netstat -tulpn | grep :8080

# Change port in docker-compose.yml
ports:
  - "8081:80"  # Use different port
```

### 📞 Contact Support

#### When to Contact Support

Contact support when:
- ✅ You've tried all self-help resources
- ✅ You've run diagnostic commands
- ✅ You've attempted manual fixes
- ✅ The issue persists after troubleshooting

#### Information to Include

When contacting support, please provide:

1. **System Information**
   - Operating system and version
   - PHP version (`php -v`)
   - Web server type and version
   - Available PHP extensions (`php -m`)

2. **Error Details**
   - Complete error message
   - Error log entries
   - Steps to reproduce the issue
   - Screenshots if applicable

3. **Configuration Details**
   - Contents of `config.php` (remove API key)
   - Web server configuration
   - Directory permissions (`ls -la`)

4. **Troubleshooting Attempts**
   - Commands you've tried
   - Results of diagnostic scripts
   - Manual fixes attempted

#### Support Channels

1. **GitHub Issues**
   - Create an issue at: https://github.com/yourusername/ai-journal-generator/issues
   - Use appropriate issue template
   - Include all required information

2. **Community Support**
   - GitHub Discussions
   - Community forums
   - User groups

3. **Direct Support**
   - Email: support@aijournalgenerator.com
   - Response time: 24-48 hours

### 🎯 Prevention Tips

#### Regular Maintenance
```bash
# Weekly cleanup
php cleanup_old_files.php

# Monthly updates
git pull origin main
php setup_libs.php

# Quarterly security review
php security_check.php
```

#### Monitoring
```bash
# Check disk space
df -h

# Check memory usage
free -h

# Check log file sizes
du -sh logs/* downloads/* cache/*
```

#### Backup Strategy
```bash
# Backup configuration
cp config.php config.php.backup.$(date +%Y%m%d)

# Backup generated content
tar -czf downloads_backup_$(date +%Y%m%d).tar.gz downloads/

# Backup logs
tar -czf logs_backup_$(date +%Y%m%d).tar.gz logs/
```

---

**Remember**: Most issues can be resolved using the self-help resources and diagnostic tools provided. Contact support only when you've exhausted all other options.

**Quick Fix**: If you're completely stuck, try running `./install.sh` again to reset your installation to a known good state.