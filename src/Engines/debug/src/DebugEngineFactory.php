<?php

declare(strict_types=1);

namespace Tavaan\Engines\Debug;

use Tavaan\Engines\AuditTrail\Redactor;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Config;

/**
 * کارخانهٔ موتور دیباگ (موتور ۹۲).
 *
 * همهٔ وابستگی‌ها اختیاری‌اند: بدون Config، enabled=true فرض می‌شود (زمینهٔ
 * توسعه)؛ با Config، `debug.enabled` (پیش‌فرض false) احترام می‌شود. Redactor
 * برای پنهان‌کردن کلیدهای حساس در dump.
 */
final class DebugEngineFactory
{
    public static function create(
        ?Config $config = null,
        ?ClockEngine $clock = null,
        ?Redactor $redactor = null,
    ): DebugEngine {
        return new DebugEngine($config, $clock, $redactor);
    }
}
