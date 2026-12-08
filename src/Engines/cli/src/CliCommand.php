<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cli;

/**
 * شیء مقدار یک دستور ثبت‌شده — تغییرناپذیر.
 *
 * نام، توضیحات دوزبانه، گرداننده (callable)، مشخصهٔ آرگومان‌ها، و پرچم
 * مخفی‌بودن (برای --help) را نگه می‌دارد. گرداننده CliArgs دریافت می‌کند و
 * int|null برمی‌گرداند (کد خروج).
 */
final readonly class CliCommand
{
    /**
     * @param callable(CliArgs): (int|null) $handler
     * @param array<string, string> $argSpec نام گزینه → توضیح
     */
    public function __construct(
        public string $name,
        public string $description,
        public mixed $handler,
        public array $argSpec = [],
        public bool $hidden = false,
    ) {
    }
}
