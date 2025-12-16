<?php
/**
 * UltraWeb Infinity Core - Configuration File
 * Global constants and database configuration
 */

declare(strict_types=1);

// ============================================
// DATABASE CONFIGURATION
// ============================================
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', (int)(getenv('DB_PORT') ?: 3306));
define('DB_NAME', getenv('DB_NAME') ?: 'ultraweb_infinity');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// ============================================
// APPLICATION CONFIGURATION
// ============================================
define('BASE_URL', getenv('BASE_URL') ?: 'http://localhost:8000');
define('APP_NAME', 'UltraWeb Infinity Core');
define('APP_VERSION', '1.0.0');
define('APP_ENV', getenv('APP_ENV') ?: 'development');
define('DEBUG_MODE', APP_ENV === 'development');

// ============================================
// SECURITY CONFIGURATION
// ============================================
define('HASH_ALGORITHM', 'bcrypt');
define('BCRYPT_COST', 12);
define('SESSION_TIMEOUT', 3600);
define('SESSION_COOKIE_HTTPONLY', true);
define('SESSION_COOKIE_SECURE', APP_ENV === 'production');
define('SESSION_COOKIE_SAMESITE', 'Lax');
define('CSRF_TOKEN_LIFETIME', 3600);

// ============================================
// RATE LIMITING CONFIGURATION
// ============================================
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_ATTEMPT_COOLDOWN', 900); // 15 minutes

// ============================================
// FILE UPLOAD CONFIGURATION
// ============================================
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10MB
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
define('ALLOWED_IMAGE_EXTENSIONS', ['jpg', 'jpeg', 'png', 'webp', 'gif']);

// ============================================
// CONTENT CONFIGURATION
// ============================================
define('MAX_CHAT_MESSAGE_LENGTH', 1000);
define('ITEMS_PER_PAGE', 10);
define('BAD_WORDS_FILTER', [
    'badword1', 'badword2', 'badword3', 'offensive', 'spam'
]);

// ============================================
// XP SYSTEM CONFIGURATION
// ============================================
define('XP_POST', 10);
define('XP_COMMENT', 5);
define('XP_READING_PER_MINUTE', 1);
define('DAILY_XP_LIMIT', 500);

// ============================================
// PATHS
// ============================================
define('ROOT_PATH', __DIR__);
define('SRC_PATH', ROOT_PATH . '/src');
define('VIEWS_PATH', SRC_PATH . '/views');
define('LOGS_PATH', ROOT_PATH . '/logs');
define('CACHE_PATH', ROOT_PATH . '/cache');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('ASSETS_PATH', ROOT_PATH . '/assets');

// ============================================
// TIMEZONE
// ============================================
date_default_timezone_set('UTC');

// ============================================
// ERROR HANDLING (Development)
// ============================================
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', LOGS_PATH . '/php_errors.log');
}

// ============================================
// SESSION CONFIGURATION
// ============================================
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_TIMEOUT,
        'path' => '/',
        'domain' => '',
        'secure' => SESSION_COOKIE_SECURE,
        'httponly' => SESSION_COOKIE_HTTPONLY,
        'samesite' => SESSION_COOKIE_SAMESITE,
    ]);
    session_start();
}

// ============================================
// ENSURE DIRECTORIES EXIST
// ============================================
foreach ([LOGS_PATH, CACHE_PATH, UPLOAD_DIR] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}
