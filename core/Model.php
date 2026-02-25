<?php

namespace Core;

/**
 * AFRITRAVEL Base Model
 *
 * Lightweight Active Record-style base class backed by PDO.
 *  - CRUD operations (find, all, create, update, delete)
 *  - Soft deletes
 *  - Scopes
 *  - Timestamps
 *  - Mass-assignment protection via $fillable
 */
abstract class Model
{
    /** @var string Database table name — must be set in subclass */
    protected static string $table = '';

    /** @var string Primary key column */
    protected static string $primaryKey = 'id';

    /** @var bool Automatically manage created_at / updated_at */
    protected static bool $timestamps = true;

    /** @var bool Enable soft deletes (deleted_at column) */
    protected static bool $softDelete = false;

    /** @var array Columns that are mass-assignable */
    protected static array $fillable = [];

    /** @var array Columns that are never mass-assignable */
    protected static array $guarded = ['id', 'created_at', 'updated_at', 'deleted_at'];

    // ──────────────────────────────────────────────
    // Find / Read
    // ──────────────────────────────────────────────

    public static function find(int|string $id): ?array
    {
        $table = static::$table;
        $pk = static::$primaryKey;
        $sql = "SELECT * FROM `{$table}` WHERE `{$pk}` = ?";

        if (static::$softDelete) {
            $sql .= " AND `deleted_at` IS NULL";
        }

        $sql .= " LIMIT 1";
        $stmt = db()->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function findOrFail(int|string $id): array
    {
        $row = static::find($id);
        if (!$row) {
            throw new \RuntimeException(static::$table . " [{$id}] not found.", 404);
        }
        return $row;
    }

    public static function all(string $orderBy = '', string $direction = 'ASC'): array
    {
        $table = static::$table;
        $sql = "SELECT * FROM `{$table}`";

        if (static::$softDelete) {
            $sql .= " WHERE `deleted_at` IS NULL";
        }

        if ($orderBy) {
            $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
            $sql .= " ORDER BY `{$orderBy}` {$direction}";
        }

        return db()->query($sql)->fetchAll();
    }

    public static function where(string $column, mixed $value, string $operator = '='): array
    {
        $table = static::$table;
        $sql = "SELECT * FROM `{$table}` WHERE `{$column}` {$operator} ?";

        if (static::$softDelete) {
            $sql .= " AND `deleted_at` IS NULL";
        }

        $stmt = db()->prepare($sql);
        $stmt->execute([$value]);
        return $stmt->fetchAll();
    }

    public static function first(string $column, mixed $value): ?array
    {
        $table = static::$table;
        $sql = "SELECT * FROM `{$table}` WHERE `{$column}` = ?";

        if (static::$softDelete) {
            $sql .= " AND `deleted_at` IS NULL";
        }

        $sql .= " LIMIT 1";
        $stmt = db()->prepare($sql);
        $stmt->execute([$value]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function count(array $conditions = []): int
    {
        $table = static::$table;
        $where = [];
        $params = [];

        if (static::$softDelete) {
            $where[] = '`deleted_at` IS NULL';
        }

        foreach ($conditions as $col => $val) {
            $where[] = "`{$col}` = ?";
            $params[] = $val;
        }

        $sql = "SELECT COUNT(*) FROM `{$table}`";
        $sql .= $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public static function exists(string $column, mixed $value): bool
    {
        $table = static::$table;
        $sql = "SELECT 1 FROM `{$table}` WHERE `{$column}` = ? LIMIT 1";
        $stmt = db()->prepare($sql);
        $stmt->execute([$value]);
        return (bool)$stmt->fetchColumn();
    }

    // ──────────────────────────────────────────────
    // Paginate
    // ──────────────────────────────────────────────

    public static function paginate(int $page = 1, int $perPage = ITEMS_PER_PAGE, array $conditions = [], string $orderBy = 'id', string $direction = 'DESC'): array
    {
        $table = static::$table;
        $offset = ($page - 1) * $perPage;
        $where = [];
        $params = [];

        if (static::$softDelete) {
            $where[] = '`deleted_at` IS NULL';
        }

        foreach ($conditions as $col => $val) {
            $where[] = "`{$col}` = ?";
            $params[] = $val;
        }

        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $dir = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

        $total = (int)db()->prepare("SELECT COUNT(*) FROM `{$table}` {$whereClause}")
            ->execute($params) ? db()->query("SELECT COUNT(*) FROM `{$table}` {$whereClause}")->fetchColumn() : 0;

        // Re-execute with params for count
        $countStmt = db()->prepare("SELECT COUNT(*) FROM `{$table}` {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $dataStmt = db()->prepare(
            "SELECT * FROM `{$table}` {$whereClause} ORDER BY `{$orderBy}` {$dir} LIMIT {$perPage} OFFSET {$offset}"
        );
        $dataStmt->execute($params);
        $data = $dataStmt->fetchAll();

        return [
            'data' => $data,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => (int)ceil($total / $perPage),
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => min($offset + $perPage, $total),
        ];
    }

    // ──────────────────────────────────────────────
    // Create / Insert
    // ──────────────────────────────────────────────

    public static function create(array $data): array
    {
        $data = static::filterFillable($data);

        if (static::$timestamps) {
            $now = date('Y-m-d H:i:s');
            $data['created_at'] = $now;
            $data['updated_at'] = $now;
        }

        $table = static::$table;
        $columns = array_keys($data);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $cols = implode('`, `', $columns);

        $sql = "INSERT INTO `{$table}` (`{$cols}`) VALUES ({$placeholders})";
        $pdo = db();
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_values($data));

        $id = (int)$pdo->lastInsertId();
        return static::find($id) ?? array_merge(['id' => $id], $data);
    }

    // ──────────────────────────────────────────────
    // Update
    // ──────────────────────────────────────────────

    public static function update(int|string $id, array $data): bool
    {
        $data = static::filterFillable($data);

        if (static::$timestamps) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }

        $table = static::$table;
        $pk = static::$primaryKey;
        $sets = implode(', ', array_map(fn($col) => "`{$col}` = ?", array_keys($data)));
        $sql = "UPDATE `{$table}` SET {$sets} WHERE `{$pk}` = ?";

        $params = array_values($data);
        $params[] = $id;

        $stmt = db()->prepare($sql);
        return $stmt->execute($params);
    }

    // ──────────────────────────────────────────────
    // Delete / Restore
    // ──────────────────────────────────────────────

    public static function delete(int|string $id): bool
    {
        $table = static::$table;
        $pk = static::$primaryKey;

        if (static::$softDelete) {
            $stmt = db()->prepare("UPDATE `{$table}` SET `deleted_at` = ? WHERE `{$pk}` = ?");
            return $stmt->execute([date('Y-m-d H:i:s'), $id]);
        }

        $stmt = db()->prepare("DELETE FROM `{$table}` WHERE `{$pk}` = ?");
        return $stmt->execute([$id]);
    }

    public static function restore(int|string $id): bool
    {
        if (!static::$softDelete)
            return false;

        $table = static::$table;
        $pk = static::$primaryKey;
        $stmt = db()->prepare("UPDATE `{$table}` SET `deleted_at` = NULL WHERE `{$pk}` = ?");
        return $stmt->execute([$id]);
    }

    public static function forceDelete(int|string $id): bool
    {
        $table = static::$table;
        $pk = static::$primaryKey;
        $stmt = db()->prepare("DELETE FROM `{$table}` WHERE `{$pk}` = ?");
        return $stmt->execute([$id]);
    }

    // ──────────────────────────────────────────────
    // Raw Query
    // ──────────────────────────────────────────────

    public static function raw(string $sql, array $params = []): array
    {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function rawOne(string $sql, array $params = []): ?array
    {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // ──────────────────────────────────────────────
    // Mass Assignment Protection
    // ──────────────────────────────────────────────

    private static function filterFillable(array $data): array
    {
        // Remove guarded keys
        $data = array_diff_key($data, array_flip(static::$guarded));

        // If $fillable is set, keep only those columns
        if (!empty(static::$fillable)) {
            $data = array_intersect_key($data, array_flip(static::$fillable));
        }

        return $data;
    }
}