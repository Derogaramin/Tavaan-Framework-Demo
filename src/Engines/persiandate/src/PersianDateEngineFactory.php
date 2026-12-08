<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianDate;

use Tavaan\Engines\Clock\ClockEngine;

/**
 * کارخانهٔ موتور تقویم جلالی — ClockEngine تزریق می‌شود (di، freezable برای تست).
 */
final class PersianDateEngineFactory
{
    public static function create(ClockEngine $clock): PersianDateEngine
    {
        return new PersianDateEngine($clock);
    }
}
