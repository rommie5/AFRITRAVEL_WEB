<?php

namespace Models;

use Core\Model;

class AuditLog extends Model
{
    protected static string $table = 'audit_logs';
    protected static bool $timestamps = false;

    protected static array $fillable = [
        'user_id', 'event', 'auditable_type', 'auditable_id',
        'old_values', 'new_values', 'url', 'ip_address', 'user_agent',
    ];

    public static function forModel(string $type, int $id): array
    {
        return static::raw(
            'SELECT al.*, u.first_name, u.last_name FROM audit_logs al
             LEFT JOIN users u ON u.id = al.user_id
             WHERE al.auditable_type = ? AND al.auditable_id = ?
             ORDER BY al.created_at DESC',
        [$type, $id]
        );
    }

    public static function forUser(int $userId): array
    {
        return static::raw(
            'SELECT * FROM audit_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 100',
        [$userId]
        );
    }
}