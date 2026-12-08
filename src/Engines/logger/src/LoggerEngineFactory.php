<?php

declare(strict_types=1);

namespace Tavaan\Engines\Logger;

use Tavaan\Engines\AuditTrail\Redactor;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\File\FileEngine;

/**
 * کارخانهٔ موتور ثبت (موتور ۳۳).
 *
 * ClockEngine الزامی است (مهر زمان قطعی در تست). FileEngine و Redactor
 * اختیاری‌اند: بدون FileEngine فقط درون‌حافظه‌ای؛ بدون Redactor رداکت اعمال
 * نمی‌شود (تنها در محیط‌های امن). هندلرهای اضافی (stderr/memory) قابل‌تزریق.
 *
 * @param list<LogHandlerContract> $handlers
 */
final class LoggerEngineFactory
{
    public static function create(
        ClockEngine $clock,
        ?FileEngine $file = null,
        ?Redactor $redactor = null,
        array $handlers = [],
        string $logPath = 'logs/tavaan.log',
    ): LoggerEngine {
        return new LoggerEngine($clock, $file, $redactor, $handlers, $logPath);
    }
}
