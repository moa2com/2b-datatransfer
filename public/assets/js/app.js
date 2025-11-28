// Global variables
let downloadUrl = '';
let selectedFile = null;
let currentCode = '';
let currentUserId = ''; // Current user ID
let myFilesData = {}; // Store file data for modals

// Update "unlimited" input values
function updateUnlimitedInputs() {
    const fileInput = document.getElementById('fileMaxDownloads');
    const textInput = document.getElementById('textMaxDownloads');
    if (fileInput && fileInput.disabled) fileInput.value = I18n.t('send.unlimited');
    if (textInput && textInput.disabled) textInput.value = I18n.t('send.unlimited');
}

// ========== Initialization & Lifecycle ==========
document.addEventListener('DOMContentLoaded', async () => {
    // Initialize i18n
    await I18n.init();
    
    // Initialize "unlimited" input values
    updateUnlimitedInputs();
    
    // Update "unlimited" values on language change
    window.addEventListener('languageChanged', () => {
        updateUnlimitedInputs();
        // Recreate file details modal with new language
        const existingModal = document.getElementById('fileDetailsModal');
        if (existingModal) {
            existingModal.remove();
        }
    });
    
    initializeUserId(); // Initialize user ID
    const urlParams = new URLSearchParams(window.location.search);
    const codeParam = urlParams.get('code');

    // Mobile Tab Initialization
    if (window.innerWidth <= 900) {
        if (codeParam) {
            switchMobileTab('retrieve');
        } else {
            switchMobileTab('send');
        }
    }

    if (codeParam) {
        const cleanCode = codeParam.toUpperCase().replace(/[^A-Z0-9]/g, '');
        if (cleanCode.length === 6) {
            document.getElementById('codeInput').value = cleanCode;
            setTimeout(() => {
                document.getElementById('codeInput').dispatchEvent(new Event('input'));
            }, 500);
        }
    }
    fetchStats();

    // Initialize modal close handlers
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                overlay.classList.add('hidden');
            }
        });
    });
});

// ... (User ID Management functions remain same) ...

// ========== User ID Management ==========

