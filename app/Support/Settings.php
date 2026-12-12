<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Pengaturan platform yang dapat diubah admin tanpa deploy (FR-K10, SRS Bab 14).
 * Default diambil dari config/kampusjasa.php.
 */
final class Settings
{
    private const CACHE_KEY = 'platform_settings';

    /** @var array<string, mixed>|null */
    private static ?array $memo = null;

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();

        if (array_key_exists($key, $all)) {
            return self::cast($all[$key]);
        }

        return config('kampusjasa.'.$key, $default);
    }

    public static function int(string $key, int $default = 0): int
    {
        return (int) self::get($key, $default);
    }

    public static function float(string $key, float $default = 0.0): float
    {
        return (float) self::get($key, $default);
    }

    public static function bool(string $key, bool $default = false): bool
    {
        return (bool) self::get($key, $default);
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        try {
            if (! Schema::hasTable('pengaturan')) {
                return self::$memo = [];
            }

            /** @var array<string, mixed> $rows */
            $rows = Cache::rememberForever(self::CACHE_KEY, function (): array {
                return DB::table('pengaturan')
                    ->pluck('nilai', 'kunci')
                    ->all();
            });

            return self::$memo = $rows;
        } catch (Throwable) {
            return self::$memo = [];
        }
    }

    public static function set(string $key, mixed $value, ?int $updatedBy = null): void
    {
        DB::table('pengaturan')->updateOrInsert(
            ['kunci' => $key],
            [
                'nilai' => is_scalar($value) || $value === null ? (string) $value : json_encode($value),
                'diubah_oleh' => $updatedBy,
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );

        self::flush();
    }

    public static function flush(): void
    {
        self::$memo = null;
        Cache::forget(self::CACHE_KEY);
    }

    private static function cast(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $trimmed = trim($value);

        if (str_starts_with($trimmed, '[') || str_starts_with($trimmed, '{')) {
            $decoded = json_decode($trimmed, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        return match (strtolower($trimmed)) {
            'true' => true,
            'false' => false,
            'null' => null,
            default => is_numeric($trimmed) ? $trimmed + 0 : $value,
        };
    }
}
