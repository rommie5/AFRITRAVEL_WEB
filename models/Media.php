<?php

namespace Models;

use Core\Model;

class Media extends Model
{
    protected static string $table = 'media';

    protected static array $fillable = [
        'mediable_type', 'mediable_id', 'uploader_id', 'type',
        'collection', 'disk', 'path', 'url', 'file_name', 'mime_type',
        'size', 'width', 'height', 'alt_text', 'caption', 'sort_order',
    ];

    public static function forModel(string $type, int $id, string $collection = 'gallery'): array
    {
        return static::raw(
            'SELECT * FROM media WHERE mediable_type = ? AND mediable_id = ? AND collection = ?
             ORDER BY sort_order ASC, id ASC',
        [$type, $id, $collection]
        );
    }

    public static function first(string $type, int $id, string $collection = 'cover'): ?array
    {
        return static::rawOne(
            'SELECT * FROM media WHERE mediable_type = ? AND mediable_id = ? AND collection = ?
             ORDER BY sort_order ASC LIMIT 1',
        [$type, $id, $collection]
        );
    }

    public static function attach(
        string $type, int $id, string $path, string $collection = 'gallery',
        ?int $uploaderId = null, string $disk = 'local'
        ): array
    {
        return static::create([
            'mediable_type' => $type,
            'mediable_id' => $id,
            'uploader_id' => $uploaderId,
            'type' => 'image',
            'collection' => $collection,
            'disk' => $disk,
            'path' => $path,
            'file_name' => basename($path),
            'mime_type' => mime_content_type(UPLOAD_PATH . '/' . $path) ?: 'image/jpeg',
            'sort_order' => 0,
        ]);
    }

    public static function deleteForModel(string $type, int $id): void
    {
        db()->prepare('DELETE FROM media WHERE mediable_type = ? AND mediable_id = ?')
            ->execute([$type, $id]);
    }
}