<?php

declare(strict_types=1);

namespace Tavaan\Engines\Number;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور 54 — Number: عدد (group utility، phase 170).
 *
 * جزء تک‌وظیفهٔ کاربردی هستهٔ گام ۲؛ چرخهٔ عمر قطعی register → boot → shutdown
 * از طریق AbstractEngine. مرجع مانیفست: مانیفست بسط‌یافتهٔ رسمی در Tavaan-Docs.
 */
final class NumberEngine extends AbstractEngine
{
    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.number',
            version: '0.1.0',
            name: 'Number',
            persianName: 'عدد',
            contract: 'EngineContract',
            layer: 0,
            phase: 170,
            group: 'utility',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }

    // ==== منطق کاربردی عدد ====

    /**
     * منبع یکپارچهٔ clamp برای کل گام ۲ — MathEngine::clamp به این متد واگذار می‌کند.
     * مقدار را در بازهٔ [$min, $max] نگه می‌دارد.
     */
    public static function clamp(int|float $value, int|float $min, int|float $max): int|float
    {
        return max($min, min($max, $value));
    }

    /**
     * آیا مقدار در بازهٔ [$min, $max] است؟
     *
     * شمول两端 Inclusivity: هر دو مرز inclusive (بسته)؛ یعنی $min و $max خودشان
     * درون بازه به‌شمار می‌آیند (value >= min && value <= max).
     */
    public static function between(int|float $value, int|float $min, int|float $max): bool
    {
        return $value >= $min && $value <= $max;
    }

    /** درصد با محافظت از تقسیم بر صفر. */
    public static function percent(int|float $part, int|float $total): float
    {
        return $total == 0 ? 0.0 : ($part / $total) * 100;
    }

    /** گرد به تعداد رقم اعشار. */
    public static function roundTo(int|float $value, int $precision = 0): float
    {
        return round($value, $precision);
    }

    public static function isEven(int $value): bool
    {
        return $value % 2 === 0;
    }
}
