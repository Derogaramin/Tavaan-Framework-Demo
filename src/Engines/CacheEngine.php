<?php

declare(strict_types=1);

namespace Tavaan\Engines;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۶۱ — Cache: حافظهٔ نهان درون‌حافظه‌ای با TTL (phase 240).
 *
 * نسخهٔ حداقلی برای وابستگی‌های session/rate-limit/metrics؛ تکمیل در گام ۸.
 * swappable = true (طبق مانیفست رسمی).
 */
final class CacheEngine extends AbstractEngine
{
    /** @var array<string, array{value:mixed, expires:int}> */
    private array $items = [];
    private int $hits = 0;
    private int $misses = 0;

    public function set(string $key, mixed $value, int $ttlSeconds = 300): void
    {
        $this->items[$key] = ['value' => $value, 'expires' => time() + $ttlSeconds];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $item = $this->items[$key] ?? null;
        if ($item === null || $item['expires'] < time()) {
            $this->misses++;
            unset($this->items[$key]);

            return $default;
        }
        $this->hits++;

        return $item['value'];
    }

    public function has(string $key): bool
    {
        return $this->get($key, \Tavaan\Engines\CacheEngine::MISS) !== self::MISS;
    }

    public function delete(string $key): void
    {
        unset($this->items[$key]);
    }

    public function flush(): void
    {
        $this->items = [];
    }

    /** @return array{hits:int, misses:int} */
    public function stats(): array
    {
        return ['hits' => $this->hits, 'misses' => $this->misses];
    }

    public const MISS = "\x00tavaan-cache-miss\x00";

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.cache', version: '0.1.0', name: 'Cache', persianName: 'حافظهٔ نهان', layer: 1, phase: 240, group: 'cache', dependsOn: []);
    }
}
