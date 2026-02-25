<?php

namespace Models;

use Core\Model;

class TourSchedule extends Model
{
    protected static string $table = 'tour_schedules';

    protected static array $fillable = [
        'tour_id', 'start_date', 'end_date', 'start_time',
        'price_override', 'capacity', 'booked_count', 'status', 'notes',
    ];

    public static function forTour(int $tourId): array
    {
        return static::raw(
            'SELECT * FROM tour_schedules WHERE tour_id = ? AND status != "cancelled"
             ORDER BY start_date ASC',
        [$tourId]
        );
    }

    public static function available(int $tourId): array
    {
        return static::raw(
            'SELECT * FROM tour_schedules
             WHERE tour_id = ? AND status = "available"
               AND start_date >= CURDATE()
               AND (capacity - booked_count) > 0
             ORDER BY start_date ASC',
        [$tourId]
        );
    }

    public static function incrementBooked(int $scheduleId, int $qty = 1): void
    {
        db()->prepare(
            'UPDATE tour_schedules SET booked_count = booked_count + ?
             WHERE id = ?'
        )->execute([$qty, $scheduleId]);

        // Auto-mark as full
        db()->prepare(
            'UPDATE tour_schedules SET status = "full"
             WHERE id = ? AND booked_count >= capacity'
        )->execute([$scheduleId]);
    }

    public static function decrementBooked(int $scheduleId, int $qty = 1): void
    {
        db()->prepare(
            'UPDATE tour_schedules
             SET booked_count = GREATEST(0, booked_count - ?),
                 status = IF(status = "full", "available", status)
             WHERE id = ?'
        )->execute([$qty, $scheduleId]);
    }
}