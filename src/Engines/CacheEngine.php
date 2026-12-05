<?php

declare(strict_types=1);

namespace Tavaan\Engines;

use Tavaan\Contracts\CacheDriverContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\MemoryCacheDriver\MemoryCacheDriverEngine;

/**
 * موتور ۶۲ — Cache: نمایهٔ کش با زنجیرهٔ درایور و fallback (phase 240).
 *
 * درایورها به‌ترتیب اولویت خوانده می‌شوند؛ شکست درایور اول → fallback به بعدی.
 * نوشتن write-through به همهٔ درایورها (best-effort) تا fallback در خواندن همگرا بماند.
 * پیش‌فرض (بدون درایور): درایور حافظه (Memory). تکمیل درایورها در گام ۸.
 * swappable = true (طبق مانیفست رسمی).
 */
final class CacheEngine extends AbstractEngine
{
    /** نشانگر غیبت برای تمایز null ذخیره‌شده از missing. */
    public const MISS = "\x00tavaan-cache-miss\x00";

    private int $hits = 0;
    private int $misses = 0;

    /** @var list<CacheDriverContract> به‌ترتیب اولویت */
    private readonly array $drivers;

    public function __construct(CacheDriverContract ...$drivers)
    {
        $this->drivers = $drivers === [] ? [new MemoryCacheDriverEngine()] : $drivers;
    }

    public function set(string $key, mixed $value, int $ttlSeconds = 300): void
    {
        foreach ($this->drivers as $driver) {
            try {
                $driver->set($key, $value, $ttlSeconds);
            } catch (\Throwable) {
                // write-through best-effort: شکست یک درایور نوشتن بقیه را متوقف نمی‌کند
            }
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        foreach ($this->drivers as $driver) {
            try {
                if ($driver->has($key)) {
                    $this->hits++;

                    return $driver->get($key);
                }
            } catch (\Throwable) {
                // fallback به درایور بعدی
            }
        }
        $this->misses++;

        return $default;
    }

    public function has(string $key): bool
    {
        return $this->get($key, self::MISS) !== self::MISS;
    }

    public function delete(string $key): void
    {
        foreach ($this->drivers as $driver) {
            try {
                $driver->delete($key);
            } catch (\Throwable) {
                // best-effort
            }
        }
    }

    public function flush(): void
    {
        foreach ($this->drivers as $driver) {
            try {
                $driver->flush();
            } catch (\Throwable) {
                // best-effort
            }
        }
        $this->hits = 0;
        $this->misses = 0;
    }

    /** @return array{hits:int, misses:int} */
    public function stats(): array
    {
        return ['hits' => $this->hits, 'misses' => $this->misses];
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.cache', version: '0.1.0', name: 'Cache', persianName: 'حافظهٔ نهان', layer: 1, phase: 240, group: 'cache', dependsOn: []);
    }
}
