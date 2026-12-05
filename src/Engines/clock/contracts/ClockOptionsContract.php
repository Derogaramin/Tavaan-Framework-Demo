<?php

declare(strict_types=1);

namespace Tavaan\Engines\Clock;

/**
 * قرارداد گزینه‌های موتور ساعت — توانمندی‌های زمانی قابل‌اتکا.
 */
interface ClockOptionsContract
{
    public function now(): \DateTimeImmutable;

    public function timestamp(): int;

    public function isFrozen(): bool;
}
