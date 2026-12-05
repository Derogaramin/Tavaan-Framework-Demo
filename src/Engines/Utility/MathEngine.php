<?php

declare(strict_types=1);

namespace Tavaan\Engines\Utility;

use Tavaan\Contracts\EngineContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Contracts\Manifest;

/**
 * موتور 59 — Math: ریاضیات (group utility، phase 199).
 *
 * جزء تک‌وظیفهٔ کاربردی هستهٔ گام ۲؛ چرخهٔ عمر قطعی register → boot → shutdown.
 * مرجع مانیفست: مانیفست بسط‌یافتهٔ رسمی در Tavaan-Docs.
 */
final class MathEngine implements EngineContract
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
            id: 'engine.math',
            version: '0.1.0',
            name: 'Math',
            persianName: 'ریاضیات',
            contract: 'EngineContract',
            layer: 0,
            phase: 199,
            group: 'utility',
            dependsOn: [],
        );
    }

    // ==== منطق کاربردی ریاضیات ====

    /** @param list<int|float> $values */
    public static function sum(array $values): int|float
    {
        return array_sum($values);
    }

    /** @param list<int|float> $values */
    public static function average(array $values): float
    {
        return $values === [] ? 0.0 : array_sum($values) / count($values);
    }

    /** @param list<int|float> $values */
    public static function clampAll(array $values, int|float $min, int|float $max): array
    {
        return array_map(static fn (int|float $v): int|float => self::clamp($v, $min, $max), $values);
    }

    public static function clamp(int|float $value, int|float $min, int|float $max): int|float
    {
        return max($min, min($max, $value));
    }
}
