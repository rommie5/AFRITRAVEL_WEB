<?php

namespace Models;

use Core\Model;

class Attraction extends Model
{
    protected static string $table = 'attractions';
    protected static bool $softDelete = true;

    protected static array $fillable = [
        'destination_id', 'name', 'slug', 'type',
        'description', 'cover_image', 'latitude', 'longitude',
        'entry_fee', 'currency', 'opening_hours', 'is_featured',
    ];

    public static function forDestination(int $destinationId): array
    {
        return static::where('destination_id', $destinationId);
    }

    public static function findBySlug(string $slug): ?array
    {
        return static::first('slug', $slug);
    }

    public static function featured(int $limit = 8): array
    {
        return static::raw(
            'SELECT a.*, d.name AS destination_name FROM attractions a
             JOIN destinations d ON d.id = a.destination_id
             WHERE a.is_featured = 1 AND a.deleted_at IS NULL
             ORDER BY a.id DESC LIMIT ?',
        [$limit]
        );
    }
}