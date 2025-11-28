<!DOCTYPE html>
<html lang="zh-CN" id="htmlRoot">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#6366f1">
    <title><?php echo htmlspecialchars($appConfig['title']); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($appConfig['description']); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($appConfig['keywords']); ?>">

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="assets/images/favicon.svg">
    <link rel="shortcut icon" type="image/x-icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0%25' y1='0%25' x2='100%25' y2='100%25'%3E%3Cstop offset='0%25' style='stop-color:%230066CC'/%3E%3Cstop offset='100%25' style='stop-color:%236366f1'/%3E%3C/linearGradient%3E%3C/defs%3E%3Ccircle cx='50' cy='50' r='48' fill='url(%23g)'/%3E%3Cg transform='translate(30,20)'%3E%3Cpath d='M 5 0 L 30 0 L 40 10 L 40 60 L 5 60 Z' fill='white'/%3E%3Cpath d='M 30 0 L 30 10 L 40 10' fill='none' stroke='url(%23g)' stroke-width='1.5'/%3E%3Cline x1='12' y1='20' x2='33' y2='20' stroke='url(%23g)' stroke-width='2'/%3E%3Cline x1='12' y1='28' x2='33' y2='28' stroke='url(%23g)' stroke-width='2'/%3E%3Cline x1='12' y1='36' x2='28' y2='36' stroke='url(%23g)' stroke-width='2'/%3E%3Cpath d='M 22.5 45 L 22.5 52 M 19 49 L 22.5 52 L 26 49' stroke='%2310b981' stroke-width='2.5' stroke-linecap='round' fill='none'/%3E%3C/g%3E%3C/svg%3E">
    <link rel="apple-touch-icon" href="assets/images/favicon.svg">

    <link rel="stylesheet" href="assets/css/style.css">

    <!-- Local JavaScript Libraries -->
    <script src="assets/js/libs/qrcode.min.js"></script>
    <script src="assets/js/libs/jszip.min.js"></script>
    <script src="assets/js/i18n.js"></script>
</head>

