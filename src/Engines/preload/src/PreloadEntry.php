<?php

declare(strict_types=1);

namespace Tavaan\Engines\Preload;

/**
 * شیء مقدار یک مدخل پیش‌بارگذاری — تغییرناپذیر.
 *
 * نام کلاس، مسیر نسبی فایل (نسبت به ریشهٔ FileEngine)، و حالت (compile پیش‌فرض
 * امن؛ require برای بارگذاری کامل). مسیر همواره اعتبارسنجی‌شدهٔ درون‌ریشه است.
 */
final readonly class PreloadEntry
{
    public const MODE_COMPILE = 'compile';
    public const MODE_REQUIRE = 'require';

    public function __construct(
        public string $class,
        public string $file,
        public string $mode = self::MODE_COMPILE,
    ) {
    }
}
