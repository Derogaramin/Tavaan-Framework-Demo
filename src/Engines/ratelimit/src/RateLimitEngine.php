<?php

declare(strict_types=1);

namespace Tavaan\Engines\RateLimit;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Clock\ClockEngine;

/**
 * موتور ۲۷ — Rate Limit: محدودیت نرخ (phase 360، security).
 *
 * دو استراتژی: 'fixed' (پنجرهٔ ثابت با شمارنده + window_end) و 'sliding'
 * (پنجرهٔ لغزان با فهرست مهرهای زمانی و هرس بازگشتی). clear برای بازنشانی
 * شمارنده (استفاده از Auth پس از ورود موفق). پیشوند کلید قابل‌پیکربندی.
 *
 * وابستگی: engine.cache.
 */
final class RateLimitEngine extends AbstractEngine
{
    public function __construct(
        private readonly CacheEngine $cache,
        private readonly RateLimitConfig $config = new RateLimitConfig(),
        private readonly ?ClockEngine $clock = null,
    ) {}

    /** @return array{allowed:bool, remaining:int, retryAfter:int} */
    public function attempt(string $key, int $limit, int $windowSeconds): array
    {
        return $this->config->strategy === RateLimitConfig::STRATEGY_SLIDING
            ? $this->attemptSliding($key, $limit, $windowSeconds)
            : $this->attemptFixed($key, $limit, $windowSeconds);
    }

    /** اجبار؛ گذشتن از حد = استثنای RateLimit. */
    public function enforce(string $key, int $limit, int $windowSeconds): void
    {
        $result = $this->attempt($key, $limit, $windowSeconds);
        if (!$result['allowed']) {
            \Tavaan\Exception\Access\RateLimit::raise(
                'از حد مجاز گذشت — rate limit exceeded: ' . $key . ' (تلاش بعدی پس از ' . $result['retryAfter'] . ' ثانیه)',
                ['key' => $key, 'retryAfter' => $result['retryAfter']],
            );
        }
    }

    /** بازنشانی شمارنده (پس از ورود موفق — Auth::clear). */
    public function clear(string $key): void
    {
        $this->cache->delete($this->config->prefix . $key);
    }

    protected function isHealthyCheck(): bool
    {
        return $this->cache !== null;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.rate-limit',
            version: '0.1.0',
            name: 'Rate Limit',
            persianName: 'محدودیت نرخ',
            layer: 2,
            phase: 360,
            group: 'security',
            dependsOn: ['engine.cache'],
        );
    }

    /** @return array{allowed:bool, remaining:int, retryAfter:int} */
    private function attemptFixed(string $key, int $limit, int $windowSeconds): array
    {
        $cacheKey = $this->config->prefix . $key;
        $now = $this->now();
        $bucket = $this->cache->get($cacheKey);
        if (!is_array($bucket) || (($bucket['window_end'] ?? 0) <= $now)) {
            $bucket = ['count' => 0, 'window_end' => $now + $windowSeconds];
        }
        $bucket['count']++;
        $ttl = max(1, (int) $bucket['window_end'] - $now);
        $this->cache->set($cacheKey, $bucket, $ttl);
        $allowed = $bucket['count'] <= $limit;

        return [
            'allowed' => $allowed,
            'remaining' => max(0, $limit - $bucket['count']),
            'retryAfter' => $allowed ? 0 : $ttl,
        ];
    }

    /** @return array{allowed:bool, remaining:int, retryAfter:int} */
    private function attemptSliding(string $key, int $limit, int $windowSeconds): array
    {
        $cacheKey = $this->config->prefix . $key;
        $now = $this->now();
        $timestamps = $this->cache->get($cacheKey);
        $timestamps = is_array($timestamps) ? $timestamps : [];
        $timestamps = array_values(array_filter(
            $timestamps,
            static fn (mixed $t): bool => is_int($t) && $t > $now - $windowSeconds,
        ));
        $timestamps[] = $now;
        $this->cache->set($cacheKey, $timestamps, $windowSeconds);
        $count = count($timestamps);
        $allowed = $count <= $limit;
        $oldest = $timestamps[0] ?? $now;
        $retryAfter = $allowed ? 0 : max(1, $windowSeconds - ($now - $oldest));

        return [
            'allowed' => $allowed,
            'remaining' => max(0, $limit - $count),
            'retryAfter' => $retryAfter,
        ];
    }

    /** زمان جاری (ثانیه): ClockEngine تزریق‌شده در صورت وجود (قطعی در تست). */
    private function now(): int
    {
        return $this->clock !== null ? $this->clock->nowUtc()->getTimestamp() : time();
    }
}
