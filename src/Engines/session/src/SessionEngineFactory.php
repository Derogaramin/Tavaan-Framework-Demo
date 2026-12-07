<?php

declare(strict_types=1);

namespace Tavaan\Engines\Session;

use Tavaan\Engines\CacheEngine;

/**
 * کارخانهٔ موتور نشست.
 *
 * وابستگی‌ها تزریق می‌شوند: CacheEngine (backend بار نشست) و SessionConfig
 * (پارامترهای امنیتی کوکی). هیچ‌سازی بدون آرگومان مجاز نیست (رفع متادیفکت
 * کارخانهٔ صفرآرگومان).
 */
final class SessionEngineFactory
{
    public static function create(
        CacheEngine $cache,
        SessionConfig $config = new SessionConfig(),
    ): SessionEngine {
        return new SessionEngine($cache, $config);
    }
}
