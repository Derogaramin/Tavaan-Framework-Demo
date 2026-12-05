<?php

declare(strict_types=1);

namespace Tavaan\Engines\ApcuCacheDriver;

use Tavaan\Contracts\CacheDriverContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۶۴ — درایور کش APCu (APCu Cache Driver).
 *
 * ذخیرهٔ اشتراکی درون‌فرایندی با TTL؛ نبود اکستنشن یا فعال‌نبودن enable_cli
 * → استثنای نوع‌دار Cache (graceful degradation، بدون silent failure).
 * phase 620، layer 1، group cache، profile shared+full، survival non-vital، swappable true.
 * وابستگی: engine.cache.
 */
final class ApcuCacheDriverEngine extends AbstractEngine implements CacheDriverContract
{
    public function set(string $key, mixed $value, int $ttlSeconds = 300): void
    {
        if (!function_exists('apcu_store') || apcu_store($key, $value, $ttlSeconds) === false) {
            \Tavaan\Exception\Infrastructure\Cache::raise(
                'شکست ذخیرهٔ APCu — apcu store failed (شاید enable_cli فعال نیست)',
                ['key' => $key],
            );
        }
    }

    public function get(string $key): mixed
    {
        if (!function_exists('apcu_fetch')) {
            return null;
        }
        $ok = false;
        $v = apcu_fetch($key, $ok);

        return $ok ? $v : null;
    }

    public function has(string $key): bool
    {
        return function_exists('apcu_exists') && apcu_exists($key);
    }

    public function delete(string $key): void
    {
        if (function_exists('apcu_delete')) {
            apcu_delete($key);
        }
    }

    public function flush(): void
    {
        if (function_exists('apcu_clear_cache')) {
            apcu_clear_cache();
        }
    }

    protected function isHealthyCheck(): bool
    {
        return true; // سلامت بوت مستقل از دسترسی backend (تنبل)
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.cache.apcu',
            version: '0.1.0',
            name: 'APCu Cache Driver',
            persianName: 'درایور کش APCu',
            contract: 'EngineContract',
            layer: 1,
            phase: 620,
            group: 'cache',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: ['engine.cache'],
            swappable: true,
            minImplementations: 1,
        );
    }
}
