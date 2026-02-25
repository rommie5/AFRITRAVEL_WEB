<?php

namespace Models;

use Core\Model;

class Hotel extends Model
{
    protected static string $table = 'hotels';
    protected static bool $softDelete = true;

    protected static array $fillable = [
        'operator_id', 'destination_id', 'name', 'slug',
        'short_description', 'description', 'hotel_type', 'star_rating',
        'address', 'city', 'country', 'latitude', 'longitude',
        'check_in_time', 'check_out_time', 'amenities', 'policies',
        'cover_image', 'is_featured', 'is_active', 'status',
        'meta_title', 'meta_desc',
    ];

    public static function findBySlug(string $slug): ?array
    {
        return static::rawOne(
            'SELECT h.*, o.business_name AS operator_name, o.slug AS operator_slug,
                    d.name AS destination_name
             FROM hotels h
             LEFT JOIN operators o ON o.id = h.operator_id
             LEFT JOIN destinations d ON d.id = h.destination_id
             WHERE h.slug = ? AND h.deleted_at IS NULL LIMIT 1',
        [$slug]
        );
    }

    public static function published(int $limit = 12, int $offset = 0): array
    {
        return static::raw(
            'SELECT h.*, d.name AS destination_name, o.business_name AS operator_name
             FROM hotels h
             LEFT JOIN destinations d ON d.id = h.destination_id
             LEFT JOIN operators o ON o.id = h.operator_id
             WHERE h.status = "published" AND h.is_active = 1 AND h.deleted_at IS NULL
             ORDER BY h.ranking_score DESC, h.created_at DESC LIMIT ? OFFSET ?',
        [$limit, $offset]
        );
    }

    public static function featured(int $limit = 6): array
    {
        return static::raw(
            'SELECT h.*, d.name AS destination_name FROM hotels h
             LEFT JOIN destinations d ON d.id = h.destination_id
             WHERE h.is_featured = 1 AND h.status = "published" AND h.deleted_at IS NULL
             ORDER BY h.ranking_score DESC LIMIT ?',
        [$limit]
        );
    }

    public static function forOperator(int $operatorId): array
    {
        return static::where('operator_id', $operatorId);
    }

    public static function rooms(int $hotelId): array
    {
        return Room::forHotel($hotelId);
    }

    public static function updateRatings(int $hotelId): void
    {
        $stats = static::rawOne(
            'SELECT AVG(rating) AS avg, COUNT(*) AS cnt FROM reviews
             WHERE reviewable_type = "hotel" AND reviewable_id = ? AND status = "approved"',
        [$hotelId]
        );
        static::update($hotelId, [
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