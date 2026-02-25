<?php

namespace Models;

use Core\Model;

class Payment extends Model
{
    protected static string $table = 'payments';

    protected static array $fillable = [
        'booking_id', 'user_id', 'gateway', 'gateway_ref', 'method',
        'amount', 'currency', 'amount_settled', 'settled_currency',
        'status', 'gateway_response', 'paid_at', 'metadata',
    ];

    public static function forBooking(int $bookingId): ?array
    {
        return static::rawOne(
            'SELECT * FROM payments WHERE booking_id = ? ORDER BY created_at DESC LIMIT 1',
        [$bookingId]
        );
    }

    public static function findByGatewayRef(string $ref): ?array
    {
        return static::first('gateway_ref', $ref);
    }

    public static function markPaid(int $id, string $gatewayRef, array $gatewayResponse = []): bool
    {
        return static::update($id, [
            'status' => 'completed',
            'gateway_ref' => $gatewayRef,
            'gateway_response' => json_encode($gatewayResponse),
            'paid_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function markFailed(int $id, array $gatewayResponse = []): bool
    {
        return static::update($id, [
            'status' => 'failed',
            'gateway_response' => json_encode($gatewayResponse),
        ]);
    }

    public static function totalRevenue(string $period = 'month'): float
    {
        $interval = match ($period) {
                'week' => 'INTERVAL 7 DAY',
                'month' => 'INTERVAL 1 MONTH',
                'year' => 'INTERVAL 1 YEAR',
                default => 'INTERVAL 1 MONTH',
            };
        $stmt = db()->prepare(
            "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'completed' AND paid_at >= NOW() - {$interval}"
        );
        $stmt->execute();
        return (float)$stmt->fetchColumn();
    }
}