<?php

namespace Models;

use Core\Model;

class Room extends Model
{
    protected static string $table = 'rooms';
    protected static bool $softDelete = true;

    protected static array $fillable = [
        'hotel_id', 'name', 'slug', 'room_type', 'description',
        'capacity_adults', 'capacity_children', 'size_sqm', 'bed_type',
        'amenities', 'cover_image', 'base_price', 'currency',
        'total_units', 'is_active',
    ];

    public static function forHotel(int $hotelId): array
    {
        return static::raw(
            'SELECT * FROM rooms WHERE hotel_id = ? AND is_active = 1 AND deleted_at IS NULL ORDER BY base_price ASC',
        [$hotelId]
        );
    }

    public static function ratePlans(int $roomId): array
    {
        return RoomRatePlan::forRoom($roomId);
    }

    public static function availability(int $roomId, string $checkIn, string $checkOut): array
    {
        return RoomAvailability::forRange($roomId, $checkIn, $checkOut);
    }
}