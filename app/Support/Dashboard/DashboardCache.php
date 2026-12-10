<?php

namespace App\Support\Dashboard;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Short-lived cache for the heavy dashboard statistics (widget data and the item / dokter modals), so
 * reopening a modal or reloading the dashboard does not run every query again. Only for numbers that do not
 * depend on who is looking (the permission check runs before, outside the cache). A period that includes
 * today keeps its numbers 5 minutes; a period that has ended keeps them 6 hours (old invoices rarely change).
 * Any cache failure (missing cache table, value that cannot be serialized) just computes without caching.
 */
class DashboardCache
{
    /** Bump to drop every cached value after a change in how the numbers are computed */
    private const VERSION = 6;

    /** Counter in every key: flush() raises it, so nothing cached before is read again */
    private const GEN_KEY = 'dash:gen';

    /** Drop every cached dashboard value, e.g. after a revenue target is saved (old entries just expire) */
    public static function flush(): void
    {
        try {
            Cache::forever(self::GEN_KEY, (int) Cache::get(self::GEN_KEY, 0) + 1);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function remember(string $name, array $parts, Carbon $periodEnd, callable $compute): mixed
    {
        try {
            $gen = (int) Cache::get(self::GEN_KEY, 0);
        } catch (\Throwable $e) {
            return $compute();
        }
        $key = 'dash:v' . self::VERSION . ':g' . $gen . ':' . $name . ':' . md5(json_encode($parts));
        $ttl = $periodEnd->copy()->endOfDay()->lt(Carbon::now()) ? now()->addHours(6) : now()->addMinutes(5);

        try {
            $hit = Cache::get($key);
            if ($hit !== null) {
                return $hit;
            }
        } catch (\Throwable $e) {
            return $compute();
        }

        $value = $compute();
        try {
            Cache::put($key, $value, $ttl);
        } catch (\Throwable $e) {
            report($e);
        }

        return $value;
    }
}
