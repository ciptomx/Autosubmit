# 🧠 AI-Powered Journal Article Generator

Aplikasi web yang menggunakan kecerdasan buatan untuk membantu akademisi dan peneliti menghasilkan artikel jurnal ilmiah berkualitas tinggi secara otomatis.

## ✨ Fitur Utama

- **🤖 AI-Generated Content**: Menggunakan Google Gemini AI untuk menghasilkan artikel jurnal yang terstruktur dan berkualitas
- **📚 Pencarian Referensi Otomatis**: Integrasi dengan Semantic Scholar dan Google Scholar untuk mencari referensi yang relevan
- **📄 Export Multi-Format**: Download hasil dalam format DOCX dan PDF
- **🎨 UI/UX Modern**: Antarmuka yang responsif dan mudah digunakan
- **🔒 Keamanan Terjamin**: Validasi input, rate limiting, dan sanitasi data
- **📱 Responsive Design**: Tampilan optimal di desktop, tablet, dan mobile

## 🚀 Cara Kerja

1. **Input Data**: Masukkan judul, abstrak, kata kunci, dan referensi
2. **Template Upload** (Opsional): Upload template artikel untuk format khusus
3. **Pencarian Referensi**: Sistem akan mencari referensi otomatis berdasarkan kata kunci
4. **Generate Artikel**: AI akan menghasilkan artikel lengkap dengan struktur akademis
5. **Download**: Unduh hasil dalam format DOCX atau PDF

## 📋 Prasyarat

### Server Requirements
- **PHP 7.4+** dengan ekstensi:
  - `curl`
  - `json`
  - `zip`
  - `dom`
  - `libxml`
- **Web Server** (Apache/Nginx)
- **SSL Certificate** (untuk HTTPS)

