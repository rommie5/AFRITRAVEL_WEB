<?php

namespace Models;

use Core\Model;

class RoomRatePlan extends Model
{
    protected static string $table = 'room_rate_plans';

    protected static array $fillable = [
        'room_id', 'name', 'meal_plan', 'price', 'currency',
        'cancellation_policy', 'is_active',
    ];

    public static function forRoom(int $roomId): array
    {
        return static::raw(
            'SELECT * FROM room_rate_plans WHERE room_id = ? AND is_active = 1 ORDER BY price ASC',
        [$roomId]
        );
    }
}