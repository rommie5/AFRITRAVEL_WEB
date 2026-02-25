<?php

namespace Models;

use Core\Model;

class Refund extends Model
{
    protected static string $table = 'refunds';

    protected static array $fillable = [
        'payment_id', 'booking_id', 'initiated_by',
        'amount', 'currency', 'reason', 'notes',
        'gateway_ref', 'status', 'gateway_response', 'processed_at',
    ];

    public static function forBooking(int $bookingId): array
    {
        return static::where('booking_id', $bookingId);
    }

    public static function markComplete(int $id, string $gatewayRef): bool
    {
        return static::update($id, [
            'status' => 'completed',
            'gateway_ref' => $gatewayRef,
            'processed_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function markFailed(int $id): bool
    {
        return static::update($id, ['status' => 'failed']);
    }
}