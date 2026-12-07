<?php

declare(strict_types=1);

namespace Tavaan\Engines\Csrf;

use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Session\SessionEngine;

/**
 * کارخانهٔ موتور CSRF.
 *
 * وابستگی‌ها تزریق می‌شوند: SessionEngine (ذخیرهٔ توکن) و ClockEngine (تأیید
 * TTL با nowUtc برای تست قطعی) و CsrfConfig اختیاری (singleUse + ttl). هیچ‌سازی
 * بدون آرگومان مجاز نیست (رفع متادیفکت کارخانهٔ صفرآرگومان).
 */
final class CsrfEngineFactory
{
    public static function create(
        SessionEngine $session,
        ClockEngine $clock,
        CsrfConfig $config = new CsrfConfig(),
    ): CsrfEngine {
        return new CsrfEngine($session, $clock, $config);
    }
}