// Generate 8-character unique ID (uppercase letters + numbers)
function generateUserId() {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    let id = '';
    for (let i = 0; i < 8; i++) {
        id += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    return id;
}

// Initialize user ID
// Initialize user ID
function initializeUserId() {
    // Try to get current ID from localStorage
    const savedId = localStorage.getItem('currentUserId');

    if (savedId && /^[A-Z0-9]{8}$/.test(savedId)) {
        currentUserId = savedId;
    } else {
        // If none, generate new one
        currentUserId = generateUserId();
        localStorage.setItem('currentUserId', currentUserId);
    }

    updateIdDisplay();

    // Save to history
    saveIdToHistory(currentUserId);

    // Load history ID list
    loadIdHistory();

    // Load my files list
    loadMyFiles();
}

function updateIdDisplay() {
    document.getElementById('currentUserId').textContent = currentUserId;
    document.getElementById('modalCurrentId').textContent = currentUserId;
}

// Copy current ID
// Copy current ID
window.copyCurrentId = function () {
    navigator.clipboard.writeText(currentUserId).then(() => {
        showToast(I18n.t('toast.userIdCopied'), 'success');
    });
}

// Save ID to history
function saveIdToHistory(id) {
    let history = JSON.parse(localStorage.getItem('userIdHistory') || '[]');
    if (!history.includes(id)) {
        history.unshift(id);
        // Keep max 10 history IDs
        if (history.length > 10) history = history.slice(0, 10);
        localStorage.setItem('userIdHistory', JSON.stringify(history));
    }
}

// Load history ID list
function loadIdHistory() {
    const history = JSON.parse(localStorage.getItem('userIdHistory') || '[]');
    const listEl = document.getElementById('idHistoryList');

    if (history.length === 0) {
        listEl.innerHTML = '<div class="no-history">No history records</div>';
        return;
    }

    listEl.innerHTML = history.map(id => `
        <div class="history-item ${id === currentUserId ? 'active' : ''}" onclick="switchToHistoryId('${id}')">
            <span class="history-id">${id}</span>
            ${id === currentUserId ? '<span class="current-badge">Current</span>' : ''}
        </div>
    `).join('');
}

// Show ID switch modal
window.showIdSwitchModal = function () {
    document.getElementById('modalCurrentId').textContent = currentUserId;
    loadIdHistory();
    document.getElementById('idSwitchModal').classList.remove('hidden');
}

// Hide ID switch modal
window.hideIdSwitchModal = function () {
    document.getElementById('idSwitchModal').classList.add('hidden');
    document.getElementById('switchIdInput').value = '';
}

// Switch to specified ID
window.switchToId = function () {
    const newId = document.getElementById('switchIdInput').value.toUpperCase().trim();

    if (newId.length !== 8) {
        showToast(I18n.t('toast.enterUserId'), 'error');
        return;
    }

    if (!/^[A-Z0-9]{8}$/.test(newId)) {
        showToast(I18n.t('toast.idOnlyAlphanumeric'), 'error');
        return;
    }

    currentUserId = newId;
    localStorage.setItem('currentUserId', currentUserId);
    updateIdDisplay();
    saveIdToHistory(currentUserId);
    loadIdHistory();
    loadMyFiles(); // Refresh my files list
    showToast(I18n.t('toast.switchedToId') + ' ' + newId, 'success');
    hideIdSwitchModal();
}

// Switch ID from history
window.switchToHistoryId = function (id) {
    currentUserId = id;
    localStorage.setItem('currentUserId', currentUserId);
    updateIdDisplay();
    loadIdHistory();
    loadMyFiles(); // Refresh my files list
    showToast(I18n.t('toast.switchedToId') + ' ' + id, 'success');
    hideIdSwitchModal();
}

// Generate new user ID
window.generateNewId = function () {
    const newId = generateUserId();
    currentUserId = newId;
    localStorage.setItem('currentUserId', currentUserId);
    updateIdDisplay();
    saveIdToHistory(currentUserId);
    loadIdHistory();
    loadMyFiles(); // Refresh my files list
    showToast(I18n.t('toast.newIdGenerated') + ' ' + newId, 'success');
    hideIdSwitchModal(); // Close modal
}

// ========== Utilities ==========
function showToast(message, type = 'info') {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    // i18n support: translate if message starts with 'toast.'
    const displayMessage = message.startsWith('toast.') ? I18n.t(message) : message;
    toast.innerHTML = `<span>${displayMessage}</span>`;
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// i18n Toast helper function
function showToastI18n(key, type = 'info') {
    showToast(I18n.t(key), type);
}

// ========== Statistics Logic ==========
async function fetchStats() {
    try {
        const response = await fetch('/stats.php');
        const data = await response.json();
        if (data.success) {
            animateValue("totalTransfers", 0, data.total_transfers, 2000);
            const now = Math.floor(Date.now() / 1000);
            const days = Math.floor((now - data.creation_time) / 86400);
            animateValue("safeDays", 0, Math.max(0, days), 2000);
        }
    } catch (error) {
        console.error('Failed to fetch stats:', error);
    }
}

function animateValue(id, start, end, duration) {
    const obj = document.getElementById(id);
    if (!obj) return;
    if (start === end) return;
    const range = end - start;
    let current = start;
    const maxSteps = 100;
    let step = 1;
    let intervalTime = 20;
    if (range > maxSteps) {
        step = Math.ceil(range / maxSteps);
        intervalTime = duration / maxSteps;
    } else {
        intervalTime = Math.max(Math.abs(Math.floor(duration / range)), 20);
    }
    const timer = setInterval(function () {
        current += step;
        if ((step > 0 && current >= end) || (step < 0 && current <= end)) {
            current = end;
            clearInterval(timer);
        }
        obj.textContent = current.toLocaleString();
    }, intervalTime);
}

// ========== Retrieve Logic ==========
document.getElementById('codeInput').addEventListener('input', async function (e) {
    let code = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
    this.value = code;
    if (code.length === 6) {
        this.disabled = true;
        try {
            const formData = new FormData();
            formData.append('code', code);
            const response = await fetch('/retrieve.php', { method: 'POST', body: formData });
            let data;
            try {
                data = await response.json();
            } catch (e) {
                throw new Error('Server response format error');
            }
            if (data.success) {
                if (showRetrieveResult(data)) {
                    showToast(I18n.t('toast.retrieveSuccess'), 'success');
                }
            } else {
                showToast(data.message || I18n.t('toast.codeInvalid'), 'error');
                this.value = '';
                this.focus();
            }
        } catch (error) {
            console.error('Retrieve error:', error);
            showToast(I18n.t('toast.networkError'), 'error');
            this.value = '';
            this.focus();
        } finally {
            this.disabled = false;
            if (this.value.length === 6) this.blur();
        }
    }
});

// Store download links for all retrieve results
const retrieveResults = new Map();
// Store retrieved filenames (to prevent duplicate retrieval)
const retrievedFiles = new Set();

function showRetrieveResult(data) {
    // Check if file already retrieved
    const fileKey = data.filename + '_' + data.user_id + '_' + data.created_at;
    if (retrievedFiles.has(fileKey)) {
        showToast(I18n.t('toast.codeRedeemed'), 'error');
        document.getElementById('codeInput').value = '';
        return false;
    }
    retrievedFiles.add(fileKey);
    
    const listContainer = document.getElementById('retrieveResultList');
    const cardId = 'retrieve-' + Date.now();
    
    // Store download link
    if (data.type === 'file') {
        retrieveResults.set(cardId, data.download_url);
    }
    
    // Create result card
    const card = document.createElement('div');
    card.className = 'result-card retrieve-item';
    card.id = cardId;
    
    if (data.type === 'text') {
        let fileName = data.filename;
        if (!fileName) {
            const createdTime = data.created_at || Math.floor(Date.now() / 1000);
            const date = new Date(createdTime * 1000);
            fileName = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}-${String(date.getHours()).padStart(2, '0')}-${String(date.getMinutes()).padStart(2, '0')}-${String(date.getSeconds()).padStart(2, '0')}.txt`;
        }
        card.innerHTML = `
            <button class="modal-close-btn" onclick="removeRetrieveCard('${cardId}')">×</button>
            <div class="content-box">
                <div class="text-file-info">
                    <span class="text-file-icon">📄</span>
                    <span class="text-file-name">${escapeHtml(fileName)}</span>
                    <span class="sender-id-compact">
                        <span class="sender-label" data-i18n="file.from">${I18n.t('file.from')}</span>
                        <span class="sender-value">${escapeHtml(data.user_id || 'Unknown')}</span>
                    </span>
                </div>
                <div class="text-preview-wrapper">
                    <div class="text-preview">${escapeHtml(data.text_content)}</div>
                    <button class="text-preview-copy-btn" onclick="copyTextFromCard('${cardId}')">📋 <span data-i18n="file.copy">${I18n.t('file.copy')}</span></button>
                </div>
                <div class="meta-info">
                    <span>📅 <span data-i18n="file.expires">${I18n.t('file.expires')}</span>: ${escapeHtml(data.expire_time)}</span>
                    <span>👁️ ${data.download_count + 1} <span data-i18n="file.viewCount">${I18n.t('file.viewCount')}</span></span>
                </div>
            </div>
        `;
        // Store text content for copying
        retrieveResults.set(cardId + '-text', data.text_content);
    } else {
        const fullName = data.filename;
        let displayName = fullName;
        if (fullName.length > 30) {
            const lastDotIndex = fullName.lastIndexOf('.');
            const name = fullName.substring(0, lastDotIndex);
            const ext = fullName.substring(lastDotIndex);
            displayName = name.substring(0, 15) + '...' + ext;
        }
        const ext = fullName.split('.').pop().toLowerCase();
        const iconMap = { 'pdf': '📕', 'doc': '📘', 'docx': '📘', 'xls': '📗', 'xlsx': '📗', 'jpg': '🖼️', 'jpeg': '🖼️', 'png': '🖼️', 'gif': '🖼️', 'zip': '📦', 'rar': '📦' };
        const fileIcon = iconMap[ext] || '📄';
        
        card.innerHTML = `
            <button class="modal-close-btn" onclick="removeRetrieveCard('${cardId}')">×</button>
            <div class="content-box">
                <div class="file-icon-large">${fileIcon}</div>
                <div class="file-name-row">
                    <h3 class="file-title" title="${escapeHtml(fullName)}">${escapeHtml(displayName)}</h3>
                    <span class="sender-id-compact">
                        <span class="sender-label" data-i18n="file.from">${I18n.t('file.from')}</span>
                        <span class="sender-value">${escapeHtml(data.user_id || 'Unknown')}</span>
                    </span>
                </div>
                <p class="file-meta">${escapeHtml(data.file_size)}</p>
                <div class="meta-tags">
                    <span class="tag">📅 <span data-i18n="file.expires">${I18n.t('file.expires')}</span>: ${escapeHtml(data.expire_time)}</span>
                    <span class="tag">📥 ${data.download_count + 1} <span data-i18n="file.downloads">${I18n.t('file.downloads')}</span></span>
                </div>
                <button class="btn-success full-width" onclick="downloadFileFromCard('${cardId}')" data-i18n="retrieve.download">${I18n.t('retrieve.download') || 'Download Now'}</button>
            </div>
        `;
    }
    
    // Insert at the beginning of list
    listContainer.insertBefore(card, listContainer.firstChild);
    
    // Clear input
    document.getElementById('codeInput').value = '';
    return true;
}

// HTML escape function
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Remove single retrieve card
function removeRetrieveCard(cardId) {
    const card = document.getElementById(cardId);
    if (card) {
        card.remove();
        retrieveResults.delete(cardId);
        retrieveResults.delete(cardId + '-text');
    }
}

// Download file from card
function downloadFileFromCard(cardId) {
    const url = retrieveResults.get(cardId);
    if (url) window.location.href = url;
}

// Copy text from card
function copyTextFromCard(cardId) {
    const text = retrieveResults.get(cardId + '-text');
    if (text) {
        navigator.clipboard.writeText(text).then(() => showToast(I18n.t('toast.textCopied'), 'success'));
    }
}

function hideRetrieveAll() {
    // Clear all retrieve results
    const listContainer = document.getElementById('retrieveResultList');
    listContainer.innerHTML = '';
    retrieveResults.clear();
    document.getElementById('codeInput').value = '';
}

function downloadFile() {
    if (downloadUrl) window.location.href = downloadUrl;
}

function copyText() {
    const text = document.getElementById('textContent').textContent;
    navigator.clipboard.writeText(text).then(() => showToast(I18n.t('toast.textCopied'), 'success'));
}

// ========== Upload Logic ==========
window.switchTab = function (type) {
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    const btn = event ? event.currentTarget : document.querySelector(`.tab[onclick*="${type}"]`);
    if (btn) btn.classList.add('active');
    document.getElementById(`${type}-tab`).classList.add('active');
    resetUploadFormUI();
}

window.updateMaxDownloadsInput = function (type) {
    const checkbox = document.getElementById(`${type}Unlimited`);
    const input = document.getElementById(`${type}MaxDownloads`);
    input.disabled = checkbox.checked;
    if (checkbox.checked) {
        input.value = I18n.t('send.unlimited');
    } else {
        input.value = '';
        input.focus();
    }
}

// File selection
const fileUpload = document.getElementById('fileUpload');
const fileInput = document.getElementById('fileInput');
let selectedFiles = [];

if (fileUpload && fileInput) {
    fileUpload.addEventListener('click', () => fileInput.click());
    fileUpload.addEventListener('dragover', (e) => { e.preventDefault(); fileUpload.style.borderColor = 'var(--primary-color)'; });
    fileUpload.addEventListener('dragleave', () => { fileUpload.style.borderColor = ''; });
    fileUpload.addEventListener('drop', (e) => {
        e.preventDefault();
        fileUpload.style.borderColor = '';
        if (e.dataTransfer.files.length) handleFileSelect(Array.from(e.dataTransfer.files));
    });
    fileInput.addEventListener('change', (e) => {
        if (e.target.files.length) handleFileSelect(Array.from(e.target.files));
    });
}

function handleFileSelect(files) {
    selectedFiles = files;
    const fileInfo = document.getElementById('fileInfo');
    const totalSize = files.reduce((sum, file) => sum + file.size, 0);
    const totalSizeMB = (totalSize / 1024 / 1024).toFixed(2);
    if (files.length === 1) {
        const file = files[0];
        const size = (file.size / 1024 / 1024).toFixed(2);
        fileInfo.innerHTML = `<div style="position:relative; overflow:hidden; background:#f3f4f6; padding:10px; border-radius:8px;"><div style="display:flex; align-items:center; gap:10px;"><div style="font-size:24px;">📄</div><div style="flex:1; overflow:hidden;"><div style="font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${file.name}</div><div style="font-size:12px; color:#666;">${size} MB</div></div><button onclick="clearFile(event)" style="border:none; background:none; cursor:pointer; color:#999;">✕</button></div><div id="uploadProgressBar" style="position:absolute; bottom:0; left:0; height:3px; background-color:var(--success-color); width:0%; transition:width 0.2s ease;"></div></div>`;
    } else {
        const fileListHTML = files.slice(0, 3).map(f => `<div style="font-size:11px; color:#666; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">📄 ${f.name}</div>`).join('');
        const moreText = files.length > 3 ? `<div style="font-size:11px; color:#999;">+${files.length - 3} more</div>` : '';
        const filesText = I18n.t('file.filesWillZip').replace('{{count}}', files.length);
        const totalText = I18n.t('file.totalSize').replace('{{size}}', totalSizeMB + ' MB');
        fileInfo.innerHTML = `<div style="position:relative; overflow:hidden; background:#f3f4f6; padding:10px; border-radius:8px;"><div style="display:flex; align-items:center; gap:10px;"><div style="font-size:24px;">\ud83d\udce6</div><div style="flex:1; overflow:hidden;"><div style="font-weight:600; color:#0066CC; margin-bottom:4px;">${filesText}</div>${fileListHTML}${moreText}<div style="font-size:12px; color:#666; margin-top:4px;">${totalText}</div></div><button onclick="clearFile(event)" style="border:none; background:none; cursor:pointer; color:#999;">\u2715</button></div><div id="uploadProgressBar" style="position:absolute; bottom:0; left:0; height:3px; background-color:var(--success-color); width:0%; transition:width 0.2s ease;"></div></div>`;
    }
    fileInfo.classList.remove('hidden');
    document.getElementById('fileUpload').classList.add('hidden');
}

window.clearFile = function (e) {
    e.stopPropagation();
    selectedFiles = [];
    fileInput.value = '';
    document.getElementById('fileInfo').classList.add('hidden');
    document.getElementById('fileUpload').classList.remove('hidden');
}

// Form submission
const fileForm = document.getElementById('fileForm');
const textForm = document.getElementById('textForm');
if (fileForm) fileForm.addEventListener('submit', (e) => submitForm(e, 'file'));
if (textForm) textForm.addEventListener('submit', (e) => submitForm(e, 'text'));

async function submitForm(e, type) {
    e.preventDefault();
    const btn = document.getElementById(`${type}Submit`);
    if (type === 'file' && selectedFiles.length === 0) return showToast(I18n.t('toast.fileRequired'), 'error');
    if (type === 'text' && !document.getElementById('textContentInput').value.trim()) return showToast(I18n.t('toast.textRequired'), 'error');
    btn.disabled = true;
    let fileToUpload = null;
    let originalFileName = '';
    let originalSize = 0;
    if (type === 'file') {
        if (selectedFiles.length > 1) {
            try {
                showToast(I18n.t('toast.packingFiles'), 'info');
                const zip = new JSZip();
                for (const file of selectedFiles) {
                    zip.file(file.name, file);
                }
                const zipBlob = await zip.generateAsync({ type: 'blob', compression: 'DEFLATE', compressionOptions: { level: 6 } });
                fileToUpload = zipBlob;
                const timestamp = new Date().toISOString().replace(/[:.]/g, '-').slice(0, -5);
                originalFileName = `files_${timestamp}.zip`;
                originalSize = selectedFiles.reduce((sum, f) => sum + f.size, 0);
                showToast(I18n.t('toast.packingDone'), 'success');
            } catch (error) {
                btn.disabled = false;
                console.error('Packing failed:', error);
                return showToast(I18n.t('toast.packingFailed'), 'error');
            }
        } else {
            fileToUpload = selectedFiles[0];
            originalFileName = selectedFiles[0].name;
            originalSize = selectedFiles[0].size;
        }
    }
    const formData = new FormData();
    formData.append('type', type);
    formData.append('user_id', currentUserId); // Add user ID
    formData.append('expire_hours', document.getElementById(`${type}Expire`).value);
    const unlimited = document.getElementById(`${type}Unlimited`).checked;
    const maxDown = unlimited ? 0 : (document.getElementById(`${type}MaxDownloads`).value || 1);
    formData.append('max_downloads', maxDown);
    if (type === 'file') {
        formData.append('file', fileToUpload);
        formData.append('original_filename', originalFileName);
        formData.append('original_size', originalSize);
        formData.append('is_compressed', '0');
    } else {
        formData.append('text_content', document.getElementById('textContentInput').value.trim());
    }
    const xhr = new XMLHttpRequest();
    xhr.open('POST', '/upload.php', true);
    if (type === 'file') {
        xhr.upload.onprogress = function (e) {
            if (e.lengthComputable) {
                const percentComplete = (e.loaded / e.total) * 100;
                const progressBar = document.getElementById('uploadProgressBar');
                if (progressBar) progressBar.style.width = percentComplete + '%';
            }
        };
    }
    xhr.onload = function () {
        btn.disabled = false;
        if (xhr.status === 200) {
            try {
                const data = JSON.parse(xhr.responseText);
                if (data.success) {
                    showUploadResult(data.code);
                    showToast(I18n.t('toast.createSuccess'), 'success');
                } else {
                    showToast(data.message || I18n.t('toast.uploadFailed'), 'error');
                    const progressBar = document.getElementById('uploadProgressBar');
                    if (progressBar) progressBar.style.width = '0%';
                }
            } catch (e) {
                showToast(I18n.t('toast.serverResponseError'), 'error');
            }
        } else {
            showToast(I18n.t('toast.requestFailed'), 'error');
        }
    };
    xhr.onerror = function () {
        btn.disabled = false;
        showToast(I18n.t('toast.networkError'), 'error');
    };
    xhr.send(formData);
}

function showUploadResult(code) {
    currentCode = code;
    const overlay = document.getElementById('uploadResult');
    document.getElementById('resultCode').textContent = code;
    const qrContainer = document.getElementById('qrcode');
    qrContainer.innerHTML = '';
    const directLink = `${window.location.origin}${window.location.pathname}?code=${code}`;
    new QRCode(qrContainer, {
        text: directLink,
        width: 128,
        height: 128,
        colorDark: "#4f46e5",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
    });
    overlay.classList.remove('hidden');
}

window.copyResultCode = function () {
    navigator.clipboard.writeText(currentCode).then(() => showToast(I18n.t('toast.codeCopied'), 'success'));
}

window.copyResultLink = function () {
    const link = `${window.location.origin}${window.location.pathname}?code=${currentCode}`;
    navigator.clipboard.writeText(link).then(() => showToast(I18n.t('toast.linkCopied'), 'success'));
}

window.resetUploadFormUI = function () {
    document.getElementById('uploadResult').classList.add('hidden');
    selectedFiles = [];
    fileInput.value = '';
    document.getElementById('fileInfo').classList.add('hidden');
    document.getElementById('fileUpload').classList.remove('hidden');
    document.getElementById('textContentInput').value = '';
    loadMyFiles(); // Refresh my files list
}

// ========== My Files Feature ==========

// Load my files list
async function loadMyFiles() {
    const container = document.getElementById('myFilesContainer');
    const emptyState = document.getElementById('myFilesEmpty');

    // Show loading state
    container.innerHTML = '<div class="loading-placeholder"><div class="loading-spinner"></div><p>Loading...</p></div>';
    emptyState.classList.add('hidden');

    try {
        const response = await fetch(`/myfiles.php?user_id=${currentUserId}`);

        if (!response.ok) {
            throw new Error(`HTTP Error: ${response.status}`);
        }

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || 'Load failed');
        }

        const files = data.files || [];
        myFilesData = {}; // Reset data

        if (files.length === 0) {
            container.innerHTML = '';
            emptyState.classList.remove('hidden');
            return;
        }

        // Store file data and render
        files.forEach(file => {
            myFilesData[file.code] = file;
        });

        container.innerHTML = files.map(file => renderFileItem(file)).join('');
        emptyState.classList.add('hidden');

    } catch (error) {
        console.error('Failed to load file list:', error);
        container.innerHTML = `
            <div class="error-state">
                <div class="error-icon">⚠️</div>
                <p class="error-text">Load Failed</p>
                <p class="error-detail" style="font-size: 12px; color: #64748B; margin: 8px 0;">${error.message}</p>
                <button class="btn-secondary" onclick="loadMyFiles()">Retry</button>
            </div>
        `;
    }
}

