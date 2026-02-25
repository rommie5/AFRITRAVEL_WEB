<?php

namespace Models;

use Core\Model;

class Permissions extends Model
{
    protected static string $table = 'permissions';
    protected static bool $softDelete = false;

    protected static array $fillable = ['name', 'label', 'group', 'description'];

    public static function findByName(string $name): ?array
    {
        return static::first('name', $name);
    }

    public static function byGroup(string $group): array
    {
        return static::where('group', $group);
    }

    public static function allGrouped(): array
    {
        $all = static::all('group');
        $groups = [];
        foreach ($all as $perm) {
            $groups[$perm['group']][] = $perm;
        }
        return $groups;
    }
}