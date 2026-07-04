<?php
/**
 * ============================================================
 *  TECH LOFT HQ v2 — MASTER CONFIG
 *  
 *  This file holds only bootstrap-critical settings.
 *  Everything else lives in the database (settings table)
 *  and is editable from the admin panel.
 * ============================================================
 */

// ==================== ENVIRONMENT ====================
define('APP_ENV', 'production'); // 'production' or 'development'
define('DEBUG_MODE', true);      // Set to false when going live

// ==================== DATABASE ====================
// ⬇️ EDIT THESE with your v2 database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'db name');       // ⬅️ YOUR v2 DB name
define('DB_USER', 'db user');          // ⬅️ YOUR v2 DB user
define('DB_PASS', 'db pass');   // ⬅️ YOUR v2 DB password
define('DB_CHARSET', 'utf8mb4');

// ==================== PATHS & URLS ====================
define('BASE_PATH', __DIR__);
define('BASE_URL', 'site url');

define('STORAGE_PATH', BASE_PATH . '/storage');
define('STORAGE_URL', BASE_URL . '/storage');

define('PUBLIC_UPLOADS_PATH', STORAGE_PATH . '/public');
define('PUBLIC_UPLOADS_URL', STORAGE_URL . '/public');

define('PRIVATE_UPLOADS_PATH', STORAGE_PATH . '/private');

// ==================== SECURITY ====================
define('SESSION_LIFETIME', 86400 * 7);  // 7 days
define('SESSION_NAME', 'tlhq_v2_sess');
define('HASH_ALGO', PASSWORD_BCRYPT);
define('HASH_COST', 12);

// Used for encrypting sensitive DB fields (API keys, etc.)
// ⚠️ Change this to a random 64-character string
define('ENCRYPTION_KEY', 'CHANGE_ME_TO_RANDOM_64_CHAR_STRING_ABC123DEF456GHI789JKL012MNO345PQ');

// CSRF secret
define('CSRF_SECRET', hash('sha256', 'tlhq_v2_' . ENCRYPTION_KEY));

// ==================== TIMEZONE ====================
date_default_timezone_set('Africa/Lagos');

// ==================== ERROR REPORTING ====================
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ERROR | E_PARSE);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', BASE_PATH . '/storage/private/error.log');
}

// ==================== SESSION CONFIG ====================
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', 1);
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_only_cookies', 1);
    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => true,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// ==================== VERSION ====================
define('APP_VERSION', '2.0.0');
define('APP_BUILD', '20260702');