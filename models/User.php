<?php

namespace Models;

use Core\Model;

class User extends Model
{
    protected static string $table = 'users';
    protected static bool $softDelete = true;

    protected static array $fillable = [
        'first_name', 'last_name', 'email', 'password',
        'phone', 'avatar', 'nationality', 'date_of_birth',
        'gender', 'bio', 'status', 'remember_token',
        'last_login_at', 'last_login_ip', 'email_verified_at', 'phone_verified_at',
    ];

    public static function findByEmail(string $email): ?array
    {
        return static::first('email', $email);
    }

    public static function roles(int $userId): array
    {
        return static::raw(
            'SELECT r.* FROM roles r
             INNER JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = ?',
        [$userId]
        );
    }

    public static function permissions(int $userId): array
    {
        return static::raw(
            'SELECT DISTINCT p.name FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             INNER JOIN user_roles ur ON ur.role_id = rp.role_id
             WHERE ur.user_id = ?',
        [$userId]
        );
    }

    public static function assignRole(int $userId, int $roleId): void
    {
        db()->prepare('INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)')->execute([$userId, $roleId]);
    }

    public static function fullName(array $user): string
    {
        return trim($user['first_name'] . ' ' . $user['last_name']);
    }
}