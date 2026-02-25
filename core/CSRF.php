<?php

namespace Core;

/**
 * AFRITRAVEL CSRF Protection
 *
 * Double-submit cookie / session token pattern.
 * - Generates a cryptographically secure token per session
 * - Validates POST/PUT/PATCH/DELETE requests
 * - Provides a hidden HTML input field helper
 */
class CSRF
{
    // ──────────────────────────────────────────────
    // Token Management
    // ──────────────────────────────────────────────

    /**
     * Get the current CSRF token, generating one if absent or expired.
     */
    public static function token(): string
    {
        Session::start();

        $tokenData = Session::get(CSRF_TOKEN_NAME);
        $now = time();

        // Regenerate if missing or expired
        if (
        !$tokenData ||
        empty($tokenData['value']) ||
        ($tokenData['expires_at'] < $now)
        ) {
            $tokenData = [
                'value' => bin2hex(random_bytes(CSRF_TOKEN_LENGTH)),
                'expires_at' => $now + CSRF_TOKEN_EXPIRY,
            ];
            Session::set(CSRF_TOKEN_NAME, $tokenData);
        }

        return $tokenData['value'];
    }

    // ──────────────────────────────────────────────
    // Validation
    // ──────────────────────────────────────────────

    /**
     * Validate the CSRF token from the request.
     * Checks $_POST['_csrf_token'] and the X-CSRF-Token header (for AJAX).
     */
    public static function verify(): bool
    {
        Session::start();

        $tokenData = Session::get(CSRF_TOKEN_NAME);

        if (!$tokenData || empty($tokenData['value'])) {
            return false;
        }

        // Reject expired tokens
        if ($tokenData['expires_at'] < time()) {
            Session::delete(CSRF_TOKEN_NAME);
            return false;
        }

        $expected = $tokenData['value'];

        // Check POST body first, then request header (for AJAX/JS)
        $submitted = $_POST[CSRF_TOKEN_NAME]
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? $_SERVER['HTTP_X_XSRF_TOKEN']
            ?? '';

        if (empty($submitted)) {
            return false;
        }

        // Constant-time comparison to prevent timing attacks
        return hash_equals($expected, $submitted);
    }

    /**
     * Validate and throw if invalid (convenience method for controllers).
     *
     * @throws \RuntimeException
     */
    public static function check(): void
    {
        if (!self::verify()) {
            http_response_code(419);
            throw new \RuntimeException('CSRF token mismatch. Please refresh and try again.');
        }
    }

    // ──────────────────────────────────────────────
    // HTML Helpers
    // ──────────────────────────────────────────────

    /**
     * Render a hidden <input> field with the CSRF token.
     */
    public static function field(): string
    {
        $token = e(self::token());
        return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . $token . '">';
    }

    /**
     * Return just the token value (for use in meta tags or JS).
     */
    public static function meta(): string
    {
        return '<meta name="csrf-token" content="' . e(self::token()) . '">';
    }

    // ──────────────────────────────────────────────
    // Middleware Check (for unsafe HTTP methods)
    // ──────────────────────────────────────────────

    /**
     * Run CSRF check only for state-changing methods.
     * Call this in middleware for web routes.
     */
    public static function protect(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        $unsafe = ['POST', 'PUT', 'PATCH', 'DELETE'];

        if (in_array($method, $unsafe, true)) {
            self::check();
        }
    }
}