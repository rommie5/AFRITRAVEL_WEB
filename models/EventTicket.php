<?php

namespace Models;

use Core\Model;

class EventTicket extends Model
{
    protected static string $table = 'event_tickets';

    protected static array $fillable = [
        'event_id', 'name', 'description', 'price', 'currency',
        'quantity', 'sold_count', 'sale_start_at', 'sale_end_at',
        'max_per_booking', 'is_active',
    ];

    public static function forEvent(int $eventId): array
    {
        return static::raw(
            'SELECT * FROM event_tickets WHERE event_id = ? AND is_active = 1 ORDER BY price ASC',
        [$eventId]
        );
    }

    public static function available(int $ticketId): bool
    {
        $ticket = static::find($ticketId);
        if (!$ticket || !$ticket['is_active'])
            return false;

        $remaining = $ticket['quantity'] - $ticket['sold_count'];
        if ($remaining <= 0)
            return false;

        $now = date('Y-m-d H:i:s');
        if ($ticket['sale_start_at'] && $now < $ticket['sale_start_at'])
            return false;
        if ($ticket['sale_end_at'] && $now > $ticket['sale_end_at'])
            return false;

        return true;
    }

    public static function incrementSold(int $ticketId, int $qty = 1): void
    {
        db()->prepare(
            'UPDATE event_tickets SET sold_count = sold_count + ? WHERE id = ?'
        )->execute([$qty, $ticketId]);
    }

    public static function decrementSold(int $ticketId, int $qty = 1): void
    {
        db()->prepare(
            'UPDATE event_tickets SET sold_count = GREATEST(0, sold_count - ?) WHERE id = ?'
        )->execute([$qty, $ticketId]);
    }
}