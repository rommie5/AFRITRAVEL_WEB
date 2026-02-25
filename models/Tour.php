<?php

namespace Models;

use Core\Model;

class Tour extends Model
{
    protected static string $table = 'tours';
    protected static bool $softDelete = true;

    protected static array $fillable = [
        'operator_id', 'destination_id', 'name', 'slug',
        'short_description', 'description', 'tour_type', 'difficulty',
        'duration_days', 'duration_nights', 'min_group_size', 'max_group_size',
        'base_price', 'currency', 'price_per', 'inclusions', 'exclusions',
        'itinerary', 'meeting_point', 'meeting_latitude', 'meeting_longitude',
        'cancellation_policy', 'languages', 'cover_image',
        'is_featured', 'is_active', 'status', 'meta_title', 'meta_desc',
    ];

    public static function findBySlug(string $slug): ?array
    {
        return static::rawOne(
            'SELECT t.*, o.business_name AS operator_name, o.slug AS operator_slug,
                    d.name AS destination_name, d.country AS destination_country
             FROM tours t
             LEFT JOIN operators o ON o.id = t.operator_id
             LEFT JOIN destinations d ON d.id = t.destination_id
             WHERE t.slug = ? AND t.deleted_at IS NULL LIMIT 1',
        [$slug]
        );
    }

    public static function published(int $limit = 12, int $offset = 0): array
    {
        return static::raw(
            'SELECT t.*, d.name AS destination_name, o.business_name AS operator_name
             FROM tours t
             LEFT JOIN destinations d ON d.id = t.destination_id
             LEFT JOIN operators o ON o.id = t.operator_id
             WHERE t.status = "published" AND t.is_active = 1 AND t.deleted_at IS NULL
             ORDER BY t.ranking_score DESC, t.created_at DESC
             LIMIT ? OFFSET ?',
        [$limit, $offset]
        );
    }

    public static function featured(int $limit = 6): array
    {
        return static::raw(
            'SELECT t.*, d.name AS destination_name FROM tours t
             LEFT JOIN destinations d ON d.id = t.destination_id
             WHERE t.is_featured = 1 AND t.status = "published" AND t.deleted_at IS NULL
             ORDER BY t.ranking_score DESC LIMIT ?',
        [$limit]
        );
    }

    public static function forOperator(int $operatorId): array
    {
        return static::where('operator_id', $operatorId);
    }

    public static function schedules(int $tourId): array
    {
        return TourSchedule::forTour($tourId);
    }

    public static function updateRatings(int $tourId): void
    {
        $stats = static::rawOne(
            'SELECT AVG(rating) AS avg, COUNT(*) AS cnt FROM reviews
             WHERE reviewable_type = "tour" AND reviewable_id = ? AND status = "approved"',
        [$tourId]
        );
        static::update($tourId, [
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