// Render file item (Simplified)
function renderFileItem(file) {
    // File type icon
    const icon = file.type === 'file' ? getFileIcon(file.filename || '') : '📄';
    const title = file.filename ? escapeHtml(file.filename) : 'Text Share';

    return `
        <div class="my-file-item minimal" onclick="showFileDetails('${file.code}')">
            <div class="file-item-icon">${icon}</div>
            <div class="file-item-info">
                <div class="file-item-title">${title}</div>
            </div>
            <div class="file-item-action">
                <button class="btn-icon qr-btn" title="View details">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                </button>
            </div>
        </div>
    `;
}

// Show file details modal
window.showFileDetails = function (code) {
    const file = myFilesData[code];
    if (!file) return;

    const modal = document.getElementById('fileDetailsModal');
    if (!modal) {
        // Create modal if it doesn't exist
        createFileDetailsModal();
        // Wait a bit for DOM update
        setTimeout(() => window.showFileDetails(code), 0);
        return;
    }

    // Populate modal data
    const icon = file.type === 'file' ? getFileIcon(file.filename || '') : '📄';
    const title = file.filename ? escapeHtml(file.filename) : 'Text Share';
    const content = file.type === 'file' ? file.file_size : '';
    const countText = file.max_downloads > 0 ? `${file.download_count}/${file.max_downloads}` : file.download_count;

    document.getElementById('modalFileIcon').innerHTML = icon;
    document.getElementById('modalFileTitle').textContent = title;

    const contentArea = document.getElementById('modalFileContentArea');
    const metaContent = document.getElementById('modalFileContent');

    if (file.type === 'text') {
        // Show text content
        contentArea.classList.remove('hidden');
        document.getElementById('modalFileTextContent').textContent = file.text_content || '';
        metaContent.textContent = ''; // Don't show size

        // Setup copy text button
        document.getElementById('modalBtnCopyText').onclick = () => {
            navigator.clipboard.writeText(file.text_content || '').then(() => {
                showToast(I18n.t('toast.textCopied'), 'success');
            }).catch(() => {
                showToast(I18n.t('toast.copyFailed'), 'error');
            });
        };
    } else {
        // File type
        contentArea.classList.add('hidden');
        metaContent.textContent = content; // Show file size
    }

    document.getElementById('modalFileCode').textContent = file.code;
    document.getElementById('modalFileCreated').textContent = file.created_at;
    document.getElementById('modalFileRemaining').textContent = file.remaining_time;
    document.getElementById('modalFileDownloads').textContent = countText;

    // Generate QR
    const qrContainer = document.getElementById('modalFileQR');
    qrContainer.innerHTML = '';
    const directLink = `${window.location.origin}${window.location.pathname}?code=${file.code}`;
    new QRCode(qrContainer, {
        text: directLink,
        width: 128,
        height: 128,
        colorDark: "#4f46e5",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
    });

    // Setup actions
    document.getElementById('modalBtnCopyLink').onclick = () => copyShareLink(file.code);
    document.getElementById('modalBtnDelete').onclick = () => {
        if (confirm('Are you sure you want to delete this record?')) {
            deleteMyFile(file.code).then(() => {
                modal.classList.add('hidden');
            });
        }
    };

    modal.classList.remove('hidden');
}

