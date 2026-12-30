<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ModuleFlags
{
    private const TABLE = 'erp_module_flags';
    private const REQUEST_KEY = '_samora_optional_modules';

    public static function catalog(): array
    {
        return config('modules.optional', []);
    }

    // Unknown keys and unconfigured optional modules are always off.
    public static function enabled(string $key): bool
    {
        if (in_array($key, config('modules.core', []), true)) {
            return true;
        }

        $key = config('modules.aliases', [])[$key] ?? $key;

        return isset(self::catalog()[$key]) && isset(self::active()[$key]);
    }

    public static function forDisplay(): array
    {
        $rows = self::catalog();
        foreach ($rows as $key => &$row) {
            $row['enabled'] = self::enabled($key);
        }
        unset($row);
        return $rows;
    }

    // The caller must authorize a verified administrator before writing.
    public static function set(string $key, bool $enabled, int $actorId): void
    {
        abort_unless(isset(self::catalog()[$key]), 404);
        abort_unless(Schema::hasTable(self::TABLE), 503, '请先完成数据库升级，再设置模块。');

        DB::table(self::TABLE)->upsert([
            ['module_key' => $key, 'enabled' => $enabled, 'updated_by' => $actorId, 'updated_at' => now()],
        ], ['module_key'], ['enabled', 'updated_by', 'updated_at']);

        request()->attributes->remove(self::REQUEST_KEY);
    }

    private static function active(): array
    {
        // No application-wide cache or cookie: the next request sees the
        // committed switch immediately, including long-lived PHP workers.
        $attributes = request()->attributes;
        if (!$attributes->has(self::REQUEST_KEY)) {
            // A checkout being upgraded may not have the new table yet.
            $keys = Schema::hasTable(self::TABLE)
                ? DB::table(self::TABLE)->where('enabled', true)->pluck('module_key')->all()
                : [];
            $attributes->set(self::REQUEST_KEY, array_fill_keys($keys, true));
        }

        return $attributes->get(self::REQUEST_KEY);
    }
}
