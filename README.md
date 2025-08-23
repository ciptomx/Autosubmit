# 🧠 AI-Powered Journal Article Generator

Aplikasi web yang menggunakan kecerdasan buatan untuk membantu akademisi dan peneliti menghasilkan artikel jurnal ilmiah berkualitas tinggi secara otomatis. **Dioptimalkan untuk shared hosting tanpa composer!**

## ✨ Fitur Utama

### 🤖 **AI-Powered Generation**
- **Generasi Artikel Cerdas**: Menggunakan Google Gemini AI untuk menghasilkan artikel jurnal yang terstruktur dan berkualitas
- **Template Beragam**: 7+ format template jurnal (IEEE, APA, Elsevier, Springer, ACM, Nature, Indonesia)
- **Advanced Formatting**: Opsi formatting lanjutan dengan placeholder gambar, tabel, dan analisis statistik

### 📚 **Pencarian Referensi Komprehensif**
- **Multi-Database Integration**: 
  - Semantic Scholar
  - Crossref
  - arXiv
  - PubMed
  - DOAJ (Directory of Open Access Journals)
  - CORE
  - OpenAlex
- **Pencarian Referensi Otomatis**: Sistem pencarian yang cerdas dengan deduplication
- **Citation Management**: Sistem manajemen sitasi dengan 6+ style (APA, IEEE, MLA, Chicago, Harvard, Vancouver)

### 📄 **Export & Document Generation**
- **Multi-Format Export**: Download dalam format DOCX dan PDF
- **Custom Document Libraries**: Library internal untuk DOCX dan PDF generation (tanpa dependencies)
- **Template-Based Generation**: Struktur dokumen sesuai format jurnal yang dipilih

### 🤝 **Collaboration Features**
- **Real-time Collaboration**: Berbagi dan kolaborasi artikel dengan tim
- **Version Control**: Tracking perubahan dengan history lengkap
- **Comment System**: Sistem komentar dan review
- **Session Sharing**: Link sharing untuk akses kolaborasi

### 🔍 **Plagiarism Detection**
- **Multi-Algorithm Detection**: Jaccard, Cosine, Levenshtein, N-gram similarity
- **Multiple Sources**: Internal database, web search, academic databases
- **Smart Recommendations**: Saran perbaikan berdasarkan hasil deteksi
- **Chunk-based Analysis**: Analisis per bagian untuk akurasi tinggi

### 🎨 **UI/UX Modern**
- **Responsive Design**: Tampilan optimal di semua device
- **Professional Interface**: Desain yang sesuai untuk lingkungan akademis
- **Advanced Controls**: Checkbox styling, progress indicators, formatting options
- **Interactive Elements**: Real-time feedback dan loading animations

### 🔒 **Keamanan & Performance**
- **Shared Hosting Optimized**: Tidak memerlukan composer atau dependencies eksternal
- **Input Validation**: Sanitasi dan validasi data lengkap
- **Rate Limiting**: Perlindungan dari abuse
- **Caching System**: Cache untuk performa optimal

## 🚀 Cara Kerja

1. **Setup & Input**: 
   - Pilih template format jurnal (IEEE, APA, dll)
   - Masukkan judul, abstrak, kata kunci, penulis
   - Atur opsi formatting lanjutan
   
2. **Reference Management**:
   - Upload referensi manual atau biarkan sistem mencari otomatis
   - Sistem akan mencari di 7+ database akademis
   - Citation manager akan memformat sesuai style yang dipilih
   
3. **AI Processing**:
   - Gemini AI menghasilkan artikel dengan prompt yang dioptimalkan
   - Template system memastikan struktur sesuai format jurnal
   - Advanced formatting options diterapkan
   
4. **Quality Assurance**:
   - Plagiarism checker menganalisis keaslian konten
   - Citation manager memverifikasi format referensi
   - Sistem memberikan rekomendasi perbaikan
   
