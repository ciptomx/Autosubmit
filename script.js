// ===== DOM Elements =====
const articleForm = document.getElementById('articleForm');
const generateBtn = document.getElementById('generateBtn');
const searchReferencesBtn = document.getElementById('searchReferencesBtn');
const outputSection = document.getElementById('outputSection');
const outputContent = document.getElementById('outputContent');
const fileInput = document.getElementById('template');
const fileInfo = document.getElementById('file-info');

// Form input elements
const titleInput = document.getElementById('title');
const abstractInput = document.getElementById('abstract');
const keywordsInput = document.getElementById('keywords');
const referencesInput = document.getElementById('references');

// Error message elements
const titleError = document.getElementById('title-error');
const abstractError = document.getElementById('abstract-error');
const keywordsError = document.getElementById('keywords-error');

// ===== Utility Functions =====

/**
 * Display error message for a specific field
 */
function showError(errorElement, message) {
    errorElement.textContent = message;
    errorElement.style.display = 'block';
}

/**
 * Clear error message for a specific field
 */
function clearError(errorElement) {
    errorElement.textContent = '';
    errorElement.style.display = 'none';
}

/**
 * Clear all error messages
 */
function clearAllErrors() {
    clearError(titleError);
    clearError(abstractError);
    clearError(keywordsError);
}

/**
 * Validate individual form fields
 */
function validateField(field, errorElement, minLength = 1) {
    const value = field.value.trim();
    
    if (value.length === 0) {
        showError(errorElement, 'Field ini wajib diisi');
        return false;
    }
    
    if (value.length < minLength) {
        showError(errorElement, `Minimal ${minLength} karakter diperlukan`);
        return false;
    }
    
    clearError(errorElement);
    return true;
}

/**
 * Validate form data
 */
function validateForm() {
    clearAllErrors();
    
    let isValid = true;
    
    // Validate title (minimum 5 characters)
    if (!validateField(titleInput, titleError, 5)) {
        isValid = false;
    }
    
    // Validate abstract (minimum 50 characters)
    if (!validateField(abstractInput, abstractError, 50)) {
        isValid = false;
    }
    
    // Validate keywords (minimum 3 characters)
    if (!validateField(keywordsInput, keywordsError, 3)) {
        isValid = false;
    }
    
    // Additional keyword validation
    const keywords = keywordsInput.value.trim();
    if (keywords && keywords.split(',').length < 2) {
        showError(keywordsError, 'Masukkan minimal 2 kata kunci yang dipisahkan dengan koma');
        isValid = false;
    }
    
    return isValid;
}

/**
 * Show loading state on button
 */
function showLoadingState(button) {
    button.classList.add('loading');
    button.disabled = true;
}

/**
 * Hide loading state on button
 */
function hideLoadingState(button) {
    button.classList.remove('loading');
    button.disabled = false;
}

/**
 * Display status message in output section
 */