### API Keys
- **Google Gemini API Key** - Dapatkan dari [Google AI Studio](https://makersuite.google.com/app/apikey)

### Optional (untuk fitur tambahan)
- **Composer** - untuk library PHP tambahan
- **wkhtmltopdf** - untuk PDF generation yang lebih baik

## 🛠️ Instalasi

### 1. Clone Repository
```bash
git clone <repository-url>
cd ai-article-generator
```

### 2. Konfigurasi API Key
Edit file `config.php` dan ganti placeholder dengan API key Anda:

```php
// Ganti dengan API key Gemini Anda
define('GEMINI_API_KEY', 'your_actual_gemini_api_key_here');
```

### 3. Set Permissions
```bash
# Berikan permission yang tepat untuk direktori temporary
chmod 755 /tmp
chmod 755 .
```

### 4. Konfigurasi Web Server

#### Apache (.htaccess)
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.html [QSA,L]

# Security headers
Header always set X-Frame-Options DENY
Header always set X-Content-Type-Options nosniff
Header always set X-XSS-Protection "1; mode=block"
```

#### Nginx
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/ai-article-generator;
    index index.html;

    # Security headers
    add_header X-Frame-Options DENY;
    add_header X-Content-Type-Options nosniff;
    add_header X-XSS-Protection "1; mode=block";

    location / {
        try_files $uri $uri/ /index.html;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### 5. Test Installation
Buka browser dan akses aplikasi. Pastikan:
- Halaman utama dapat diakses
- Form validation berfungsi
- API endpoints dapat diakses

## 🔧 Konfigurasi Lanjutan

### Environment Variables
Untuk keamanan yang lebih baik, gunakan environment variables:

```bash
# .env file
GEMINI_API_KEY=your_api_key_here
DEBUG_MODE=false
RATE_LIMIT_REQUESTS=10
```

### Optimasi untuk Production

#### 1. Install Library Tambahan (Opsional)
```bash
composer require phpoffice/phpword
composer require tecnickcom/tcpdf
```

#### 2. Install wkhtmltopdf untuk PDF yang lebih baik
```bash
# Ubuntu/Debian
sudo apt-get update
sudo apt-get install wkhtmltopdf

# CentOS/RHEL
sudo yum install wkhtmltopdf

# macOS
brew install wkhtmltopdf
```

#### 3. Konfigurasi Rate Limiting
Edit `config.php` untuk menyesuaikan rate limiting:

```php
define('RATE_LIMIT_REQUESTS', 5);    // 5 requests per hour
define('RATE_LIMIT_WINDOW', 3600);   // 1 hour window
```

## 📖 Cara Penggunaan

### 1. Mengisi Form Artikel

#### Field Wajib:
- **Judul Artikel**: Minimal 5 karakter
- **Abstrak**: Minimal 50 karakter, jelaskan tujuan, metode, hasil penelitian
- **Kata Kunci**: Minimal 2 kata kunci dipisahkan koma

#### Field Opsional:
- **Referensi**: Paste referensi yang sudah ada atau biarkan kosong untuk pencarian otomatis
- **Template**: Upload file .doc/.docx/.pdf sebagai template format

### 2. Pencarian Referensi Otomatis
- Klik tombol "Cari Referensi Otomatis"
- Sistem akan mencari di Semantic Scholar dan Google Scholar
- Referensi yang ditemukan akan ditambahkan ke field referensi

### 3. Generate Artikel
- Klik "Generate Artikel"
- Tunggu proses (1-3 menit)
- Artikel akan ditampilkan dengan preview
- Download dalam format DOCX atau PDF

### 4. Tips Penggunaan
- Gunakan kata kunci yang spesifik untuk hasil yang lebih baik
- Abstrak yang detail akan menghasilkan artikel yang lebih relevan
- Upload template jika ingin mengikuti format jurnal tertentu

## 🏗️ Struktur File

```
ai-article-generator/
├── index.html              # Halaman utama
├── style.css              # Styling CSS
├── script.js              # JavaScript frontend
├── config.php             # Konfigurasi dan API keys
├── generate_article.php   # Backend untuk generate artikel
├── search_references.php  # Backend untuk pencarian referensi
├── download_document.php  # Backend untuk download dokumen
├── README.md              # Dokumentasi ini
└── .htaccess             # Konfigurasi Apache (opsional)
```

## 🔍 API Endpoints

### POST /generate_article.php
Generate artikel berdasarkan input pengguna.

**Request Body (multipart/form-data):**
```
title: string (required)
abstract: string (required)
keywords: string (required)
references: string (optional)
template: file (optional)
```

**Response:**
```json
{
  "status": "success",
  "article_text": "Generated article content...",
  "word_count": 3500,
  "generated_at": "2024-01-15 10:30:00"
}
```

### POST /search_references.php
Mencari referensi berdasarkan kata kunci.

**Request Body (JSON):**
```json
{
  "keywords": "artificial intelligence machine learning",
  "max_results": 10
}
```

**Response:**
```json
{
  "status": "success",
  "references": [
    {
      "title": "Paper title",
      "authors": ["Author 1", "Author 2"],
      "year": 2023,
      "journal": "Journal Name",
      "abstract": "Paper abstract...",
      "citation_count": 45,
      "source": "Semantic Scholar"
    }
  ],
  "count": 10
}
```

### POST /download_document.php
Download artikel dalam format DOCX atau PDF.

**Request Body (JSON):**
```json
{
  "content": "Article content...",
  "format": "docx",
  "filename": "my_article.docx"
}
```

**Response:** File download

## ⚠️ Troubleshooting

### Masalah Umum

#### 1. "Gemini API key not configured"
**Solusi:** Pastikan API key sudah diset dengan benar di `config.php`

#### 2. "ZIP extension not available"
**Solusi:** Install PHP ZIP extension:
```bash
sudo apt-get install php-zip
```

#### 3. "cURL error"
**Solusi:** 
- Pastikan cURL extension aktif
- Check firewall dan koneksi internet
- Verifikasi SSL certificates

#### 4. Rate Limiting
**Solusi:** Tunggu beberapa saat atau adjust rate limit di config

#### 5. File Upload Error
**Solusi:** 
- Check `upload_max_filesize` dan `post_max_size` di php.ini
- Pastikan direktori temp writable

### Debug Mode
Untuk troubleshooting, aktifkan debug mode di `config.php`:

```php
define('DEBUG_MODE', true);
```

## 🔒 Keamanan

### Fitur Keamanan yang Sudah Diimplementasi:
- ✅ Input sanitization dan validation
- ✅ Rate limiting per IP
- ✅ File upload validation
- ✅ CORS protection
- ✅ XSS protection
- ✅ SQL injection prevention (tidak ada database)

### Rekomendasi Tambahan:
- Gunakan HTTPS di production
- Implementasi WAF (Web Application Firewall)
- Regular security updates
- Monitor log files untuk aktivitas mencurigakan

## 📊 Monitoring dan Logging

### Log Files
- Error logs: PHP error log
- Request logs: `/tmp/article_generator_requests.log`
- Rate limit logs: `/tmp/rate_limit_*.json`

### Metrics yang Dipantau
- Jumlah request per hari
- Success/error rate
- Response time
- API usage

## 🤝 Kontribusi

Kami menerima kontribusi! Silakan:

1. Fork repository
2. Create feature branch
3. Commit changes
4. Push to branch
5. Create Pull Request

### Development Setup
```bash
# Clone untuk development
git clone <repository-url>
cd ai-article-generator

# Set debug mode
# Edit config.php: define('DEBUG_MODE', true);

# Test locally
php -S localhost:8000
```

## 📝 Lisensi

Project ini menggunakan lisensi MIT. Lihat file LICENSE untuk detail.

## 🆘 Support

Jika mengalami masalah atau membutuhkan bantuan:

1. **Check FAQ** di bagian troubleshooting
2. **Search Issues** di repository
3. **Create Issue** baru dengan detail:
   - PHP version
   - Error message
   - Steps to reproduce
   - Server configuration

## 🚀 Roadmap

### Versi Mendatang:
- [ ] Integrasi dengan lebih banyak database akademis
- [ ] Template artikel yang lebih beragam
- [ ] Collaboration features
- [ ] Advanced formatting options
- [ ] Plagiarism checker
- [ ] Citation management
- [ ] Multi-language support

## 📚 Referensi

- [Google Gemini AI Documentation](https://ai.google.dev/docs)
- [Semantic Scholar API](https://api.semanticscholar.org/)
- [PHPWord Documentation](https://phpword.readthedocs.io/)
- [TCPDF Documentation](https://tcpdf.org/docs/)

---

**Dibuat dengan ❤️ untuk komunitas akademis Indonesia**

*Versi: 1.0.0 | Terakhir diupdate: 2024*