// Click to copy pickup code
window.copyPickupCode = function() {
    const code = document.getElementById('modalFileCode').textContent;
    navigator.clipboard.writeText(code).then(() => {
        showToast(I18n.t('toast.codeCopied'), 'success');
    }).catch(() => {
        showToast(I18n.t('toast.copyFailed'), 'error');
    });
}

function createFileDetailsModal() {
    const modalHtml = `
    <div id="fileDetailsModal" class="modal-overlay hidden" onclick="if(event.target === this) this.classList.add('hidden')">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalDetailsTitle" data-i18n="file.details">${I18n.t('file.details')}</h3>
                <button class="close-btn" onclick="document.getElementById('fileDetailsModal').classList.add('hidden')">\u2715</button>
            </div>
            <div class="modal-body">
                <!-- File info header (similar to retrieve module) -->
                <div class="file-details-simple-header">
                    <div class="file-icon-large" id="modalFileIcon"></div>
                    <div class="file-info-text">
                        <div class="file-title" id="modalFileTitle"></div>
                        <div class="file-meta" id="modalFileContent"></div>
                    </div>
                </div>

                <!-- Text content area -->
                <div id="modalFileContentArea" class="file-text-content-box hidden">
                    <div id="modalFileTextContent"></div>
                    <button id="modalBtnCopyText" class="btn-copy-text" title="${I18n.t('file.copy')}">\ud83d\udccb <span data-i18n="file.copy">${I18n.t('file.copy')}</span></button>
                </div>
                
                <div class="qr-section">
                    <div id="modalFileQR" class="qr-code-container"></div>
                    <div class="code-display" onclick="copyPickupCode()" style="cursor: pointer;" title="${I18n.t('file.pickupCode')}">
                        <span id="modalCodeLabel" data-i18n="file.pickupCode">${I18n.t('file.pickupCode')}</span> <span id="modalFileCode" class="highlight-code"></span>
                    </div>
                </div>
                
                <div class="details-grid">
                    <div class="detail-item">
                        <span class="label" id="modalLabelCreated" data-i18n="file.createdAt">${I18n.t('file.createdAt')}</span>
                        <span class="value" id="modalFileCreated"></span>
                    </div>
                    <div class="detail-item">
                        <span class="label" id="modalLabelExpires" data-i18n="file.expiresIn">${I18n.t('file.expiresIn')}</span>
                        <span class="value" id="modalFileRemaining"></span>
                    </div>
                    <div class="detail-item">
                        <span class="label" id="modalLabelDownloads" data-i18n="file.downloads">${I18n.t('file.downloads')}</span>
                        <span class="value" id="modalFileDownloads"></span>
                    </div>
                </div>
                
                <div class="modal-actions">
                    <button class="btn-primary" id="modalBtnCopyLink" data-i18n="file.copyShareLink">${I18n.t('file.copyShareLink')}</button>
                    <button class="btn-danger-outline" id="modalBtnDelete" data-i18n="file.deleteFile">${I18n.t('file.deleteFile')}</button>
                </div>
            </div>
        </div>
    </div>
    `;
    document.body.insertAdjacentHTML('beforeend', modalHtml);
}