function displayStatus(message, type = 'info') {
    outputSection.style.display = 'block';
    outputContent.innerHTML = `
        <div class="status-message status-${type}">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-triangle' : 'info-circle'}"></i>
            ${message}
        </div>
    `;
    
    // Smooth scroll to output section
    outputSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

/**
 * Display download link for generated article
 */
function displayDownloadLink(articleText) {
    const downloadSection = `
        <div class="status-message status-success">
            <i class="fas fa-check-circle"></i>
            Artikel berhasil digenerate!
        </div>
        <div style="margin-top: 1rem; text-align: center;">
            <button onclick="downloadArticle('${encodeURIComponent(articleText)}')" class="download-link">
                <i class="fas fa-download"></i>
                Download Artikel (.docx)
            </button>
            <button onclick="downloadArticlePDF('${encodeURIComponent(articleText)}')" class="download-link" style="margin-left: 1rem; background: #e74c3c;">
                <i class="fas fa-file-pdf"></i>
                Download PDF
            </button>
        </div>
        <div style="margin-top: 1rem;">
            <h4>Preview Artikel:</h4>
            <div style="max-height: 300px; overflow-y: auto; background: white; padding: 1rem; border-radius: 0.5rem; text-align: left; white-space: pre-wrap; font-family: 'Times New Roman', serif; line-height: 1.6;">
                ${articleText.substring(0, 1000)}${articleText.length > 1000 ? '...' : ''}
            </div>
        </div>
    `;
    
    outputContent.innerHTML = downloadSection;
}

/**
 * Handle file upload
 */
function handleFileUpload() {
    const file = fileInput.files[0];
    
    if (file) {
        const fileSize = (file.size / 1024 / 1024).toFixed(2); // MB
        const fileName = file.name;
        
        fileInfo.innerHTML = `
            <i class="fas fa-file-check"></i>
            File terpilih: <strong>${fileName}</strong> (${fileSize} MB)
        `;
        fileInfo.classList.add('show');
    } else {
        fileInfo.classList.remove('show');
    }
}

/**
 * Search references automatically based on keywords
 */
async function searchReferences() {
    const keywords = keywordsInput.value.trim();
    
    if (!keywords) {
        displayStatus('Masukkan kata kunci terlebih dahulu untuk mencari referensi', 'error');
        return;
    }
    
    showLoadingState(searchReferencesBtn);
    displayStatus('Mencari referensi berdasarkan kata kunci...', 'info');
    
    try {
        const response = await fetch('/workspace/search_references.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ keywords: keywords })
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        
        if (data.status === 'success') {
            // Format references and add to textarea
            let formattedRefs = '';
            data.references.forEach((ref, index) => {
                const authors = Array.isArray(ref.authors) ? ref.authors.join(', ') : ref.authors || 'Unknown Author';
                formattedRefs += `${index + 1}. ${authors} (${ref.year || 'n.d.'}). ${ref.title}. ${ref.journal || 'Journal'}.\n\n`;
            });
            
            if (referencesInput.value.trim()) {
                referencesInput.value += '\n\n' + formattedRefs;
            } else {
                referencesInput.value = formattedRefs;
            }
            
            displayStatus(`Berhasil menemukan ${data.references.length} referensi yang relevan`, 'success');
        } else {
            displayStatus(data.message || 'Gagal mencari referensi', 'error');
        }
    } catch (error) {
        console.error('Error searching references:', error);
        displayStatus('Terjadi kesalahan saat mencari referensi. Silakan coba lagi.', 'error');
    } finally {
        hideLoadingState(searchReferencesBtn);
    }
}

/**
 * Generate article using AI
 */
async function generateArticle(formData) {
    try {
        const response = await fetch('/workspace/generate_article.php', {
            method: 'POST',
            body: formData
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        
        if (data.status === 'success') {
            displayDownloadLink(data.article_text);
        } else {
            displayStatus(data.message || 'Gagal menggenerate artikel', 'error');
        }
    } catch (error) {
        console.error('Error generating article:', error);
        displayStatus('Terjadi kesalahan saat menggenerate artikel. Silakan coba lagi.', 'error');
    }
}

/**
 * Download article as DOCX
 */
async function downloadArticle(encodedText) {
    const articleText = decodeURIComponent(encodedText);
    
    try {
        const response = await fetch('/workspace/download_document.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ 
                content: articleText,
                format: 'docx',
                filename: 'artikel_jurnal_' + Date.now() + '.docx'
            })
        });
        
        if (response.ok) {
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.style.display = 'none';
            a.href = url;
            a.download = 'artikel_jurnal_' + Date.now() + '.docx';
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
        } else {
            throw new Error('Download failed');
        }
    } catch (error) {
        console.error('Download error:', error);
        alert('Gagal mendownload file. Silakan coba lagi.');
    }
}

/**
 * Download article as PDF
 */
async function downloadArticlePDF(encodedText) {
    const articleText = decodeURIComponent(encodedText);
    
    try {
        const response = await fetch('/workspace/download_document.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ 
                content: articleText,
                format: 'pdf',
                filename: 'artikel_jurnal_' + Date.now() + '.pdf'
            })
        });
        
        if (response.ok) {
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.style.display = 'none';
            a.href = url;
            a.download = 'artikel_jurnal_' + Date.now() + '.pdf';
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
        } else {
            throw new Error('Download failed');
        }
    } catch (error) {
        console.error('Download error:', error);
        alert('Gagal mendownload file PDF. Silakan coba lagi.');
    }
}