5. **Collaboration** (Opsional):
   - Share session untuk kolaborasi tim
   - Version control untuk tracking perubahan
   - Comment system untuk review
   
6. **Export & Download**:
   - Generate dokumen DOCX/PDF dengan library internal
   - Format sesuai template yang dipilih
   - Include citations yang terformat dengan benar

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
- **CORE API Key** - untuk akses database CORE
- **Custom Search API** - untuk Google search integration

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

### 1. Setup Template & Format
- **Pilih Template**: Pilih dari 7 format jurnal yang tersedia
  - Format Jurnal Indonesia (default)
  - IEEE Format
  - APA Format
  - Elsevier Format
  - Springer Format
  - ACM Format
  - Nature Format
- **Advanced Formatting**: Centang opsi yang diinginkan
  - ✅ Sertakan placeholder gambar/grafik
  - ✅ Sertakan placeholder tabel
  - ✅ Metodologi detail
  - ✅ Analisis statistik

### 2. Mengisi Form Artikel

#### Field Wajib:
- **Judul Artikel**: Minimal 5 karakter
- **Abstrak**: Minimal 50 karakter, jelaskan tujuan, metode, hasil penelitian
- **Kata Kunci**: Minimal 2 kata kunci dipisahkan koma

#### Field Opsional:
- **Penulis**: Masukkan nama penulis artikel
- **Referensi**: Paste referensi yang sudah ada atau biarkan kosong untuk pencarian otomatis
- **Template Khusus**: Upload file .doc/.docx/.pdf sebagai template format tambahan

### 3. Pencarian Referensi Multi-Database
- Klik tombol "Cari Referensi Otomatis"
- Sistem akan mencari di 7+ database akademis:
  - Semantic Scholar
  - Crossref
  - arXiv
  - PubMed
  - DOAJ
  - CORE
  - OpenAlex
- Citation manager akan memformat sesuai style yang dipilih

### 4. Generate Artikel dengan AI
- Klik "Generate Artikel"
- Tunggu proses (30-90 detik tergantung kompleksitas)
- Template system akan mengoptimalkan prompt untuk format yang dipilih
- Advanced formatting options akan diterapkan

### 5. Quality Assurance (Otomatis)
- **Plagiarism Check**: Analisis keaslian dengan multiple algorithms
- **Citation Verification**: Verifikasi format sitasi
- **Template Compliance**: Memastikan sesuai format jurnal

### 6. Collaboration Features (Opsional)
- **Share Session**: Dapatkan link untuk kolaborasi tim
- **Version Control**: Track semua perubahan
- **Comments**: Tambah komentar dan review
- **Real-time Updates**: Sinkronisasi perubahan antar pengguna

### 7. Download & Export
- Pilih format download (DOCX/PDF)
- File akan diformat sesuai template yang dipilih
- Include bibliography yang terformat dengan benar
- Export menggunakan library internal (tanpa dependencies)

### 8. Tips Penggunaan Lanjutan
- **Template Selection**: Pilih template sesuai target jurnal
- **Citation Style**: Pastikan style sitasi sesuai dengan template
- **Formatting Options**: Gunakan advanced options untuk artikel yang lebih komprehensif
- **Collaboration**: Manfaatkan fitur kolaborasi untuk review tim
- **Plagiarism Check**: Selalu review hasil plagiarism check sebelum submit

## 🏗️ Struktur File

