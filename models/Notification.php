<?php

namespace Models;

use Core\Model;

class Notification extends Model
{
    protected static string $table = 'notifications';
    protected static string $primaryKey = 'id';
    protected static bool $timestamps = false;

    protected static array $fillable = [
        'id', 'user_id', 'type', 'title', 'body',
        'data', 'action_url', 'channel', 'read_at',
    ];

    public static function forUser(int $userId, bool $unreadOnly = false): array
    {
        $sql = 'SELECT * FROM notifications WHERE user_id = ?';
        $params = [$userId];
        if ($unreadOnly) {
            $sql .= ' AND read_at IS NULL';
        }
        $sql .= ' ORDER BY created_at DESC';
        return static::raw($sql, $params);
    }

    public static function unreadCount(int $userId): int
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    public static function markRead(string $id): void
    {
        db()->prepare('UPDATE notifications SET read_at = ? WHERE id = ?')
            ->execute([date('Y-m-d H:i:s'), $id]);
    }

    public static function markAllRead(int $userId): void
    {
        db()->prepare('UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at IS NULL')
            ->execute([date('Y-m-d H:i:s'), $userId]);
    }

    public static function send(int $userId, string $type, string $title, string $body, array $data = [], ?string $actionUrl = null): void
    {
        db()->prepare(
            'INSERT INTO notifications (id, user_id, type, title, body, data, action_url, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            bin2hex(random_bytes(16)),
            $userId, $type, $title, $body,
            $data ? json_encode($data) : null,
            $actionUrl,
            date('Y-m-d H:i:s'),
        ]);
    }
}