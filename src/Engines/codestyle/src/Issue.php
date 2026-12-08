<?php

declare(strict_types=1);

namespace Tavaan\Engines\CodeStyle;

/**
 * نقض سبک کد — شیء مقدار تغییرناپذیر (موتور ۹۰).
 *
 * یک نقض PSR-12: rule، line، column، message (دوزبانه). برای گزارش ساختاریافته.
 */
final readonly class Issue
{
    public function __construct(
        public string $rule,
        public int $line,
        public int $column,
        public string $message,
    ) {}
}
