<?php

declare(strict_types=1);

namespace Tavaan\Engines\RateLimit;

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Clock\ClockEngine;

/**
 * کارخانهٔ موتور محدودیت نرخ.
 *
 * وابستگی الزامی: CacheEngine (backend شمارنده). RateLimitConfig اختیاری
 * (استراتژی fixed|sliding + پیشوند). ClockEngine اختیاری (زمان قطعی در تست
 * sliding-window). هیچ‌سازی بدون آرگومان مجاز نیست (رفع متادیفکت کارخانهٔ صفرآرگومان).
 */
final class RateLimitEngineFactory
{
    public static function create(
        CacheEngine $cache,
        RateLimitConfig $config = new RateLimitConfig(),
        ?ClockEngine $clock = null,
    ): RateLimitEngine {
        return new RateLimitEngine($cache, $config, $clock);
    }
}
