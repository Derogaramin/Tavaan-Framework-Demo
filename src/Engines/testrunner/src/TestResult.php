<?php

declare(strict_types=1);

namespace Tavaan\Engines\TestRunner;

/**
 * شیء مقدار نتیجهٔ یک تست — تغییرناپذیر.
 *
 * نام، موفقیت/شکست، پیام، مدت‌زمان (ms)، و مکان فایل/خط فراخوان را نگه می‌دارد
 * تا گزارش ساختاریافتهٔ CI (toJson) و گزارش بومی (report) ساخته شود.
 */
final readonly class TestResult
{
    public function __construct(
        public string $name,
        public bool $ok,
        public string $message = '',
        public float $durationMs = 0.0,
        public string $file = '',
        public int $line = 0,
    ) {
    }
}