// Get file icon
function getFileIcon(filename) {
    const ext = filename.split('.').pop().toLowerCase();
    const iconMap = {
        'pdf': '📄',
        'doc': '📝', 'docx': '📝',
        'xls': '📊', 'xlsx': '📊',
        'jpg': '🖼️', 'jpeg': '🖼️', 'png': '🖼️', 'gif': '🖼️',
        'zip': '📦', 'rar': '📦', '7z': '📦',
        'txt': '📄'
    };
    return iconMap[ext] || '📄';
}

// HTML escape
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Copy pickup code
window.copyCode = function (code) {
    navigator.clipboard.writeText(code).then(() => {
        showToast(I18n.t('toast.codeCopied'), 'success');
    });
}

// Copy share link
window.copyShareLink = function (code) {
    const link = `${window.location.origin}${window.location.pathname}?code=${code}`;
    navigator.clipboard.writeText(link).then(() => {
        showToast(I18n.t('toast.shareLinkCopied'), 'success');
    });
}

// Show QR code
window.showQRCode = function (code) {
    showFileDetails(code);
}

// Delete file
window.deleteMyFile = async function (code) {
    try {
        const formData = new FormData();
        formData.append('user_id', currentUserId);
        formData.append('code', code);

        const response = await fetch('/delete-file.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showToast(I18n.t('toast.deleteSuccess'), 'success');
            loadMyFiles(); // Refresh list
            return true;
        } else {
            showToast(data.message || I18n.t('toast.deleteFailed'), 'error');
            return false;
        }
    } catch (error) {
        console.error('Delete failed:', error);
        showToast(I18n.t('toast.deleteFailed'), 'error');
        return false;
    }
}

