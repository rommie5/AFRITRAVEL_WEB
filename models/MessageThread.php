<?php

namespace Models;

use Core\Model;

class MessageThread extends Model
{
    protected static string $table = 'message_threads';

    protected static array $fillable = [
        'subject', 'participant_1', 'participant_2',
        'booking_id', 'last_message_at',
    ];

    public static function forUser(int $userId): array
    {
        return static::raw(
            'SELECT mt.*,
                    u1.first_name AS p1_first, u1.last_name AS p1_last, u1.avatar AS p1_avatar,
                    u2.first_name AS p2_first, u2.last_name AS p2_last, u2.avatar AS p2_avatar
             FROM message_threads mt
             LEFT JOIN users u1 ON u1.id = mt.participant_1
             LEFT JOIN users u2 ON u2.id = mt.participant_2
             WHERE mt.participant_1 = ? OR mt.participant_2 = ?
             ORDER BY mt.last_message_at DESC',
        [$userId, $userId]
        );
    }

    public static function findBetween(int $userId1, int $userId2): ?array
    {
        return static::rawOne(
            'SELECT * FROM message_threads
             WHERE (participant_1 = ? AND participant_2 = ?)
                OR (participant_1 = ? AND participant_2 = ?)
             LIMIT 1',
        [$userId1, $userId2, $userId2, $userId1]
        );
    }

    public static function messages(int $threadId): array
    {
        return Message::forThread($threadId);
    }

    public static function touchTimestamp(int $threadId): void
    {
        db()->prepare('UPDATE message_threads SET last_message_at = ? WHERE id = ?')
            ->execute([date('Y-m-d H:i:s'), $threadId]);
    }
}