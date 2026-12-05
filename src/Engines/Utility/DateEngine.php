<?php

declare(strict_types=1);

namespace Tavaan\Engines\Utility;

use Tavaan\Contracts\EngineContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Engines\Clock\ClockEngine;

/**
 * موتور 55 — Date: تاریخ (group utility، phase 180).
 *
 * جزء تک‌وظیفهٔ کاربردی هستهٔ گام ۲؛ چرخهٔ عمر قطعی register → boot → shutdown.
 * مرجع مانیفست: مانیفست بسط‌یافتهٔ رسمی در Tavaan-Docs.
 */
final class DateEngine implements EngineContract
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
            id: 'engine.date',
            version: '0.1.0',
            name: 'Date',
            persianName: 'تاریخ',
            contract: 'EngineContract',
            layer: 0,
            phase: 180,
            group: 'utility',
            dependsOn: ['engine.clock'],
        );
    }

    // ==== منطق کاربردی تاریخ (پایه؛ تقویم جلالی در گام ۹ — Persian-First) ====

    /** قالب‌بندی تاریخ با ساعت موتور Clock. */
    public static function format(ClockEngine $clock, string $format): string
    {
        return $clock->now()->format($format);
    }

    /** اختلاف روز میان دو تاریخ ISO (Y-m-d). */
    public static function diffDays(string $fromIso, string $toIso): int
    {
        $from = new \DateTimeImmutable($fromIso);
        $to = new \DateTimeImmutable($toIso);

        return (int) $from->diff($to)->format('%r%a');
    }

    public static function isoToday(ClockEngine $clock): string
    {
        return $clock->now()->format('Y-m-d');
    }
}