// Mobile Tab Switching
window.switchMobileTab = function (tabName) {
    // Update Nav Items
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
    });
    const navItem = document.getElementById('nav-' + tabName);
    if (navItem) {
        navItem.classList.add('active');
    }

    // Update Panels
    const panels = {
        'retrieve': 'retrievePanel',
        'send': 'sendPanel',
        'my': 'myPanel'
    };

    Object.values(panels).forEach(id => {
        const panel = document.getElementById(id);
        if (panel) {
            panel.classList.remove('mobile-active');
        }
    });

    const activePanelId = panels[tabName];
    if (activePanelId) {
        const activePanel = document.getElementById(activePanelId);
        if (activePanel) {
            activePanel.classList.add('mobile-active');
        }
    }
}

// ==================== User Password Management ====================

let pendingUserId = ''; // Pending user ID to switch

// Show set password modal
window.showSetPasswordModal = function() {
    document.getElementById('setPasswordModal').classList.remove('hidden');
    document.getElementById('newPassword').value = '';
    document.getElementById('confirmPassword').value = '';
    document.getElementById('newPassword').focus();
}

// Hide set password modal
window.hideSetPasswordModal = function() {
    document.getElementById('setPasswordModal').classList.add('hidden');
}

// Set password
window.setPassword = async function() {
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    if (!newPassword) {
        showToast(I18n.t('toast.enterPassword'), 'error');
        return;
    }
    
    if (newPassword.length < 6) {
        showToast(I18n.t('toast.passwordTooShort'), 'error');
        return;
    }
    
    if (!/^[A-Za-z0-9]+$/.test(newPassword)) {
        showToast(I18n.t('toast.idOnlyAlphanumeric'), 'error');
        return;
    }
    
    if (newPassword !== confirmPassword) {
        showToast(I18n.t('toast.passwordMismatch'), 'error');
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('action', 'set_password');
        formData.append('user_id', currentUserId);
        formData.append('password', newPassword);
        
        const response = await fetch('user.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(I18n.t('toast.passwordSet'), 'success');
            hideSetPasswordModal();
        } else {
            showToast(data.error || I18n.t('toast.uploadFailed'), 'error');
        }
    } catch (error) {
        console.error('Set password failed:', error);
        showToast(I18n.t('toast.uploadFailed'), 'error');
    }
}

