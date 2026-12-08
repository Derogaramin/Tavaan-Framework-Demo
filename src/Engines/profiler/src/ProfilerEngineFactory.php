<?php

declare(strict_types=1);

namespace Tavaan\Engines\Profiler;

use Tavaan\Engines\Config;
use Tavaan\Engines\Clock\ClockEngine;

/**
 * کارخانهٔ موتور پروفایلر (موتور ۹۳).
 *
 * هر دو وابستگی اختیاری‌اند: بدون Config، enabled=true (زمینهٔ توسعه)؛ با Config،
 * `profiler.enabled` (پیش‌فرض false) احترام می‌شود.
 */
final class ProfilerEngineFactory
{
    public static function create(
        ?Config $config = null,
        ?ClockEngine $clock = null,
    ): ProfilerEngine {
        return new ProfilerEngine($config, $clock);
    }
}
