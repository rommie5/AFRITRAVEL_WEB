<?php

namespace Models;

use Core\Model;

class PasswordReset extends Model
{
    protected static string $table = 'password_resets';
    protected static bool $timestamps = false;
    protected static string $primaryKey = 'email';

    protected static array $fillable = ['email', 'token', 'expires_at', 'created_at'];

    public static function create(array $data): array
    {
        // Delete any existing reset for this email
        db()->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$data['email']]);

        $data['created_at'] = date('Y-m-d H:i:s');
        if (!isset($data['expires_at'])) {
            $data['expires_at'] = date('Y-m-d H:i:s', strtotime('+' . PASSWORD_RESET_EXPIRY_MINUTES . ' minutes'));
        }

        // Hash token before storing
        $plainToken = $data['token'];
        $data['token'] = hash('sha256', $plainToken);

        $pdo = db();
        $stmt = $pdo->prepare('INSERT INTO password_resets (email, token, expires_at, created_at) VALUES (?, ?, ?, ?)');
        $stmt->execute([$data['email'], $data['token'], $data['expires_at'], $data['created_at']]);

        return array_merge($data, ['token' => $plainToken]); // Return plain token to be sent via email
    }

    public static function findByToken(string $email, string $token): ?array
    {
        $hashed = hash('sha256', $token);
        return static::rawOne(
            'SELECT * FROM password_resets WHERE email = ? AND token = ? AND expires_at > NOW() LIMIT 1',
        [$email, $hashed]
        );
    }

    public static function consume(string $email): void
    {
        db()->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);
    }
}