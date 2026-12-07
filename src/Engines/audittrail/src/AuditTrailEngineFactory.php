<?php

declare(strict_types=1);

namespace Tavaan\Engines\AuditTrail;

use Tavaan\Engines\Audit\AuditEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\Logger\LoggerEngine;

/**
 * کارخانهٔ موتور رد ممیزی.
 *
 * وابستگی‌های الزامی: HashingEngine (هش زنجیره) و ClockEngine (مهر زمان قطعی).
 * وابستگی‌های اختیاری: LoggerEngine (هدایت)، AuditEngine (mirror)، FileEngine
 * (پایدارسازی append-only)، Redactor (پنهان‌کردن بار حساس).
 */
final class AuditTrailEngineFactory
{
    public static function create(
        HashingEngine $hashing,
        ClockEngine $clock,
        ?LoggerEngine $logger = null,
        ?AuditEngine $audit = null,
        ?FileEngine $file = null,
        ?Redactor $redactor = null,
    ): AuditTrailEngine {
        return new AuditTrailEngine($hashing, $clock, $logger, $audit, $file, $redactor);
    }
}
