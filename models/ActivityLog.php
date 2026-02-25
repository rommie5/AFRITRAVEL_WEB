<?php

namespace Models;

use Core\Model;

class ActivityLog extends Model
{
    protected static string $table = 'activity_logs';
    protected static bool $timestamps = false;

    protected static array $fillable = [
        'user_id', 'action', 'subject_type', 'subject_id',
        'properties', 'ip_address', 'user_agent',
    ];

    public static function log(
        string $action,
        ?int $userId = null,
        string $subjectType = '',
        int $subjectId = 0,
        array $properties = []
        ): void
    {
        db()->prepare(
            'INSERT INTO activity_logs
             (user_id, action, subject_type, subject_id, properties, ip_address, user_agent, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $userId,
            $action,
            $subjectType ?: null,
            $subjectId ?: null,
            $properties ? json_encode($properties) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null,
            date('Y-m-d H:i:s'),
        ]);
    }

    public static function forUser(int $userId, int $limit = 50): array
    {
        return static::raw(
            'SELECT * FROM activity_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT ?',
        [$userId, $limit]
        );
    }
}