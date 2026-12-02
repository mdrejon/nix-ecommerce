<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Cached replacement for `Schema::hasTable()` on hot request paths.
 *
 * `Schema::hasTable()` queries information_schema on every call (several times per page). Tables that
 * exist are remembered in one cache entry (read once per request through the memoized store), so a
 * running site does no schema queries; missing tables are always re-checked. Cleared when migrations run.
 */
class SchemaState
{
    public const CACHE_KEY = 'schema:existing_tables';

    public static function hasTable(string $table): bool
    {
        $known = (array) Cache::memo()->get(self::CACHE_KEY, []);

        if (in_array($table, $known, true)) {
            return true;
        }

        if (! Schema::hasTable($table)) {
            return false;
        }

        $known[] = $table;
        Cache::memo()->forever(self::CACHE_KEY, array_values(array_unique($known)));

        return true;
    }

    public static function flush(): void
    {
        Cache::memo()->forget(self::CACHE_KEY);
    }
}
