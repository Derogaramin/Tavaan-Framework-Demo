<?php

declare(strict_types=1);

namespace Tavaan\Engines\Math;

/**
 * آمار توصیفی یک مجموعهٔ عددی — تغییرناپذیر.
 *
 * برای گزارش‌گیری و تست قطعی بدون وابستگی مستقیم به MathEngine.
 */
final readonly class MathStats
{
    public function __construct(
        public int $count,
        public int|float $sum,
        public float $average,
        public int|float|null $min,
        public int|float|null $max,
    ) {
    }

    /** @param list<int|float> $values */
    public static function from(array $values): self
    {
        if ($values === []) {
            return new self(0, 0, 0.0, null, null);
        }

        return new self(
            count($values),
            array_sum($values),
            array_sum($values) / count($values),
            min($values),
            max($values),
        );
    }
}
