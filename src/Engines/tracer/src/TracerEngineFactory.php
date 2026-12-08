<?php

declare(strict_types=1);

namespace Tavaan\Engines\Tracer;

use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Logger\LoggerEngine;
use Tavaan\Engines\Ulid\UlidEngine;

/**
 * کارخانهٔ موتور ردیاب (موتور ۳۵).
 *
 * LoggerEngine الزامی است (هدایت span به لاگ). ClockEngine، UlidEngine و
 * Sampler اختیاری‌اند. بدون UlidEngine، شناسه‌ها hex تصادفی ۳۲-بیت‌اند (تضمین
 * یکتایی در فرایند، ولی نه مرتب زمانی).
 */
final class TracerEngineFactory
{
    public static function create(
        LoggerEngine $logger,
        ?ClockEngine $clock = null,
        ?UlidEngine $ulid = null,
        ?Sampler $sampler = null,
    ): TracerEngine {
        return new TracerEngine($logger, $clock, $ulid, $sampler);
    }
}
