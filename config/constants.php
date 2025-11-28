<?php
/**
 * Constants Definition
 */

// Pickup code configuration
define('CODE_LENGTH', 6);
define('CODE_CHARS', 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789');

// File upload configuration
define('MAX_FILE_SIZE', 100 * 1024 * 1024); // 100MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip', 'rar', '7z']);

// Default expiration time (seconds)
define('DEFAULT_EXPIRE_TIME', 7 * 24 * 60 * 60); // 7 days

// System creation time (for safe running days statistics)
define('APP_CREATION_TIME', strtotime('2025-11-18'));
