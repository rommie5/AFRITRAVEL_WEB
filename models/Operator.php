<?php

namespace Models;

use Core\Model;

class Operator extends Model
{
    protected static string $table = 'operators';
    protected static bool $softDelete = true;

    protected static array $fillable = [
        'user_id', 'business_name', 'slug', 'business_email',
        'business_phone', 'business_type', 'country', 'city',
        'address', 'logo', 'cover_image', 'description',
        'website', 'social_links', 'commission_rate',
        'status', 'rejection_reason', 'approved_at', 'approved_by',
    ];

    public static function findByUserId(int $userId): ?array
    {
        return static::first('user_id', $userId);
    }

    public static function findBySlug(string $slug): ?array
    {
        return static::first('slug', $slug);
    }

    public static function approved(): array
    {
        return static::where('status', 'approved');
    }

    public static function pending(): array
    {
        return static::where('status', 'pending');
    }

    public static function approve(int $id, int $adminId): bool
    {
        return static::update($id, [
            'status' => 'approved',
            'approved_at' => date('Y-m-d H:i:s'),
            'approved_by' => $adminId,
            'rejection_reason' => null,
        ]);
    }

    public static function reject(int $id, string $reason): bool
    {
        return static::update($id, [
            'status' => 'rejected',
            'rejection_reason' => $reason,
        ]);
    }

    public static function suspend(int $id, string $reason): bool
    {
        return static::update($id, [
            'status' => 'suspended',
            'rejection_reason' => $reason,
        ]);
    }

    public static function generateSlug(string $name): string
    {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', trim($name)));
        $base = rtrim($slug, '-');
        $slug = $base;
        $i = 1;
        while (static::exists('slug', $slug)) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }
}