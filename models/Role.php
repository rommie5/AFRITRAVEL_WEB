<?php

namespace Models;

use Core\Model;

class Role extends Model
{
    protected static string $table = 'roles';
    protected static bool $softDelete = false;

    protected static array $fillable = ['name', 'label', 'description'];

    public static function findByName(string $name): ?array
    {
        return static::first('name', $name);
    }

    public static function permissions(int $roleId): array
    {
        return static::raw(
            'SELECT p.* FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             WHERE rp.role_id = ?',
        [$roleId]
        );
    }

    public static function grantPermission(int $roleId, int $permissionId): void
    {
        db()->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)')->execute([$roleId, $permissionId]);
    }

    public static function revokePermission(int $roleId, int $permissionId): void
    {
        db()->prepare('DELETE FROM role_permissions WHERE role_id = ? AND permission_id = ?')->execute([$roleId, $permissionId]);
    }
}