<?php

declare(strict_types=1);

namespace Tavaan\Engines\TestRunner;

/**
 * شیء مقدار خلاصهٔ اجرای تست — تغییرناپذیر.
 *
 * شمارش کل/گذشته/شکست‌خورده/رد‌شده، تعداد سنجش‌ها، و مدت‌زمان کل را نگه
 * می‌دارد تا دروازهٔ CI و گزارش نهایی ساختاریافته ساخته شود.
 */
final readonly class TestSummary
{
    public function __construct(
        public int $total,
        public int $passed,
        public int $failed,
        public int $skipped,
        public int $assertions,
        public float $durationMs,
    ) {
    }

    public function isGreen(): bool
    {
        return $this->failed === 0;
    }
}
