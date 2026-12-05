<?php

declare(strict_types=1);

namespace Tavaan\Engines\MemoryCacheDriver;

use Tavaan\Contracts\CacheDriverContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۶۶ — درایور کش حافظه (Memory Cache Driver).
 *
 * ذخیرهٔ درون‌حافظه‌ای با TTL و انقضای تنبل؛ group cache، phase 640، layer 1.
 * profile: shared+full · survival: vital · swappable: true.
 * وابستگی: engine.cache (درایورِ نمایهٔ Cache).
 */
final class MemoryCacheDriverEngine extends AbstractEngine implements CacheDriverContract
{
    /** @var array<string, array{value:mixed, expires:int}> */
    private array $items = [];

    public function set(string $key, mixed $value, int $ttlSeconds = 300): void
    {
        // TTL منفی → انقضای فوری (expires در گذشته); صفر یا مثبت → زمان‌دار.
        $this->items[$key] = ['value' => $value, 'expires' => time() + $ttlSeconds];
    }

    public function get(string $key): mixed
    {
        return $this->has($key) ? $this->items[$key]['value'] : null;
    }

    public function has(string $key): bool
    {
        if (!isset($this->items[$key])) {
            return false;
        }
        if ($this->items[$key]['expires'] < time()) {
            unset($this->items[$key]);

            return false;
        }

        return true;
    }

    public function delete(string $key): void
    {
        unset($this->items[$key]);
    }

    public function flush(): void
    {
        $this->items = [];
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.cache.memory',
            version: '0.1.0',
            name: 'Memory Cache Driver',
            persianName: 'درایور کش حافظه',
            contract: 'EngineContract',
            layer: 1,
            phase: 640,
            group: 'cache',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: ['engine.cache'],
            swappable: true,
            minImplementations: 1,
        );
    }
}
