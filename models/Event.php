<?php

namespace Models;

use Core\Model;

class Event extends Model
{
    protected static string $table = 'events';
    protected static bool $softDelete = true;

    protected static array $fillable = [
        'operator_id', 'destination_id', 'name', 'slug',
        'short_description', 'description', 'event_type',
        'venue_name', 'venue_address', 'venue_latitude', 'venue_longitude',
        'start_datetime', 'end_datetime', 'timezone', 'total_capacity',
        'cover_image', 'is_featured', 'is_active', 'status',
        'meta_title', 'meta_desc',
    ];

    public static function findBySlug(string $slug): ?array
    {
        return static::rawOne(
            'SELECT e.*, o.business_name AS operator_name, d.name AS destination_name
             FROM events e
             LEFT JOIN operators o ON o.id = e.operator_id
             LEFT JOIN destinations d ON d.id = e.destination_id
             WHERE e.slug = ? AND e.deleted_at IS NULL LIMIT 1',
        [$slug]
        );
    }

    public static function published(int $limit = 12, int $offset = 0): array
    {
        return static::raw(
            'SELECT e.*, d.name AS destination_name, o.business_name AS operator_name
             FROM events e
             LEFT JOIN destinations d ON d.id = e.destination_id
             LEFT JOIN operators o ON o.id = e.operator_id
             WHERE e.status = "published" AND e.is_active = 1 AND e.deleted_at IS NULL
               AND e.start_datetime >= NOW()
             ORDER BY e.start_datetime ASC LIMIT ? OFFSET ?',
        [$limit, $offset]
        );
    }

    public static function featured(int $limit = 6): array
    {
        return static::raw(
            'SELECT e.*, d.name AS destination_name FROM events e
             LEFT JOIN destinations d ON d.id = e.destination_id
             WHERE e.is_featured = 1 AND e.status = "published" AND e.deleted_at IS NULL
               AND e.start_datetime >= NOW()
             ORDER BY e.start_datetime ASC LIMIT ?',
        [$limit]
        );
    }

    public static function forOperator(int $operatorId): array
    {
        return static::where('operator_id', $operatorId);
    }

    public static function tickets(int $eventId): array
    {
        return EventTicket::forEvent($eventId);
    }

    public static function updateRatings(int $eventId): void
    {
        $stats = static::rawOne(
            'SELECT AVG(rating) AS avg, COUNT(*) AS cnt FROM reviews
             WHERE reviewable_type = "event" AND reviewable_id = ? AND status = "approved"',
        [$eventId]
        );
        static::update($eventId, [
            'avg_rating' => round((float)($stats['avg'] ?? 0), 2),
            'review_count' => (int)($stats['cnt'] ?? 0),
        ]);
    }

    public static function generateSlug(string $name): string
    {
        $base = rtrim(strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name)), '-');
        $slug = $base;
        $i = 1;
        while (static::exists('slug', $slug)) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }
}