<?php

namespace Models;

use Core\Model;

class PersonalAccessToken extends Model
{
    protected static string $table = 'personal_access_tokens';

    protected static array $fillable = [
        'user_id', 'name', 'token', 'abilities', 'last_used_at', 'expires_at',
    ];

    /**
     * Find a token by its SHA-256 hash.
     */
    public static function findByToken(string $plainToken): ?array
    {
        $hashed = hash('sha256', $plainToken);
        return static::rawOne(
            'SELECT * FROM personal_access_tokens
             WHERE token = ? AND (expires_at IS NULL OR expires_at > NOW())
             LIMIT 1',
        [$hashed]
        );
    }

    public static function create(array $data): array
    {
        // Always store hash, never plain text
        if (isset($data['token']) && strlen($data['token']) < 64) {
            $data['token'] = hash('sha256', $data['token']);
        }
        return parent::create($data);
    }

    public static function issue(int $userId, string $name = 'api', int $expiresInDays = 30): string
    {
        $plainToken = bin2hex(random_bytes(40));
        static::create([
            'user_id' => $userId,
            'name' => $name,
            'token' => $plainToken, // create() will hash it
            'expires_at' => date('Y-m-d H:i:s', strtotime("+{$expiresInDays} days")),
        ]);
        return $plainToken;
    }

    public static function touchLastUsed(int $tokenId): void
    {
        db()->prepare('UPDATE personal_access_tokens SET last_used_at = ? WHERE id = ?')
            ->execute([date('Y-m-d H:i:s'), $tokenId]);
    }

    public static function revokeAll(int $userId): void
    {
        db()->prepare('DELETE FROM personal_access_tokens WHERE user_id = ?')->execute([$userId]);
    }
}