// DOM Elements
const articleForm = document.getElementById('articleForm');
const generateBtn = document.getElementById('generateBtn');
const btnText = document.querySelector('.btn-text');
const btnLoading = document.querySelector('.btn-loading');
const outputArea = document.getElementById('outputArea');
const statusMessage = document.getElementById('statusMessage');
const articleContent = document.getElementById('articleContent');
const articleText = document.getElementById('articleText');
const downloadDocx = document.getElementById('downloadDocx');
const downloadPdf = document.getElementById('downloadPdf');

// File upload handling
const fileInput = document.getElementById('template');
const fileUploadLabel = document.querySelector('.file-upload-label');

// Initialize the application
document.addEventListener('DOMContentLoaded', function() {
    initializeFileUpload();
    initializeFormHandling();
    initializeDownloadButtons();
});

// File upload functionality
function initializeFileUpload() {
    fileInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            // Validate file type
            const allowedTypes = ['.doc', '.docx', '.pdf'];
            const fileExtension = '.' + file.name.split('.').pop().toLowerCase();
            
            if (!allowedTypes.includes(fileExtension)) {
                showStatus('Please select a valid file type (.doc, .docx, or .pdf)', 'error');
                fileInput.value = '';
                return;
            }
            
            // Update label with filename
            fileUploadLabel.innerHTML = `
                <i class="fas fa-file-check"></i>
                <span>${file.name}</span>
            `;
            fileUploadLabel.style.borderColor = '#27ae60';
            fileUploadLabel.style.background = '#d5f4e6';
            fileUploadLabel.style.color = '#27ae60';
            
            showStatus(`Template "${file.name}" uploaded successfully!`, 'success');
        }
    });
}

// Form handling
function initializeFormHandling() {
    articleForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        if (!validateForm()) {
            return;
        }
        
        await generateArticle();
    });
}

// Form validation
function validateForm() {
    const title = document.getElementById('title').value.trim();
    const abstract = document.getElementById('abstract').value.trim();
    const keywords = document.getElementById('keywords').value.trim();
    
    if (!title) {
        showStatus('Please enter an article title', 'error');
        document.getElementById('title').focus();
        return false;
    }
    
    if (!abstract) {
        showStatus('Please provide an abstract', 'error');
        document.getElementById('abstract').focus();
        return false;
    }
    
    if (!keywords) {
        showStatus('Please enter keywords', 'error');
        document.getElementById('keywords').focus();
        return false;
    }
    
    return true;
}

// Generate article using AI
async function generateArticle() {
    try {
        // Show loading state
        setLoadingState(true);
        showStatus('Generating your article with AI...', 'info');
        
        // Prepare form data
        const formData = new FormData(articleForm);
        
        // Make API call to PHP backend
        const response = await fetch('generate_article.php', {
            method: 'POST',
            body: formData
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        
        if (result.status === 'success') {
            showGeneratedArticle(result.article_text);
            showStatus('Article generated successfully!', 'success');
        } else {
            throw new Error(result.message || 'Failed to generate article');
        }
        
    } catch (error) {
        console.error('Error generating article:', error);
        showStatus(`Error: ${error.message}`, 'error');
    } finally {
        setLoadingState(false);
    }
}

// Show generated article
function showGeneratedArticle(articleText) {
    outputArea.style.display = 'block';
    articleContent.style.display = 'block';
    
    // Format the article text for display
    const formattedText = formatArticleText(articleText);
    articleText.innerHTML = formattedText;
    
    // Scroll to output area
    outputArea.scrollIntoView({ behavior: 'smooth' });
}

// Format article text for display
function formatArticleText(text) {
    // Split into sections and format
    const sections = text.split(/(?=^[A-Z][^:]*:)/m);
    
    return sections.map(section => {
        if (section.trim()) {
            // Check if it's a section header
            if (section.match(/^[A-Z][^:]*:/)) {
                return `<h4 style="color: #2c3e50; margin: 20px 0 10px 0; font-size: 1.1rem;">${section.trim()}</h4>`;
            } else {
                return `<p style="margin-bottom: 15px;">${section.trim()}</p>`;
            }
        }
        return '';
    }).join('');
}

// Set loading state
function setLoadingState(isLoading) {
    if (isLoading) {
        generateBtn.disabled = true;
        btnText.style.display = 'none';
        btnLoading.style.display = 'inline-flex';
    } else {
        generateBtn.disabled = false;
        btnText.style.display = 'inline-flex';
        btnLoading.style.display = 'none';
    }
}

// Show status message
function showStatus(message, type = 'info') {
    statusMessage.textContent = message;
    statusMessage.className = `status-message ${type}`;
    
    // Auto-hide success messages after 5 seconds
    if (type === 'success') {
        setTimeout(() => {
            if (statusMessage.classList.contains('success')) {
                statusMessage.style.opacity = '0';
                setTimeout(() => {
                    statusMessage.style.display = 'none';
                }, 300);
            }
        }, 5000);
    }
}

// Download functionality
function initializeDownloadButtons() {
    downloadDocx.addEventListener('click', function() {
        downloadDocument('docx');
    });
    
    downloadPdf.addEventListener('click', function() {
        downloadDocument('pdf');
    });
}

// Download document
async function downloadDocument(format) {
    try {
        const articleText = document.getElementById('articleText').textContent;
        
        if (!articleText.trim()) {
            showStatus('No article content to download', 'error');
            return;
        }
        
        showStatus(`Preparing ${format.toUpperCase()} download...`, 'info');
        
        const response = await fetch('download_document.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                content: articleText,
                format: format
            })
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        // Get filename from response headers
        const contentDisposition = response.headers.get('Content-Disposition');
        let filename = `generated_article.${format}`;
        
        if (contentDisposition) {
            const filenameMatch = contentDisposition.match(/filename="(.+)"/);
            if (filenameMatch) {
                filename = filenameMatch[1];
            }
        }
        
        // Create blob and download
        const blob = await response.blob();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
        document.body.removeChild(a);
        
        showStatus(`${format.toUpperCase()} downloaded successfully!`, 'success');
        
    } catch (error) {
        console.error('Error downloading document:', error);
        showStatus(`Error downloading ${format.toUpperCase()}: ${error.message}`, 'error');
    }
}

// Utility function to sanitize HTML
function sanitizeHTML(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Add some interactive enhancements
document.addEventListener('DOMContentLoaded', function() {
    // Add focus effects to form inputs
    const inputs = document.querySelectorAll('.form-input, .form-textarea');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.style.transform = 'scale(1.02)';
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.style.transform = 'scale(1)';
        });
    });
    
    // Add character count for textareas
    const textareas = document.querySelectorAll('.form-textarea');
    textareas.forEach(textarea => {
        const charCount = document.createElement('small');
        charCount.className = 'char-count';
        charCount.style.cssText = 'display: block; text-align: right; color: #7f8c8d; font-size: 0.8rem; margin-top: 5px;';
        textarea.parentElement.appendChild(charCount);
        
        function updateCharCount() {
            const count = textarea.value.length;
            const max = textarea.getAttribute('maxlength') || 'No limit';
            charCount.textContent = `${count} characters${max !== 'No limit' ? ` / ${max}` : ''}`;
        }
        
        textarea.addEventListener('input', updateCharCount);
        updateCharCount();
    });
});