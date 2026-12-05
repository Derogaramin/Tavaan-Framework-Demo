<?php

declare(strict_types=1);

namespace Tavaan\Engines\Utility;

use Tavaan\Contracts\EngineContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Contracts\Manifest;

/**
 * موتور 54 — Number: عدد (group utility، phase 170).
 *
 * جزء تک‌وظیفهٔ کاربردی هستهٔ گام ۲؛ چرخهٔ عمر قطعی register → boot → shutdown.
 * مرجع مانیفست: مانیفست بسط‌یافتهٔ رسمی در Tavaan-Docs.
 */
final class NumberEngine implements EngineContract
{
    private string $state = LifecycleContract::STATE_NEW;

    public function register(): void
    {
        $this->state = LifecycleContract::STATE_REGISTERED;
    }

    public function boot(): void
    {
        $this->state = LifecycleContract::STATE_BOOTED;
    }

    public function shutdown(): void
    {
        $this->state = LifecycleContract::STATE_SHUTDOWN;
    }

    public function state(): string
    {
        return $this->state;
    }

    public function isHealthy(): bool
    {
        return $this->state === LifecycleContract::STATE_BOOTED;
    }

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
            dependsOn: [],
        );
    }

    // ==== منطق کاربردی عدد ====

    public static function clamp(int|float $value, int|float $min, int|float $max): int|float
    {
        return max($min, min($max, $value));
    }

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