// ===== Event Listeners =====

// Form submission
articleForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    if (!validateForm()) {
        displayStatus('Silakan lengkapi semua field yang wajib diisi dengan benar', 'error');
        return;
    }
    
    showLoadingState(generateBtn);
    displayStatus('Sedang menggenerate artikel... Proses ini mungkin memakan waktu beberapa menit.', 'info');
    
    // Prepare form data
    const formData = new FormData();
    formData.append('title', titleInput.value.trim());
    formData.append('abstract', abstractInput.value.trim());
    formData.append('keywords', keywordsInput.value.trim());
    formData.append('references', referencesInput.value.trim());
    
    // Add file if uploaded
    if (fileInput.files[0]) {
        formData.append('template', fileInput.files[0]);
    }
    
    try {
        await generateArticle(formData);
    } finally {
        hideLoadingState(generateBtn);
    }
});

// Search references button
searchReferencesBtn.addEventListener('click', searchReferences);

// File input change
fileInput.addEventListener('change', handleFileUpload);

// Real-time validation
titleInput.addEventListener('blur', () => validateField(titleInput, titleError, 5));
abstractInput.addEventListener('blur', () => validateField(abstractInput, abstractError, 50));
keywordsInput.addEventListener('blur', () => {
    if (validateField(keywordsInput, keywordsError, 3)) {
        const keywords = keywordsInput.value.trim();
        if (keywords && keywords.split(',').length < 2) {
            showError(keywordsError, 'Masukkan minimal 2 kata kunci yang dipisahkan dengan koma');
        }
    }
});

// Clear errors on input
titleInput.addEventListener('input', () => clearError(titleError));
abstractInput.addEventListener('input', () => clearError(abstractError));
keywordsInput.addEventListener('input', () => clearError(keywordsError));

// ===== Auto-save functionality (optional) =====
function saveFormData() {
    const formData = {
        title: titleInput.value,
        abstract: abstractInput.value,
        keywords: keywordsInput.value,
        references: referencesInput.value,
        timestamp: Date.now()
    };
    
    localStorage.setItem('articleFormData', JSON.stringify(formData));
}

function loadFormData() {
    const savedData = localStorage.getItem('articleFormData');
    if (savedData) {
        try {
            const data = JSON.parse(savedData);
            // Only load if data is less than 24 hours old
            if (Date.now() - data.timestamp < 24 * 60 * 60 * 1000) {
                titleInput.value = data.title || '';
                abstractInput.value = data.abstract || '';
                keywordsInput.value = data.keywords || '';
                referencesInput.value = data.references || '';
            }
        } catch (error) {
            console.error('Error loading saved form data:', error);
        }
    }
}

// Auto-save on input change (debounced)
let saveTimeout;
function debouncedSave() {
    clearTimeout(saveTimeout);
    saveTimeout = setTimeout(saveFormData, 1000);
}

[titleInput, abstractInput, keywordsInput, referencesInput].forEach(input => {
    input.addEventListener('input', debouncedSave);
});

// ===== Initialize Application =====
document.addEventListener('DOMContentLoaded', () => {
    // Load saved form data
    loadFormData();
    
    // Add smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });
    
    // Initialize tooltips or other interactive elements if needed
    console.log('AI-Powered Journal Article Generator initialized successfully');
});

// ===== Global error handler =====
window.addEventListener('error', (e) => {
    console.error('Global error:', e.error);
    displayStatus('Terjadi kesalahan tak terduga. Silakan refresh halaman dan coba lagi.', 'error');
});

// ===== Service Worker registration (optional for PWA features) =====
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        // Uncomment if you want to implement PWA features
        // navigator.serviceWorker.register('/sw.js')
        //     .then(registration => console.log('SW registered'))
        //     .catch(error => console.log('SW registration failed'));
    });
}