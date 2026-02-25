<?php

namespace Core;

/**
 * AFRITRAVEL Session
 *
 * Wraps PHP sessions with:
 *  - Secure configuration
 *  - Flash messages (one-time read)
 *  - Session regeneration (anti-fixation)
 *  - Dot-notation access
 */
class Session
{
    private static bool $started = false;

    // ──────────────────────────────────────────────
    // Start
    // ──────────────────────────────────────────────

    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        // Apply secure session settings
        session_name(SESSION_NAME);

        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path' => '/',
            'domain' => '',
            'secure' => SESSION_SECURE,
            'httponly' => SESSION_HTTPONLY,
            'samesite' => SESSION_SAMESITE,
        ]);

        session_start();
        self::$started = true;

        // Promote flash messages from "next" to "current"
        $_SESSION['_flash_current'] = $_SESSION['_flash_next'] ?? [];
        $_SESSION['_flash_next'] = [];
    }

    // ──────────────────────────────────────────────
    // Get / Set / Has / Delete
    // ──────────────────────────────────────────────

    public static function set(string $key, mixed $value): void
    {
        self::ensureStarted();
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::ensureStarted();
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        self::ensureStarted();
        return isset($_SESSION[$key]);
    }

    public static function delete(string $key): void
    {
        self::ensureStarted();
        unset($_SESSION[$key]);
    }

    public static function all(): array
    {
        self::ensureStarted();
        return $_SESSION;
    }

    // ──────────────────────────────────────────────
    // Flash Messages
    // ──────────────────────────────────────────────

    /**
     * Store a flash message to be read once on the next request.
     *
     * @param string $key     e.g. 'success', 'error', 'warning', 'info'
     * @param string $message
     */
    public static function flash(string $key, string $message): void
    {
        self::ensureStarted();
        $_SESSION['_flash_next'][$key] = $message;
    }

    /**
     * Read a flash message (from current request).
     */
    public static function getFlash(string $key, mixed $default = null): mixed
    {
        self::ensureStarted();
        return $_SESSION['_flash_current'][$key] ?? $default;
    }

    public static function hasFlash(string $key): bool
    {
        self::ensureStarted();
        return isset($_SESSION['_flash_current'][$key]);
    }

    /** Return all current flash messages. */
    public static function allFlash(): array
    {
        self::ensureStarted();
        return $_SESSION['_flash_current'] ?? [];
    }

    // ──────────────────────────────────────────────
    // Old Input (re-populate forms after validation failure)
    // ──────────────────────────────────────────────

    public static function flashOld(array $input): void
    {
        // Strip sensitive fields
        $sensitive = ['password', 'password_confirmation', 'card_number', 'cvv'];
        $safe = array_diff_key($input, array_flip($sensitive));
        self::flash('_old_input', serialize($safe));
    }

    public static function old(string $key, mixed $default = ''): mixed
    {
        self::ensureStarted();
        $raw = $_SESSION['_flash_current']['_old_input'] ?? null;
        if (!$raw)
            return $default;
        $data = @unserialize($raw);
        return (is_array($data) && array_key_exists($key, $data)) ? $data[$key] : $default;
    }

    // ──────────────────────────────────────────────
    // Session Security
    // ──────────────────────────────────────────────

    /**
     * Regenerate session ID (call after login to prevent fixation).
     */
    public static function regenerate(bool $deleteOld = true): void
    {
        self::ensureStarted();
        session_regenerate_id($deleteOld);
    }

    /**
     * Destroy session completely (logout).
     */
    public static function destroy(): void
    {
        self::ensureStarted();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), '', time() - 3600,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();
        self::$started = false;
    }

    // ──────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────

    private static function ensureStarted(): void
    {
        if (!self::$started) {
            self::start();
        }
    }
}