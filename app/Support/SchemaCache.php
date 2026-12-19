<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-connection schema introspection cache.
 *
 * Schema::hasTable()/hasColumn() issue a metadata query on every call;
 * tenant scopes and context services call them on hot paths. Results are
 * cached per PDO connection, so a fresh test database (new PDO) always
 * re-introspects while a single request pays each check once.
 */
class SchemaCache
{
    /** @var array<string,bool> */
    private static array $tables = [];

    /** @var array<string,bool> */
    private static array $columns = [];

    private static function connectionKey(): string
    {
        try {
            return (string) spl_object_id(DB::connection()->getPdo());
        } catch (\Throwable) {
            return 'none';
        }
    }

    public static function hasTable(string $table): bool
    {
        $key = static::connectionKey() . ':' . $table;

        return static::$tables[$key] ??= Schema::hasTable($table);
    }

    public static function hasColumn(string $table, string $column): bool
    {
        $key = static::connectionKey() . ':' . $table . '.' . $column;

        return static::$columns[$key] ??= Schema::hasColumn($table, $column);
    }
}
