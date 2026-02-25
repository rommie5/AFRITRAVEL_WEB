<?php

namespace Models;

use Core\Model;

class OperatorDocuments extends Model
{
    protected static string $table = 'operator_documents';

    protected static array $fillable = [
        'operator_id', 'type', 'label', 'file_path',
        'file_size', 'mime_type', 'status', 'rejection_reason',
        'reviewed_by', 'reviewed_at', 'expires_at',
    ];

    public static function forOperator(int $operatorId): array
    {
        return static::where('operator_id', $operatorId);
    }

    public static function approve(int $id, int $reviewerId): bool
    {
        return static::update($id, [
            'status' => 'approved',
            'reviewed_by' => $reviewerId,
            'reviewed_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function reject(int $id, int $reviewerId, string $reason): bool
    {
        return static::update($id, [
            'status' => 'rejected',
            'reviewed_by' => $reviewerId,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'rejection_reason' => $reason,
        ]);
    }
}