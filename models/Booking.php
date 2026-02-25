<?php

namespace Models;

use Core\Model;

class Booking extends Model
{
    protected static string $table = 'bookings';

    protected static array $fillable = [
        'reference', 'user_id', 'operator_id', 'status',
        'subtotal', 'discount', 'taxes', 'platform_fee', 'total', 'currency',
        'special_requests', 'contact_name', 'contact_email', 'contact_phone',
        'cancelled_at', 'cancellation_reason', 'cancelled_by',
        'confirmed_at', 'completed_at',
    ];

    public static function findByReference(string $ref): ?array
    {
        return static::rawOne(
            'SELECT b.*, u.first_name, u.last_name, u.email AS user_email,
                    o.business_name AS operator_name
             FROM bookings b
             LEFT JOIN users u ON u.id = b.user_id
             LEFT JOIN operators o ON o.id = b.operator_id
             WHERE b.reference = ? LIMIT 1',
        [$ref]
        );
    }

    public static function forUser(int $userId, string $status = ''): array
    {
        $sql = 'SELECT b.*, o.business_name AS operator_name FROM bookings b
                   LEFT JOIN operators o ON o.id = b.operator_id
                   WHERE b.user_id = ?';
        $params = [$userId];
        if ($status) {
            $sql .= ' AND b.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY b.created_at DESC';
        return static::raw($sql, $params);
    }

    public static function forOperator(int $operatorId, string $status = ''): array
    {
        $sql = 'SELECT b.*, u.first_name, u.last_name FROM bookings b
                   LEFT JOIN users u ON u.id = b.user_id
                   WHERE b.operator_id = ?';
        $params = [$operatorId];
        if ($status) {
            $sql .= ' AND b.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY b.created_at DESC';
        return static::raw($sql, $params);
    }

    public static function generateReference(): string
    {
        do {
            $ref = 'AFT-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        } while (static::exists('reference', $ref));
        return $ref;
    }

    public static function items(string $reference): array
    {
        $booking = static::findByReference($reference);
        return $booking ?BookingItem::forBooking($booking['id']) : [];
    }

    public static function cancel(int $id, string $reason, ?int $cancelledBy = null): bool
    {
        return static::update($id, [
            'status' => 'cancelled',
            'cancelled_at' => date('Y-m-d H:i:s'),
            'cancellation_reason' => $reason,
            'cancelled_by' => $cancelledBy,
        ]);
    }

    public static function confirm(int $id): bool
    {
        return static::update($id, [
            'status' => 'confirmed',
            'confirmed_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function complete(int $id): bool
    {
        return static::update($id, [
            'status' => 'completed',
            'completed_at' => date('Y-m-d H:i:s'),
        ]);
    }
}