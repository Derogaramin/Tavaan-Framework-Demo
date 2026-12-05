<?php

declare(strict_types=1);

namespace Tavaan\Engines\RateLimit;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۲۷ — Rate Limit: پنجرهٔ ثابت (phase 360، security).
 *
 * شمارندهٔ پنجرهٔ ثابت روی Cache؛ گذشتن از حد = استثنای RateLimit.
 * وابستگی: engine.cache.
 */
final class RateLimitEngine extends AbstractEngine
{
    public function __construct(private readonly \Tavaan\Engines\CacheEngine $cache)
    {
    }

    /** @return array{allowed:bool, remaining:int, retryAfter:int} */
    public function attempt(string $key, int $limit, int $windowSeconds): array
    {
        $bucket = $this->cache->get('rl:' . $key);
        $now = time();
        if (!is_array($bucket) || (($bucket['window_end'] ?? 0) <= $now)) {
            $bucket = ['count' => 0, 'window_end' => $now + $windowSeconds];
        }
        $bucket['count']++;
        $ttl = max(1, (int) $bucket['window_end'] - $now);
        $this->cache->set('rl:' . $key, $bucket, $ttl);
        $allowed = $bucket['count'] <= $limit;

        return [
            'allowed' => $allowed,
            'remaining' => max(0, $limit - $bucket['count']),
            'retryAfter' => $allowed ? 0 : $ttl,
        ];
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

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.rate-limit', version: '0.1.0', name: 'Rate Limit', persianName: 'محدودیت نرخ', layer: 2, phase: 360, group: 'security', dependsOn: ['engine.cache']);
    }
}
