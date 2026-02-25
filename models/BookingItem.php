<?php

namespace Models;

use Core\Model;

class BookingItem extends Model
{
    protected static string $table = 'booking_items';
    protected static bool $timestamps = false;

    protected static array $fillable = [
        'booking_id', 'bookable_type', 'bookable_id', 'description',
        'check_in_date', 'check_out_date', 'guests_adults', 'guests_children',
        'quantity', 'unit_price', 'total_price', 'currency', 'metadata',
    ];

    public static function forBooking(int $bookingId): array
    {
        return static::where('booking_id', $bookingId);
    }
}