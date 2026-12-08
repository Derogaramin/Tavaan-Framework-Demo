<?php

declare(strict_types=1);

namespace Tavaan\Engines\Metrics;

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Clock\ClockEngine;

/**
 * کارخانهٔ موتور سنجه‌ها (موتور ۳۴).
 *
 * هر دو وابستگی اختیاری‌اند: با CacheEngine شمارنده‌ها توزیع‌شدهpersist می‌شوند
 * (دو نمونه با کش مشترک → همگرا)؛ بدون کش، درون‌حافظه‌ای. ClockEngine برای
 * مهر زمان عکس‌لحظه (آینده).
 */
final class MetricsEngineFactory
{
    public static function create(
        ?CacheEngine $cache = null,
        ?ClockEngine $clock = null,
    ): MetricsEngine {
        return new MetricsEngine($cache, $clock);
    }
}
