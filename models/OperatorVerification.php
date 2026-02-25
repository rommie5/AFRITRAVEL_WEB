<?php

namespace Models;

use Core\Model;

class OperatorVerification extends Model
{
    protected static string $table = 'operator_verifications';
    protected static bool $timestamps = false;

    protected static array $fillable = [
        'operator_id', 'reviewer_id', 'action', 'notes', 'metadata',
    ];

    public static function log(int $operatorId, string $action, ?int $reviewerId = null, ?string $notes = null, array $metadata = []): array
    {
        return static::create([
            'operator_id' => $operatorId,
            'reviewer_id' => $reviewerId,
            'action' => $action,
            'notes' => $notes,
            'metadata' => $metadata ? json_encode($metadata) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function forOperator(int $operatorId): array
    {
        return static::raw(
            'SELECT ov.*, u.first_name, u.last_name FROM operator_verifications ov
             LEFT JOIN users u ON u.id = ov.reviewer_id
             WHERE ov.operator_id = ? ORDER BY ov.created_at DESC',
        [$operatorId]
        );
    }
}