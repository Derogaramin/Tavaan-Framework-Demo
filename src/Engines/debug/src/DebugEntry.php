<?php

declare(strict_types=1);

namespace Tavaan\Engines\Debug;

/**
 * رکورد دیباگ — شیء مقدار تغییرناپذیر (موتور ۹۲).
 *
 * یک خروجی dump/log ضبط‌شده: label، content (رشتهٔ dump امن با عمق محدود)،
 * at (ISO-8601). برای بازرسی ساختاریافتهٔ ورودی‌های دیباگ.
 */
final readonly class DebugEntry
{
    public function __construct(
        public string $label,
        public string $content,
        public string $at,
    ) {}
}
