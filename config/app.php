<?php

/**
 * AFRITRAVEL - Application Configuration
 */

// ─────────────────────────────────────────────
// Environment
// ─────────────────────────────────────────────
define('APP_ENV', 'development'); // 'development' | 'production' | 'testing'
define('APP_DEBUG', APP_ENV === 'development');
define('APP_NAME', 'AfriTravel');
define('APP_TAGLINE', 'Explore Africa Your Way');
define('APP_VERSION', '1.0.0');

// ─────────────────────────────────────────────
// URLs & Paths
// ─────────────────────────────────────────────
define('APP_URL', 'http://localhost/AFRITRAVEL_WEB_APP/public');
define('ASSET_URL', APP_URL . '/assets');
define('ROOT_PATH', dirname(__DIR__)); // Project root
define('CONFIG_PATH', ROOT_PATH . '/config');
define('VIEW_PATH', ROOT_PATH . '/views');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('LOG_PATH', STORAGE_PATH . '/logs');
define('UPLOAD_PATH', STORAGE_PATH . '/uploads');

// ─────────────────────────────────────────────
// Locale & Timezone
// ─────────────────────────────────────────────
define('APP_TIMEZONE', 'Africa/Nairobi');
define('APP_LOCALE', 'en');
define('APP_CURRENCY', 'USD');

date_default_timezone_set(APP_TIMEZONE);

// ─────────────────────────────────────────────
// Session
// ─────────────────────────────────────────────
define('SESSION_NAME', 'afritravel_session');
define('SESSION_LIFETIME', 7200); // Seconds (2 hours)
define('SESSION_SECURE', APP_ENV === 'production');
define('SESSION_HTTPONLY', true);
define('SESSION_SAMESITE', 'Lax');

// ─────────────────────────────────────────────
// Pagination
// ─────────────────────────────────────────────
define('ITEMS_PER_PAGE', 12);

// ─────────────────────────────────────────────
// Upload Limits
// ─────────────────────────────────────────────
define('MAX_UPLOAD_SIZE_MB', 10);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
define('ALLOWED_DOC_TYPES', ['application/pdf', 'image/jpeg', 'image/png']);

// ─────────────────────────────────────────────
// Platform Commission
// ─────────────────────────────────────────────
define('DEFAULT_COMMISSION_RATE', 10.00); // Percentage (%)

// ─────────────────────────────────────────────
// Supported Currencies
// ─────────────────────────────────────────────
define('SUPPORTED_CURRENCIES', [
    'USD' => 'US Dollar',
    'EUR' => 'Euro',
    'GBP' => 'British Pound',
    'KES' => 'Kenyan Shilling',
    'NGN' => 'Nigerian Naira',
    'GHS' => 'Ghanaian Cedi',
    'ZAR' => 'South African Rand',
    'TZS' => 'Tanzanian Shilling',
    'UGX' => 'Ugandan Shilling',
    'ETB' => 'Ethiopian Birr',
    'EGP' => 'Egyptian Pound',
    'MAD' => 'Moroccan Dirham',
    'XOF' => 'West African CFA Franc',
    'XAF' => 'Central African CFA Franc',
]);

// ─────────────────────────────────────────────
// Booking Statuses
// ─────────────────────────────────────────────
define('BOOKING_STATUSES', [
    'pending',
    'confirmed',
    'processing',
    'completed',
    'cancelled',
    'refunded',
]);

// ─────────────────────────────────────────────
// Error Reporting
// ─────────────────────────────────────────────
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
}
else {
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', LOG_PATH . '/php_errors.log');
}