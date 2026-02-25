<?php

namespace Models;

use Core\Model;

class Message extends Model
{
    protected static string $table = 'messages';
    protected static bool $timestamps = false;

    protected static array $fillable = [
        'thread_id', 'sender_id', 'body', 'attachments', 'is_read', 'read_at',
    ];

    public static function forThread(int $threadId): array
    {
        return static::raw(
            'SELECT m.*, u.first_name, u.last_name, u.avatar FROM messages m
             LEFT JOIN users u ON u.id = m.sender_id
             WHERE m.thread_id = ? ORDER BY m.created_at ASC',
        [$threadId]
        );
    }

    public static function markRead(int $threadId, int $userId): void
    {
        db()->prepare(
            'UPDATE messages SET is_read = 1, read_at = ?
             WHERE thread_id = ? AND sender_id != ? AND is_read = 0'
        )->execute([date('Y-m-d H:i:s'), $threadId, $userId]);
    }

    public static function unreadCount(int $userId): int
    {
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM messages m
             JOIN message_threads mt ON mt.id = m.thread_id
             WHERE m.is_read = 0 AND m.sender_id != ?
               AND (mt.participant_1 = ? OR mt.participant_2 = ?)'
        );
        $stmt->execute([$userId, $userId, $userId]);
        return (int)$stmt->fetchColumn();
    }
}