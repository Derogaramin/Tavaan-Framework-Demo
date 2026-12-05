<?php

declare(strict_types=1);

namespace Tavaan\Engines\RedisCacheDriver;

use Tavaan\Contracts\CacheDriverContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۶۵ — درایور کش Redis (Redis Cache Driver، فقط پروفایل full).
 *
 * اتصال تنبل به Redis؛ نبود سرور = استثنای نوع‌دار Cache (graceful).
 * phase 630، layer 2، group cache، profile full، survival non-vital، swappable true.
 * وابستگی: engine.cache.
 */
final class RedisCacheDriverEngine extends AbstractEngine implements CacheDriverContract
{
    private ?\Redis $redis = null;

    public function __construct(
        private readonly string $host = '127.0.0.1',
        private readonly int $port = 6379,
        private readonly float $timeout = 1.0,
    ) {
    }

    private function redis(): \Redis
    {
        if ($this->redis !== null) {
            return $this->redis;
        }
        if (!class_exists(\Redis::class)) {
            \Tavaan\Exception\Infrastructure\Cache::raise('اکستنشن Redis موجود نیست — redis extension missing', ['host' => $this->host]);
        }
        $r = new \Redis();
        try {
            $r->connect($this->host, $this->port, $this->timeout);
        } catch (\Throwable $e) {
            \Tavaan\Exception\Infrastructure\Cache::raise(
                'اتصال Redis شکست خورد — redis connect failed: ' . $e->getMessage(),
                ['host' => $this->host, 'port' => $this->port],
                $e,
            );
        }
        $this->redis = $r;

        return $r;
    }

    public function set(string $key, mixed $value, int $ttlSeconds = 300): void
    {
        $payload = is_array($value) || is_object($value)
            ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            : $value;
        $this->redis()->setex($key, max(1, $ttlSeconds), $payload);
    }

    public function get(string $key): mixed
    {
        $v = $this->redis()->get($key);

        return $v === false ? null : $v;
    }

    public function has(string $key): bool
    {
        return (bool) $this->redis()->exists($key);
    }

    public function delete(string $key): void
    {
        $this->redis()->del($key);
    }

    public function flush(): void
    {
        $this->redis()->flushDb();
    }

    protected function isHealthyCheck(): bool
    {
        return true; // سلامت بوت مستقل از دسترسی backend (تنبل)
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.cache.redis',
            version: '0.1.0',
            name: 'Redis Cache Driver',
            persianName: 'درایور کش Redis',
            contract: 'EngineContract',
            layer: 2,
            phase: 630,
            group: 'cache',
            profile: ['full'],
            survival: 'non-vital',
            dependsOn: ['engine.cache'],
            swappable: true,
            minImplementations: 1,
        );
    }
}
