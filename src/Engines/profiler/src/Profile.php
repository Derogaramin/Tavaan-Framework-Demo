<?php

declare(strict_types=1);

namespace Tavaan\Engines\Profiler;

/**
 * عکس‌لحظهٔ پروفایلر — شیء مقدار تغییرناپذیر (موتور ۹۳).
 *
 * نشان‌های فعال + تجمیع هر برچسب + حافظهٔ اوج. برای گزارش کامل یک نشست پروفایل.
 *
 * @param list<ProfileMark> $marks
 * @param list<Aggregate> $aggregates
 */
final readonly class Profile
{
    public function __construct(
        public array $marks,
        public array $aggregates,
        public int $peakMemory,
    ) {}
}
