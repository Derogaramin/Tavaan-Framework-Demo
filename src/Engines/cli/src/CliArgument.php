<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cli;

/**
 * شیء مقدار یک آرگومان تجزیه‌شده — تغییرناپذیر.
 *
 * نوع (flag/opt/positional)، نام، و مقدار یک توکن CLI را پس از تجزیه نگه
 * می‌دارد تا گزارش‌سازی و آزمون قطعی ممکن شود.
 */
final readonly class CliArgument
{
    public function __construct(
        public string $type,
        public string $name,
        public mixed $value = null,
    ) {
    }
}
