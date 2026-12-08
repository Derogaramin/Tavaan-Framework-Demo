<?php

declare(strict_types=1);

namespace Tavaan\Engines\Localization;

use Tavaan\Engines\Session\SessionEngine;

/**
 * کارخانهٔ موتور بومی‌سازی.
 *
 * پیش‌فرض‌ها (LocaleConfig جدید + بدون Session) موتور را effectively no-arg می‌سازند.
 * LocaleConfig و Session اختیاری برای ماندگاری/mذاکره قابل تزریق‌اند.
 */
final class LocalizationEngineFactory
{
    public static function create(?LocaleConfig $config = null, ?SessionEngine $session = null): LocalizationEngine
    {
        return new LocalizationEngine($config ?? new LocaleConfig(), $session);
    }
}
