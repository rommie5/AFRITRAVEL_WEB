<?php

namespace Models;

use Core\Model;

class RoomAvailability extends Model
{
    protected static string $table = 'room_availability';

    protected static array $fillable = [
        'room_id', 'date', 'available_units', 'booked_units',
        'price_override', 'is_blocked',
    ];

    public static function forRange(int $roomId, string $checkIn, string $checkOut): array
    {
        return static::raw(
            'SELECT * FROM room_availability
             WHERE room_id = ? AND date >= ? AND date < ?
             ORDER BY date ASC',
        [$roomId, $checkIn, $checkOut]
        );
    }

    public static function isAvailable(int $roomId, string $checkIn, string $checkOut, int $units = 1): bool
    {
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM room_availability
             WHERE room_id = ? AND date >= ? AND date < ?
               AND is_blocked = 0
               AND (available_units - booked_units) >= ?'
        );
        $stmt->execute([$roomId, $checkIn, $checkOut, $units]);
        $validDays = (int)$stmt->fetchColumn();

        // Count expected days
        $expected = (int)((strtotime($checkOut) - strtotime($checkIn)) / 86400);

        return $validDays === $expected && $expected > 0;
    }

    public static function blockDates(int $roomId, string $checkIn, string $checkOut, int $units = 1): void
    {
        $date = new \DateTime($checkIn);
        $endDate = new \DateTime($checkOut);

        while ($date < $endDate) {
            $d = $date->format('Y-m-d');
            db()->prepare(
                'UPDATE room_availability
                 SET booked_units = booked_units + ?
                 WHERE room_id = ? AND date = ?'
            )->execute([$units, $roomId, $d]);
            $date->modify('+1 day');
        }
    }

    public static function releaseDates(int $roomId, string $checkIn, string $checkOut, int $units = 1): void
    {
        db()->prepare(
            'UPDATE room_availability
             SET booked_units = GREATEST(0, booked_units - ?)
             WHERE room_id = ? AND date >= ? AND date < ?'
        )->execute([$units, $roomId, $checkIn, $checkOut]);
    }
}