<body>

    <header class="navbar">
        <div class="logo"><span class="logo-prefix">TO-B</span><span class="logo-main" data-i18n="site.subtitle">Data Express</span></div>
        <div class="nav-right">
            <div id="langSwitcher" class="lang-switcher">
                <button data-lang="zh-CN" class="lang-btn" onclick="I18n.setLanguage('zh-CN')">中文</button>
                <button data-lang="en" class="lang-btn" onclick="I18n.setLanguage('en')">EN</button>
            </div>
            <div class="user-id-display" id="userIdDisplay" onclick="showIdSwitchModal()">
                <span class="user-id-label" data-i18n="user.label">User ID:</span>
                <span class="user-id-value" id="currentUserId">--------</span>
            </div>
        </div>
    </header>

    <div class="main-container">
        <div id="retrievePanel" class="panel left-panel">
            <div class="panel-header">
                <h2 data-i18n="retrieve.title">📥 Retrieve</h2>
                <p class="subtitle" data-i18n="retrieve.subtitle">Enter pickup code or scan QR code</p>
            </div>

            <form id="retrieveForm" class="retrieve-form">
                <div class="input-group">
                    <input type="text" id="codeInput" class="code-input" maxlength="6" data-i18n-placeholder="retrieve.inputPlaceholder" placeholder="Enter 6-digit code"
                        autocomplete="off" required>
                </div>
            </form>

            <!-- Retrieve result list container -->
            <div id="retrieveResultList" class="retrieve-result-list"></div>
        </div>

        <div id="sendPanel" class="panel right-panel">
            <div class="panel-header center-align">
                <h1 data-i18n="send.title">Quick Send</h1>
                <p class="subtitle" data-i18n="send.subtitle">File / Text - Generate link and QR code</p>
            </div>

            <div class="tabs">
                <button class="tab active" onclick="switchTab('file')" data-i18n="send.tabFile">📂 Upload file</button>
                <button class="tab" onclick="switchTab('text')" data-i18n="send.tabText">📝 Share Text</button>
            </div>

            <div class="tab-content-wrapper">
                <div id="file-tab" class="tab-content active">
                    <form id="fileForm">
                        <div class="upload-zone" id="fileUpload">
                            <div class="upload-illustration">☁️</div>
                            <div class="upload-text" data-i18n="send.uploadZone">Click or drag files here</div>
                            <div class="upload-hint" data-i18n="send.uploadHint">Supports multiple files, max 100MB</div>
                            <input type="file" id="fileInput" multiple hidden>
                        </div>
                        <div id="fileInfo" class="selected-file-card hidden"></div>

                        <div class="settings-grid">
                            <div class="setting-item">
                                <label data-i18n="send.expireLabel">Expiration</label>
                                <select id="fileExpire">
                                    <option value="1" data-i18n-value="send.expire1h">1 hour</option>
                                    <option value="24" data-i18n-value="send.expire1d">1 day</option>
                                    <option value="168" selected data-i18n-value="send.expire7d">7 days</option>
                                    <option value="720" data-i18n-value="send.expire30d">30 days</option>
                                </select>
                            </div>
                            <div class="setting-item">
                                <label data-i18n="send.downloadLimit">Download Limit</label>
                                <div class="input-with-toggle">
                                    <input type="text" id="fileMaxDownloads" data-i18n-placeholder="send.unlimited" value="" disabled inputmode="numeric">
                                    <label class="switch switch-inline">
                                        <input type="checkbox" id="fileUnlimited" checked
                                            onchange="updateMaxDownloadsInput('file')">
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" id="fileSubmit" class="btn-primary full-width" data-i18n="send.submitBtn">Generate pickup code</button>
                    </form>
                </div>

                <div id="text-tab" class="tab-content">
                    <form id="textForm">
                        <textarea id="textContentInput" class="text-area-modern"
                            data-i18n-placeholder="send.textPlaceholder" placeholder="Paste or type text to share..."></textarea>

                        <div class="settings-grid">
                            <div class="setting-item">
                                <label data-i18n="send.expireLabel">Expiration</label>
                                <select id="textExpire">
                                    <option value="1" data-i18n-value="send.expire1h">1 hour</option>
                                    <option value="24" data-i18n-value="send.expire1d">1 day</option>
                                    <option value="168" selected data-i18n-value="send.expire7d">7 days</option>
                                    <option value="720" data-i18n-value="send.expire30d">30 days</option>
                                </select>
                            </div>
                            <div class="setting-item">
                                <label data-i18n="send.viewLimit">View Limit</label>
                                <div class="input-with-toggle">
                                    <input type="text" id="textMaxDownloads" data-i18n-placeholder="send.unlimited" value="" disabled inputmode="numeric">
                                    <label class="switch switch-inline">
                                        <input type="checkbox" id="textUnlimited" checked
                                            onchange="updateMaxDownloadsInput('text')">
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" id="textSubmit" class="btn-primary full-width" data-i18n="send.submitBtn">Generate pickup code</button>
                    </form>
                </div>
            </div>

            <div id="uploadResult" class="result-overlay hidden" onclick="if(event.target === this) resetUploadFormUI()">
                <div class="result-modal">
                    <button class="modal-close-btn" onclick="resetUploadFormUI()">×</button>
                    <div class="success-icon-wrapper">
                        <div class="checkmark"></div>
                    </div>
                    <h3 data-i18n="result.title">Created Successfully</h3>
                    <p class="result-subtitle" data-i18n="result.subtitle">Your file is ready</p>

                    <div class="code-card">
                        <div class="code-display" onclick="copyResultCode()" style="cursor: pointer;" title="Click to copy pickup code">
                            <span data-i18n="result.codeLabel">Pickup Code:</span> <span id="resultCode" class="highlight-code">------</span>
                        </div>
                    </div>

                    <div class="qr-section">
                        <div class="qr-container" id="qrcode"></div>
                        <p class="qr-hint" data-i18n="result.qrHint">Scan QR code to retrieve</p>
                    </div>

                    <div class="action-buttons">
                        <button class="btn-secondary" onclick="copyResultLink()" data-i18n="result.copyLink">Copy Link</button>
                        <button class="btn-primary" onclick="resetUploadFormUI()" data-i18n="result.continue">Continue</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- My Files Page -->
        <div id="myPanel" class="panel my-panel">
            <div class="panel-header">
                <h2 data-i18n="my.title">📋 My Files</h2>
                <p class="subtitle" data-i18n="my.subtitle">View my sharing history</p>
            </div>

            <div id="myFilesContainer" class="my-files-container">
                <div class="loading-placeholder">
                    <div class="loading-spinner"></div>
                    <p data-i18n="my.loading">Loading...</p>
                </div>
            </div>

            <div id="myFilesEmpty" class="empty-state hidden">
                <div class="empty-icon">📭</div>
                <p class="empty-text" data-i18n="my.emptyText">No sharing records</p>
                <p class="empty-hint" data-i18n="my.emptyHint">Start sharing files or text!</p>
            </div>
        </div>
    </div>

    <footer class="footer-stats">
        <div class="footer-copyright">
            &copy; <?php echo date('Y'); ?> <span data-i18n="site.footer">TO-B Data Express. ALL RIGHTS RESERVED.</span>
        </div>
    </footer>

    <!-- User ID Switch Modal -->
    <div id="idSwitchModal" class="modal-overlay hidden" onclick="if(event.target === this) hideIdSwitchModal()">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3 data-i18n="user.manage">User ID Management</h3>
                <button class="modal-close-btn" onclick="hideIdSwitchModal()">×</button>
            </div>
            <div class="modal-body">
                <div class="current-id-section">
                    <label data-i18n="user.current">Current ID</label>
                    <div class="id-display-box" id="modalCurrentId" onclick="copyCurrentId()" title="Click to copy" style="cursor: pointer;">--------</div>
                    <div class="id-action-buttons">
                        <button class="btn-primary" onclick="showSetPasswordModal()" style="flex: 1;" data-i18n="user.setPassword">Set password</button>
                        <button class="btn-success" onclick="generateNewId()" style="flex: 1;" data-i18n="user.getNewId">Get New User ID</button>
                    </div>
                </div>
                <div class="switch-id-section">
                    <label data-i18n="user.existingId">Existing ID</label>
                    <input type="text" id="switchIdInput" class="id-input" maxlength="8"
                        data-i18n-placeholder="user.inputIdPlaceholder" placeholder="Enter 8-character User ID" autocomplete="off">
                    <button class="btn-primary" onclick="switchToId()" data-i18n="user.switchOldId">Switch to Old ID</button>
                </div>
                <div class="id-history-section">
                    <label data-i18n="user.historyId">History ID</label>
                    <div id="idHistoryList" class="id-history-list"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Set Password Modal -->
    <div id="setPasswordModal" class="modal-overlay hidden" onclick="if(event.target === this) hideSetPasswordModal()">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3 data-i18n="password.setTitle">Set User ID Password</h3>
                <button class="modal-close-btn" onclick="hideSetPasswordModal()">×</button>
            </div>
            <div class="modal-body">
                <p style="color: #64748B; font-size: 14px; margin-bottom: 16px;" data-i18n="password.setHint">After setting password for current User ID, password is required when switching to this ID</p>
                <div class="form-group">
                    <label data-i18n="password.newPassword">New Password</label>
                    <input type="password" id="newPassword" class="id-input" data-i18n-placeholder="password.newPasswordPlaceholder" placeholder="At least 6 characters, letters and numbers only" autocomplete="new-password" pattern="[A-Za-z0-9]{6,}" minlength="6">
                </div>
                <div class="form-group" style="margin-top: 12px;">
                    <label data-i18n="password.confirmPassword">Confirm Password</label>
                    <input type="password" id="confirmPassword" class="id-input" data-i18n-placeholder="password.confirmPlaceholder" placeholder="Confirm password" autocomplete="new-password" pattern="[A-Za-z0-9]{6,}" minlength="6">
                </div>
                <div class="modal-actions" style="margin-top: 20px;">
                    <button class="btn-danger-outline" onclick="removePassword()" data-i18n="password.removeBtn">Remove password</button>
                    <button class="btn-primary" onclick="setPassword()" data-i18n="password.confirmBtn">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Verify Password Modal -->
    <div id="verifyPasswordModal" class="modal-overlay hidden" onclick="event.stopPropagation()">
        <div class="modal-dialog">
            <div class="modal-header">
                <h3 data-i18n="password.verifyTitle">Verify password</h3>
                <button class="modal-close-btn" onclick="hideVerifyPasswordModal()">×</button>
            </div>
            <div class="modal-body">
                <p style="color: #64748B; font-size: 14px; margin-bottom: 16px;" data-i18n="password.verifyHint">This User ID has a password set, please enter password to continue</p>
                <div class="form-group">
                    <label data-i18n="password.passwordLabel">Password</label>
                    <input type="password" id="verifyPasswordInput" class="id-input" data-i18n-placeholder="password.passwordPlaceholder" placeholder="Enter password" autocomplete="current-password">
                </div>
                <div class="modal-actions" style="margin-top: 20px;">
                    <button class="btn-secondary" onclick="hideVerifyPasswordModal()" data-i18n="password.cancelBtn">Cancel</button>
                    <button class="btn-primary" onclick="submitPassword()" data-i18n="password.submitBtn">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <div id="toast-container"></div>

    <!-- Mobile Bottom Navigation -->
    <nav class="bottom-nav">
        <div class="nav-item" onclick="switchMobileTab('retrieve')" id="nav-retrieve">
            <span class="nav-icon">📥</span>
            <span class="nav-label" data-i18n="nav.retrieve">Retrieve</span>
        </div>
        <div class="nav-item active" onclick="switchMobileTab('send')" id="nav-send">
            <span class="nav-icon">📤</span>
            <span class="nav-label" data-i18n="nav.send">Send</span>
        </div>
        <div class="nav-item" onclick="switchMobileTab('my')" id="nav-my">
            <span class="nav-icon">📋</span>
            <span class="nav-label" data-i18n="nav.my">My Files</span>
        </div>
    </nav>

    <script src="assets/js/app.js"></script>
</body>

</html>