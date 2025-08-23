document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('articleForm');
  const generateBtn = document.getElementById('generateBtn');
  const statusEl = document.getElementById('status');
  const outputEl = document.getElementById('output');
  const downloadBtn = document.getElementById('downloadBtn');
  const downloadForm = document.getElementById('downloadForm');
  const downloadArticleText = document.getElementById('downloadArticleText');

  function setLoading(isLoading) {
    if (isLoading) {
      generateBtn.classList.add('loading');
      generateBtn.disabled = true;
    } else {
      generateBtn.classList.remove('loading');
      generateBtn.disabled = false;
    }
  }

  function setError(id, message) {
    const el = document.querySelector(`.error[data-error-for="${id}"]`);
    if (el) el.textContent = message || '';
  }

  function validate() {
    let ok = true;
    const requiredIds = ['title', 'abstract', 'keywords', 'references'];
    for (const id of requiredIds) {
      const value = document.getElementById(id).value.trim();
      if (!value) {
        setError(id, 'Wajib diisi');
        ok = false;
      } else {
        setError(id, '');
      }
    }
    const file = document.getElementById('template').files[0];
    if (file) {
      const allowedExts = ['doc', 'docx', 'pdf'];
      const ext = file.name.split('.').pop().toLowerCase();
      if (!allowedExts.includes(ext)) {
        setError('template', 'Ekstensi tidak didukung');
        ok = false;
      } else {
        setError('template', '');
      }
    }
    return ok;
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    statusEl.textContent = '';
    statusEl.className = 'status';
    outputEl.innerHTML = '';
    downloadBtn.hidden = true;

    if (!validate()) {
      statusEl.textContent = 'Periksa kembali input Anda.';
      statusEl.className = 'status error';
      return;
    }

    setLoading(true);
    statusEl.textContent = 'Menghasilkan artikel...';

    try {
      const formData = new FormData(form);
      const res = await fetch('backend/generate_article.php', {
        method: 'POST',
        body: formData
      });
      const data = await res.json();
      if (!res.ok || data.status !== 'success') {
        throw new Error(data.message || 'Gagal menghasilkan artikel');
      }

      const article = data.article_text || '';
      outputEl.innerHTML = `<h3>Hasil Draf</h3><div class="article-preview">${escapeHtml(article).replace(/\n/g, '<br>')}</div>`;

      downloadArticleText.value = article;
      downloadBtn.hidden = false;
      statusEl.textContent = 'Berhasil. Anda dapat mengunduh hasilnya.';
      statusEl.className = 'status success';
    } catch (err) {
      statusEl.textContent = err.message || 'Terjadi kesalahan.';
      statusEl.className = 'status error';
    } finally {
      setLoading(false);
    }
  });

  downloadBtn.addEventListener('click', () => {
    if (!downloadArticleText.value.trim()) return;
    downloadForm.submit();
  });

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }
});