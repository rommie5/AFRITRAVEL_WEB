<?php

namespace Core;

/**
 * AFRITRAVEL Auth
 *
 * Stateless authentication layer backed by Session.
 *  - Login / Logout
 *  - Remember Me (persistent cookie)
 *  - Role & permission checks
 *  - Guest / Auth guards
 */
class Auth
{
    private static ?array $cachedUser = null;

    // ──────────────────────────────────────────────
    // Login / Logout
    // ──────────────────────────────────────────────

    /**
     * Log a user in by storing their ID in the session.
     *
     * @param array $user  A user row from the database
     * @param bool  $remember  Set a long-lived remember-me cookie
     */
    public static function login(array $user, bool $remember = false): void
    {
        Session::start();
        Session::regenerate(); // Prevent session fixation

        Session::set('auth_user_id', $user['id']);
        Session::set('auth_user', $user);

        self::$cachedUser = $user;

        if ($remember) {
            self::setRememberCookie($user['id']);
        }
    }

    /**
     * Destroy the authenticated session.
     */
    public static function logout(): void
    {
        self::clearRememberCookie();
        self::$cachedUser = null;
        Session::destroy();
    }

    // ──────────────────────────────────────────────
    // Current User
    // ──────────────────────────────────────────────

    /**
     * Get the currently authenticated user array.
     * Falls back to remember-me cookie lookup.
     *
     * @return array|null
     */
    public static function user(): ?array
    {
        if (self::$cachedUser !== null) {
            return self::$cachedUser;
        }

        Session::start();

        $user = Session::get('auth_user');

        if ($user) {
            self::$cachedUser = $user;
            return $user;
        }

        // Try remember-me cookie
        $userId = self::resolveRememberCookie();
        if ($userId) {
            $pdo = db();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? AND status = ? AND deleted_at IS NULL LIMIT 1');
            $stmt->execute([$userId, 'active']);
            $user = $stmt->fetch();

            if ($user) {
                self::login($user, true);
                return $user;
            }
        }

        return null;
    }

    /**
     * Get the authenticated user's ID, or null if guest.
     */
    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int)$user['id'] : null;
    }

    // ──────────────────────────────────────────────
    // Guards
    // ──────────────────────────────────────────────

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function guest(): bool
    {
        return !self::check();
    }

    /**
     * Redirect to login if not authenticated.
     */
    public static function requireAuth(string $loginUrl = '/login'): void
    {
        if (self::guest()) {
            Session::flash('error', 'You must be logged in to access this page.');
            header('Location: ' . $loginUrl);
            exit;
        }
    }

    /**
     * Redirect away if already authenticated.
     */
    public static function requireGuest(string $homeUrl = '/'): void
    {
        if (self::check()) {
            header('Location: ' . $homeUrl);
            exit;
        }
    }

    // ──────────────────────────────────────────────
    // Role Checks
    // ──────────────────────────────────────────────

    /**
     * Check if the current user has a given role.
     */
    public static function hasRole(string $role): bool
    {
        $user = self::user();
        if (!$user)
            return false;

        $roles = $user['roles'] ?? self::loadUserRoles($user['id']);
        return in_array($role, $roles, true);
    }

    public static function isAdmin(): bool
    {
        return self::hasRole('admin') || self::hasRole('super_admin');
    }

    public static function isOperator(): bool
    {
        return self::hasRole('operator');
    }

    public static function isTraveler(): bool
    {
        return self::hasRole('traveler');
    }

    public static function isSuperAdmin(): bool
    {
        return self::hasRole('super_admin');
    }

    /**
     * Require a specific role or abort with 403.
     */
    public static function requireRole(string $role): void
    {
        if (!self::hasRole($role)) {
            http_response_code(403);
            exit('403 — Forbidden: Insufficient permissions.');
        }
    }

    // ──────────────────────────────────────────────
    // Permission Checks
    // ──────────────────────────────────────────────

    /**
     * Check if current user has a permission (via their role(s)).
     */
    public static function can(string $permission): bool
    {
        $user = self::user();
        if (!$user)
            return false;

        // Super admin bypasses all permission checks
        if (self::isSuperAdmin())
            return true;

        $permissions = $user['permissions'] ?? self::loadUserPermissions($user['id']);
        return in_array($permission, $permissions, true);
    }

    public static function cannot(string $permission): bool
    {
        return !self::can($permission);
    }

    // ──────────────────────────────────────────────
    // Password Helpers
    // ──────────────────────────────────────────────

    public static function hashPassword(string $plain): string
    {
        return password_hash($plain, PASSWORD_ALGO, ['cost' => PASSWORD_COST]);
    }

    public static function verifyPassword(string $plain, string $hashed): bool
    {
        return password_verify($plain, $hashed);
    }

    public static function needsRehash(string $hashed): bool
    {
        return password_needs_rehash($hashed, PASSWORD_ALGO, ['cost' => PASSWORD_COST]);
    }

    // ──────────────────────────────────────────────
    // Remember Me Cookie
    // ──────────────────────────────────────────────

    private static function setRememberCookie(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        $hashed = hash('sha256', $token);
        $expiry = time() + (API_TOKEN_EXPIRY_DAYS * 86400);

        // Store hashed token in DB
        $pdo = db();
        $pdo->prepare(
            'INSERT INTO personal_access_tokens (user_id, name, token, expires_at)
             VALUES (?, ?, ?, ?)'
        )->execute([$userId, 'remember_me', $hashed, date('Y-m-d H:i:s', $expiry)]);

        // Set cookie with plain token (we store hash)
        setcookie('remember_token', $userId . '|' . $token, [
            'expires' => $expiry,
            'path' => '/',
            'secure' => SESSION_SECURE,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function resolveRememberCookie(): ?int
    {
        $cookie = $_COOKIE['remember_token'] ?? null;
        if (!$cookie || !str_contains($cookie, '|'))
            return null;

        [$userId, $token] = explode('|', $cookie, 2);
        $hashed = hash('sha256', $token);

        $pdo = db();
        $stmt = $pdo->prepare(
            'SELECT * FROM personal_access_tokens
             WHERE user_id = ? AND token = ? AND (expires_at IS NULL OR expires_at > NOW())
             LIMIT 1'
        );
        $stmt->execute([(int)$userId, $hashed]);
        $row = $stmt->fetch();

        return $row ? (int)$row['user_id'] : null;
    }

    private static function clearRememberCookie(): void
    {
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/');
        }
    }

    // ──────────────────────────────────────────────
    // DB Loaders
    // ──────────────────────────────────────────────

    private static function loadUserRoles(int $userId): array
    {
        $pdo = db();
        $stmt = $pdo->prepare(
            'SELECT r.name FROM roles r
             INNER JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = ?'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    private static function loadUserPermissions(int $userId): array
    {
        $pdo = db();
        $stmt = $pdo->prepare(
            'SELECT DISTINCT p.name FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             INNER JOIN user_roles ur ON ur.role_id = rp.role_id
             WHERE ur.user_id = ?'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }
}