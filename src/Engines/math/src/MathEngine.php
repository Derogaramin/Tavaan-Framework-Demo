<?php

declare(strict_types=1);

namespace Tavaan\Engines\Math;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Number\NumberEngine;

/**
 * موتور 59 — Math: ریاضیات (group utility، phase 199).
 *
 * جزء تک‌وظیفهٔ کاربردی هستهٔ گام ۲؛ چرخهٔ عمر قطعی register → boot → shutdown
 * از طریق AbstractEngine. مرجع مانیفست: مانیفست بسط‌یافتهٔ رسمی در Tavaan-Docs.
 */
final class MathEngine extends AbstractEngine
{
    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.math',
            version: '0.1.0',
            name: 'Math',
            persianName: 'ریاضیات',
            contract: 'EngineContract',
            layer: 0,
            phase: 199,
            group: 'utility',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }

    // ==== منطق کاربردی ریاضیات ====

    /** @param list<int|float> $values */
    public static function sum(array $values): int|float
    {
        self::assertNumeric($values);

        return array_sum($values);
    }

    /** @param list<int|float> $values */
    public static function average(array $values): float
    {
        self::assertNumeric($values);

        return $values === [] ? 0.0 : array_sum($values) / count($values);
    }

    /** @param list<int|float> $values @return list<int|float> */
    public static function clampAll(array $values, int|float $min, int|float $max): array
    {
        return array_map(
            static fn (int|float $v): int|float => NumberEngine::clamp($v, $min, $max),
            $values,
        );
    }

    /**
     * نسخهٔ واگذارشده به منبع یکپارچه — NumberEngine::clamp.
     * تکرار ممنوع؛ این متد فقط پلِ API است.
     */
    public static function clamp(int|float $value, int|float $min, int|float $max): int|float
    {
        return NumberEngine::clamp($value, $min, $max);
    }

    /** @param list<mixed> $values */
    private static function assertNumeric(array $values): void
    {
        foreach ($values as $i => $v) {
            if (!is_int($v) && !is_float($v)) {
                throw new \InvalidArgumentException(sprintf(
                    'عنصر غیرعددی در ورودی — non-numeric element at index %d (%s)',
                    $i,
                    get_debug_type($v),
                ));
            }
        }
    }
}
