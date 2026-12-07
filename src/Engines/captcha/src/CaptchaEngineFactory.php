<?php

declare(strict_types=1);

namespace Tavaan\Engines\Captcha;

use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Hashing\HashingEngine;

/**
 * کارخانهٔ موتور کپچا.
 *
 * وابستگی‌ها تزریق می‌شوند: HashingEngine (HMAC)، ClockEngine (تأیید انقضا با
 * nowUtc)، و کلید سرور (رشتهٔ غیرخالی از Secret/Config — نه وابستگی موتوری،
 * ظرف آن را در بوت از Secret::required('captcha.secret') می‌گیرد).
 */
final class CaptchaEngineFactory
{
    public static function create(
        HashingEngine $hashing,
        ClockEngine $clock,
        string $serverSecret,
    ): CaptchaEngine {
        return new CaptchaEngine($hashing, $clock, $serverSecret);
    }
}
