<?php

declare(strict_types=1);

namespace Tavaan\Engines\Profiler;

/**
 * نشان پروفایلر — شیء مقدار تغییرناپذیر (موتور ۹۳).
 *
 * یک نقطهٔ شروع زمان‌سنج: label، startMs (میلی‌ثانیه epoch)، startMem (بایت).
 * برای عکس‌لحظهٔ نشان‌های فعال در Profile.
 */
final readonly class ProfileMark
{
    public function __construct(
        public string $label,
        public float $startMs,
        public int $startMem,
    ) {}
}
