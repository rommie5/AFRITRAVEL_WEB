<?php

/**
 * AFRITRAVEL - Security Configuration
 */

// ─────────────────────────────────────────────
// App Secret Key (used for CSRF, signing, etc.)
// Generate with: php -r "echo bin2hex(random_bytes(32));"
// ─────────────────────────────────────────────
define('APP_KEY', 'CHANGE_ME_32_BYTE_HEX_SECRET_KEY_HERE');

// ─────────────────────────────────────────────
// CSRF Protection
// ─────────────────────────────────────────────
define('CSRF_TOKEN_NAME', '_csrf_token');
define('CSRF_TOKEN_LENGTH', 32); // Bytes
define('CSRF_TOKEN_EXPIRY', 3600); // Seconds (1 hour)

// ─────────────────────────────────────────────
// Password Hashing
// ─────────────────────────────────────────────
define('PASSWORD_ALGO', PASSWORD_BCRYPT);
define('PASSWORD_COST', 12); // bcrypt cost factor (10–14 recommended)

// ─────────────────────────────────────────────
// Rate Limiting
// ─────────────────────────────────────────────
define('RATE_LIMIT_LOGIN', 5); // Max login attempts
define('RATE_LIMIT_LOGIN_WINDOW', 900); // Lockout window in seconds (15 min)
define('RATE_LIMIT_API', 60); // Max API requests per window
define('RATE_LIMIT_API_WINDOW', 60); // API window in seconds (1 min)
define('RATE_LIMIT_REGISTER', 3); // Max registrations per IP per hour
define('RATE_LIMIT_REGISTER_WINDOW', 3600);

// ─────────────────────────────────────────────
// Password Policy
// ─────────────────────────────────────────────
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_REQUIRE_UPPER', true);
define('PASSWORD_REQUIRE_NUMBER', true);
define('PASSWORD_REQUIRE_SPECIAL', false);

// ─────────────────────────────────────────────
// Password Reset Tokens
// ─────────────────────────────────────────────
define('PASSWORD_RESET_EXPIRY', 3600); // 1 hour

// ─────────────────────────────────────────────
// Email Verification Tokens
// ─────────────────────────────────────────────
define('EMAIL_VERIFY_EXPIRY', 86400); // 24 hours

// ─────────────────────────────────────────────
// API Token
// ─────────────────────────────────────────────
define('API_TOKEN_LENGTH', 64); // Characters (hex)
define('API_TOKEN_EXPIRY_DAYS', 30);

// ─────────────────────────────────────────────
// Security Headers
// Recommended headers to emit on every response
// ─────────────────────────────────────────────
define('SECURITY_HEADERS', [
    'X-Frame-Options' => 'SAMEORIGIN',
    'X-Content-Type-Options' => 'nosniff',
    'X-XSS-Protection' => '1; mode=block',
    'Referrer-Policy' => 'strict-origin-when-cross-origin',
    'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()',
    'Content-Security-Policy' =>
    "default-src 'self'; " .
    "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://js.paystack.co; " .
    "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net; " .
    "font-src 'self' https://fonts.gstatic.com; " .
    "img-src 'self' data: https:; " .
    "connect-src 'self';",
]);

// ─────────────────────────────────────────────
// Allowed File Upload Extensions
// ─────────────────────────────────────────────
define('BLOCKED_EXTENSIONS', [
    'php', 'php3', 'php4', 'php5', 'phtml',
    'exe', 'sh', 'bat', 'cmd', 'js', 'py',
    'rb', 'pl', 'cgi', 'asp', 'aspx',
]);

// ─────────────────────────────────────────────
// XSS: Default output-escape function
// ─────────────────────────────────────────────
if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

// ─────────────────────────────────────────────
// Sanitize a string (strip tags + trim)
// ─────────────────────────────────────────────
if (!function_exists('sanitize')) {
    function sanitize(string $value): string
    {
        return trim(strip_tags($value));
    }
}