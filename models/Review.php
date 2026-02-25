<?php

namespace Models;

use Core\Model;

class Review extends Model
{
    protected static string $table = 'reviews';
    protected static bool $softDelete = true;

    protected static array $fillable = [
        'reviewable_type', 'reviewable_id', 'user_id', 'booking_id',
        'rating', 'title', 'body', 'ratings_breakdown', 'status',
        'operator_reply', 'replied_at', 'is_verified', 'helpful_count',
    ];

    public static function forListing(string $type, int $id, string $status = 'approved'): array
    {
        return static::raw(
            'SELECT r.*, u.first_name, u.last_name, u.avatar FROM reviews r
             LEFT JOIN users u ON u.id = r.user_id
             WHERE r.reviewable_type = ? AND r.reviewable_id = ?
               AND r.status = ? AND r.deleted_at IS NULL
             ORDER BY r.created_at DESC',
        [$type, $id, $status]
        );
    }

    public static function pending(): array
    {
        return static::raw(
            'SELECT r.*, u.first_name, u.last_name FROM reviews r
             LEFT JOIN users u ON u.id = r.user_id
             WHERE r.status = "pending" AND r.deleted_at IS NULL
             ORDER BY r.created_at ASC',
        []
        );
    }

    public static function approve(int $id): bool
    {
        return static::update($id, ['status' => 'approved']);
    }

    public static function reject(int $id): bool
    {
        return static::update($id, ['status' => 'rejected']);
    }

    public static function addReply(int $id, string $reply): bool
    {
        return static::update($id, [
            'operator_reply' => $reply,
            'replied_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function averageRating(string $type, int $id): float
    {
        $stmt = db()->prepare(
            'SELECT AVG(rating) FROM reviews WHERE reviewable_type = ? AND reviewable_id = ? AND status = "approved"'
        );
        $stmt->execute([$type, $id]);
        return round((float)$stmt->fetchColumn(), 1);
    }
}