<?php

declare(strict_types=1);

namespace Tavaan\Engines\Math;

/**
 * قرارداد گزینه‌های موتور ریاضیات — عملیات پایهٔ قابل‌اتکا.
 */
interface MathOptionsContract
{
    /** @param list<int|float> $values */
    public static function sum(array $values): int|float;

    /** @param list<int|float> $values */
    public static function average(array $values): float;

    public static function clamp(int|float $value, int|float $min, int|float $max): int|float;
}
