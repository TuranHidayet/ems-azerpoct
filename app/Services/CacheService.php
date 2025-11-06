<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CacheService
{
    /**
     * Modelə aid bütün cache-ləri silmək
     * (məs. user, order, invoice)
     */
    public static function clearByPrefix(string $prefix): void
    {
        $cacheKeys = Cache::get("{$prefix}_cache_keys", []);

        if (!empty($cacheKeys)) {
            foreach ($cacheKeys as $key) {
                Cache::forget($key);
            }
            Cache::forget("{$prefix}_cache_keys");
            Log::info("Cache təmizləndi: prefix={$prefix}");
        }
    }

    /**
     * Yeni cache key-i siyahıya əlavə et
     */
    public static function trackKey(string $prefix, string $key): void
    {
        $cacheKeys = Cache::get("{$prefix}_cache_keys", []);
        if (!in_array($key, $cacheKeys)) {
            $cacheKeys[] = $key;
            Cache::put("{$prefix}_cache_keys", $cacheKeys, 3600);
        }
    }
}