// Remove password
window.removePassword = async function() {
    if (!confirm('Are you sure you want to remove the password for this User ID?')) {
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('action', 'remove_password');
        formData.append('user_id', currentUserId);
        
        const response = await fetch('user.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast(I18n.t('toast.passwordRemoved'), 'success');
            hideSetPasswordModal();
        } else {
            showToast(data.error || I18n.t('toast.deleteFailed'), 'error');
        }
    } catch (error) {
        console.error('Remove password failed:', error);
        showToast(I18n.t('toast.deleteFailed'), 'error');
    }
}

// Show verify password modal
function showVerifyPasswordModal() {
    document.getElementById('verifyPasswordModal').classList.remove('hidden');
    document.getElementById('verifyPasswordInput').value = '';
    document.getElementById('verifyPasswordInput').focus();
}

// Hide verify password modal
window.hideVerifyPasswordModal = function() {
    document.getElementById('verifyPasswordModal').classList.add('hidden');
    pendingUserId = '';
}

// Submit password verification
window.submitPassword = async function() {
    const password = document.getElementById('verifyPasswordInput').value;
    
    if (!password) {
        showToast(I18n.t('toast.enterPassword'), 'error');
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('action', 'verify_password');
        formData.append('user_id', pendingUserId);
        formData.append('password', password);
        
        const response = await fetch('user.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Verification successful, switch to this ID
            currentUserId = pendingUserId;
            localStorage.setItem('currentUserId', currentUserId);
            updateIdDisplay();
            saveIdToHistory(currentUserId);
            loadIdHistory();
            loadMyFiles();
            hideVerifyPasswordModal();
            hideIdSwitchModal();
            showToast(I18n.t('toast.switchedToId') + ' ' + currentUserId, 'success');
        } else {
            showToast(data.error || I18n.t('toast.copyFailed'), 'error');
        }
    } catch (error) {
        console.error('Verify password failed:', error);
        showToast(I18n.t('toast.networkError'), 'error');
    }
}

