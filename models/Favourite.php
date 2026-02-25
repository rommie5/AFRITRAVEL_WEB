<?php

namespace Models;

use Core\Model;

class Favourite extends Model
{
    protected static string $table = 'favourites';
    protected static bool $timestamps = false;

    protected static array $fillable = [
        'user_id', 'favouritable_type', 'favouritable_id',
    ];

    public static function forUser(int $userId, string $type = ''): array
    {
        $sql = 'SELECT * FROM favourites WHERE user_id = ?';
        $params = [$userId];
        if ($type) {
            $sql .= ' AND favouritable_type = ?';
            $params[] = $type;
        }
        $sql .= ' ORDER BY created_at DESC';
        return static::raw($sql, $params);
    }

    public static function isFavourited(int $userId, string $type, int $itemId): bool
    {
        $stmt = db()->prepare(
            'SELECT 1 FROM favourites WHERE user_id = ? AND favouritable_type = ? AND favouritable_id = ? LIMIT 1'
        );
        $stmt->execute([$userId, $type, $itemId]);
        return (bool)$stmt->fetchColumn();
    }

    public static function toggle(int $userId, string $type, int $itemId): string
    {
        if (self::isFavourited($userId, $type, $itemId)) {
            db()->prepare(
                'DELETE FROM favourites WHERE user_id = ? AND favouritable_type = ? AND favouritable_id = ?'
            )->execute([$userId, $type, $itemId]);
            return 'removed';
        }
        static::create(['user_id' => $userId, 'favouritable_type' => $type, 'favouritable_id' => $itemId, 'created_at' => date('Y-m-d H:i:s')]);
        return 'added';
    }
}