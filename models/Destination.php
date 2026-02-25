<?php

namespace Models;

use Core\Model;

class Destination extends Model
{
    protected static string $table = 'destinations';
    protected static bool $softDelete = true;

    protected static array $fillable = [
        'name', 'slug', 'country', 'region', 'city',
        'description', 'cover_image', 'latitude', 'longitude',
        'is_featured', 'meta_title', 'meta_desc', 'sort_order',
    ];

    public static function findBySlug(string $slug): ?array
    {
        return static::rawOne(
            'SELECT * FROM destinations WHERE slug = ? AND deleted_at IS NULL LIMIT 1',
        [$slug]
        );
    }

    public static function featured(int $limit = 6): array
    {
        return static::raw(
            'SELECT * FROM destinations WHERE is_featured = 1 AND deleted_at IS NULL
             ORDER BY sort_order ASC, name ASC LIMIT ?',
        [$limit]
        );
    }

    public static function byCountry(string $country): array
    {
        return static::raw(
            'SELECT * FROM destinations WHERE country = ? AND deleted_at IS NULL ORDER BY name ASC',
        [$country]
        );
    }

    public static function generateSlug(string $name): string
    {
        $base = rtrim(strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', trim($name))), '-');
        $slug = $base;
        $i = 1;
        while (static::exists('slug', $slug)) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public static function attractions(int $destinationId): array
    {
        return Attraction::forDestination($destinationId);
    }
}