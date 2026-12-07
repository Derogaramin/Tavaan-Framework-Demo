<?php

declare(strict_types=1);

namespace Tavaan\Engines\SecurityMonitor;

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Config;
use Tavaan\Engines\Logger\LoggerEngine;

/**
 * کارخانهٔ موتور پایش امنیتی.
 *
 * وابستگی الزامی: Config (آستانه/پنجره از پیکربندی). وابستگی‌های اختیاری:
 * CacheEngine (شمارنده‌های پنجره‌ای پایدار)، LoggerEngine (هشدار red)،
 * ClockEngine (زمان قطعی در تست). هیچ‌سازی بدون آرگومان مجاز نیست (رفع متادیفکت
 * کارخانهٔ صفرآرگومان).
 */
final class SecurityMonitorEngineFactory
{
    public static function create(
        Config $config,
        ?CacheEngine $cache = null,
        ?LoggerEngine $logger = null,
        ?ClockEngine $clock = null,
    ): SecurityMonitorEngine {
        return new SecurityMonitorEngine($config, $cache, $logger, $clock);
    }
}
