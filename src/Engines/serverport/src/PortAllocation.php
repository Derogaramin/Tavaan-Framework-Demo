<?php

declare(strict_types=1);

namespace Tavaan\Engines\ServerPort;

/**
 * شیء مقدار تخصیص پورت — تغییرناپذیر.
 *
 * نتیجهٔ findFree: میزبان، پورت، پرچم بسته‌شدن موفق، و شناسهٔ سوکت (پس از
 * بستن −۱). برای آزمون قطعی و گزارش ساختاریافتهٔ در دسترس‌بودن پورت.
 */
final readonly class PortAllocation
{
    public function __construct(
        public string $host,
        public int $port,
        public bool $bound,
        public int $socketResourceId = -1,
    ) {
    }
}