```
ai-article-generator/
├── index.html                          # Halaman utama
├── style.css                          # Styling CSS dengan advanced controls
├── script.js                          # JavaScript frontend dengan fitur lengkap
├── config.php                         # Konfigurasi dan API keys
├── generate_article.php               # Backend untuk generate artikel
├── search_references.php              # Backend untuk pencarian referensi multi-database
├── download_document.php              # Backend untuk download dokumen
├── templates/
│   └── ArticleTemplates.php           # Template system untuk berbagai format jurnal
├── lib/
│   ├── SimpleDocx.php                 # Library DOCX generation (tanpa dependencies)
│   ├── SimplePdf.php                  # Library PDF generation (tanpa dependencies)
│   ├── CitationManager.php            # Citation management system
│   ├── AcademicDatabases.php          # Multi-database academic search
│   ├── CollaborationManager.php       # Collaboration features
│   └── PlagiarismChecker.php          # Plagiarism detection system
├── README.md                          # Dokumentasi lengkap
└── .htaccess                         # Konfigurasi Apache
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

## 🚀 Fitur Advanced

### 🎨 Template System
- **7+ Format Jurnal**: IEEE, APA, Elsevier, Springer, ACM, Nature, Indonesia
- **Customizable Structure**: Sesuaikan struktur artikel per template
- **Auto-formatting**: Format otomatis sesuai standar jurnal
- **Template Validation**: Validasi kesesuaian dengan format

### 📚 Multi-Database Integration
- **Semantic Scholar**: Database akademis terbesar
- **Crossref**: Metadata publikasi global
- **arXiv**: Preprint repository
- **PubMed**: Database biomedis
- **DOAJ**: Directory of Open Access Journals
- **CORE**: Agregator research papers
- **OpenAlex**: Open catalog of scholarly works

### 🔍 Citation Management
- **6 Citation Styles**: APA, IEEE, MLA, Chicago, Harvard, Vancouver
- **Auto-formatting**: Format sitasi otomatis
- **Import/Export**: BibTeX, RIS, JSON support
- **Validation**: Validasi format DOI dan URL
- **Statistics**: Analisis statistik referensi

### 🤝 Collaboration Features
- **Session Sharing**: Link sharing untuk kolaborasi
- **Version Control**: Track perubahan dengan history
- **Comment System**: Review dan feedback
- **Real-time Sync**: Sinkronisasi real-time
- **Role Management**: Editor, Reviewer, Viewer roles

### 🔍 Plagiarism Detection
- **Multi-Algorithm**: Jaccard, Cosine, Levenshtein, N-gram
- **Multiple Sources**: Internal DB, web search, academic DB
- **Smart Analysis**: Chunk-based analysis
- **Recommendations**: Saran perbaikan otomatis
- **Detailed Reports**: Report lengkap dengan similarity score

### 📄 Document Generation
- **No Dependencies**: Library internal tanpa composer
- **DOCX Support**: Full Microsoft Word compatibility
- **PDF Support**: Professional PDF generation
- **Template-based**: Sesuai format jurnal yang dipilih
- **Citation Integration**: Bibliography terintegrasi

## 🔧 Advanced Configuration

### API Keys Setup
```php
// config.php
define('GEMINI_API_KEY', 'your_gemini_api_key');
define('CORE_API_KEY', 'your_core_api_key'); // Optional
define('CUSTOM_SEARCH_API_KEY', 'your_google_api_key'); // Optional
```

### Plagiarism Checker Settings
```php
$plagiarismChecker = new PlagiarismChecker();
$plagiarismChecker->setThreshold(0.8); // Similarity threshold
$plagiarismChecker->setChunkSize(100); // Words per chunk
```

### Citation Manager Configuration
```php
$citationManager = new CitationManager();
$citationManager->setStyle('ieee'); // apa, ieee, mla, chicago, harvard, vancouver
```

## 📊 Performance & Statistics

### System Performance
- **Response Time**: < 90 seconds untuk artikel kompleks
- **Memory Usage**: Optimized untuk shared hosting
- **File Size**: Library internal < 500KB total
- **Concurrent Users**: Support multiple users

### Feature Statistics
- **Templates**: 7 format jurnal utama
- **Databases**: 7+ academic databases
- **Citation Styles**: 6 international standards
- **File Formats**: DOCX, PDF support
- **Languages**: Indonesia, English support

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
