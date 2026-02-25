<?php

namespace Models;

use Core\Model;

class RankingCache extends Model
{
    protected static string $table = 'ranking_cache';
    protected static bool $timestamps = false;

    protected static array $fillable = [
        'rankable_type', 'rankable_id',
        'avg_rating', 'review_count', 'booking_count',
        'view_count', 'favourite_count',
        'recency_score', 'popularity_score', 'final_score',
    ];

    public static function forListing(string $type, int $id): ?array
    {
        return static::rawOne(
            'SELECT * FROM ranking_cache WHERE rankable_type = ? AND rankable_id = ? LIMIT 1',
        [$type, $id]
        );
    }

    public static function recalculate(string $type, int $id): void
    {
        // Pull raw stats
        $bookings = (int)db()->query(
            "SELECT COUNT(*) FROM booking_items WHERE bookable_type = '{$type}' AND bookable_id = {$id}"
        )->fetchColumn();

        $favourites = (int)db()->query(
            "SELECT COUNT(*) FROM favourites WHERE favouritable_type = '{$type}' AND favouritable_id = {$id}"
        )->fetchColumn();

        $reviewStats = \Core\Model::rawOne(
            'SELECT AVG(rating) AS avg, COUNT(*) AS cnt FROM reviews WHERE reviewable_type = ? AND reviewable_id = ? AND status = "approved"',
        [$type, $id]
        ) ?? ['avg' => 0, 'cnt' => 0];

        $avgRating = round((float)$reviewStats['avg'], 2);
        $reviewCount = (int)$reviewStats['cnt'];

        // Simple scoring formula (tune as needed)
        $popularityScore = ($bookings * 2) + ($favourites * 1.5) + ($reviewCount * 1);
        $finalScore = ($avgRating * 20) + $popularityScore;

        // Upsert
        $existing = self::forListing($type, $id);
        if ($existing) {
            static::update($existing['id'], [
                'avg_rating' => $avgRating,
                'review_count' => $reviewCount,
                'booking_count' => $bookings,
                'favourite_count' => $favourites,
                'popularity_score' => round($popularityScore, 4),
                'final_score' => round($finalScore, 4),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        else {
            static::create([
                'rankable_type' => $type,
                'rankable_id' => $id,
                'avg_rating' => $avgRating,
                'review_count' => $reviewCount,
                'booking_count' => $bookings,
                'favourite_count' => $favourites,
                'popularity_score' => round($popularityScore, 4),
                'final_score' => round($finalScore, 4),
            ]);
        }

        // Sync final score back to listing table
        $listingTable = match ($type) {
                'tour' => 'tours',
                'hotel' => 'hotels',
                'event' => 'events',
                default => null,
            };

        if ($listingTable) {
            db()->prepare("UPDATE `{$listingTable}` SET ranking_score = ? WHERE id = ?")
                ->execute([round($finalScore, 4), $id]);
        }
    }
}