// Modify original switchToId function, add password verification
const originalSwitchToId = window.switchToId;
window.switchToId = async function() {
    let newId = document.getElementById('switchIdInput').value.trim().toUpperCase();
    
    if (!newId) {
        showToast(I18n.t('toast.enterUserId'), 'error');
        return;
    }
    
    if (!/^[A-Z0-9]{8}$/.test(newId)) {
        showToast(I18n.t('toast.idOnlyAlphanumeric'), 'error');
        return;
    }
    
    if (newId === currentUserId) {
        showToast(I18n.t('toast.switchedToId') + ' ' + newId, 'info');
        return;
    }
    
    // Check if password required
    try {
        const formData = new FormData();
        formData.append('action', 'check_password');
        formData.append('user_id', newId);
        
        const response = await fetch('user.php', {
            method: 'POST',
            body: formData
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        
        if (data.success && data.needs_password) {
            // Password required, show verification modal
            pendingUserId = newId;
            showVerifyPasswordModal();
        } else {
            // No password required, switch directly
            // Ensure user exists in database
            const ensureFormData = new FormData();
            ensureFormData.append('action', 'ensure_user');
            ensureFormData.append('user_id', newId);
            await fetch('user.php', {
                method: 'POST',
                body: ensureFormData
            });
            
            currentUserId = newId;
            localStorage.setItem('currentUserId', currentUserId);
            updateIdDisplay();
            saveIdToHistory(currentUserId);
            loadIdHistory();
            loadMyFiles();
            hideIdSwitchModal();
            showToast(I18n.t('toast.switchedToId') + ' ' + currentUserId, 'success');
        }
    } catch (error) {
        console.error('Switch ID failed:', error);
        showToast(I18n.t('toast.networkError'), 'error');
    }
}

// Modify original switchToHistoryId function
const originalSwitchToHistoryId = window.switchToHistoryId;
window.switchToHistoryId = async function(userId) {
    if (userId === currentUserId) {
        showToast(I18n.t('toast.switchedToId') + ' ' + userId, 'info');
        return;
    }
    
    // Check if password required
    try {
        const formData = new FormData();
        formData.append('action', 'check_password');
        formData.append('user_id', userId);
        
        const response = await fetch('user.php', {
            method: 'POST',
            body: formData
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        
        if (data.success && data.needs_password) {
            // Password required, show verification modal
            pendingUserId = userId;
            showVerifyPasswordModal();
        } else {
            // No password required, switch directly
            currentUserId = userId;
            localStorage.setItem('currentUserId', currentUserId);
            updateIdDisplay();
            loadIdHistory();
            loadMyFiles();
            hideIdSwitchModal();
            showToast(I18n.t('toast.switchedToId') + ' ' + userId, 'success');
        }
    } catch (error) {
        console.error('Switch ID failed:', error);
        showToast(I18n.t('toast.networkError'), 'error');
    }
}

// Ensure user exists in database
async function ensureUserExists(userId) {
    try {
        const formData = new FormData();
        formData.append('action', 'ensure_user');
        formData.append('user_id', userId);
        
        await fetch('user.php', {
            method: 'POST',
            body: formData
        });
    } catch (error) {
        console.error('Ensure user exists failed:', error);
    }
}

// Ensure current user exists in database on page load
document.addEventListener('DOMContentLoaded', function() {
    if (currentUserId) {
        ensureUserExists(currentUserId);
    }
});
