<?php

declare(strict_types=1);

namespace Tavaan\Engines\Clock;

use Tavaan\Contracts\EngineContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Contracts\Manifest;

/**
 * موتور ۱۱۹ — Clock: ساعت (group utility، phase 185).
 *
 * جزء تک‌وظیفهٔ کاربردی هستهٔ گام ۲؛ چرخهٔ عمر قطعی register → boot → shutdown.
 * زمان قابل‌کنترل برای تست (freeze/unfreeze). مهاجرت‌شده به ساختار چندفایلی.
 */
final class ClockEngine implements EngineContract, ClockOptionsContract
{
    private string $state = LifecycleContract::STATE_NEW;

    private ?\DateTimeImmutable $frozenAt = null;

    private \DateTimeZone $timezone;

    public function __construct()
    {
        $this->timezone = new \DateTimeZone('Asia/Tehran');
    }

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
            id: 'engine.clock',
            version: '0.1.0',
            name: 'Clock',
            persianName: 'ساعت',
            contract: 'EngineContract',
            layer: 0,
            phase: 185,
            group: 'utility',
            dependsOn: [],
        );
    }

    // ==== منطق کاربردی ساعت (زمان قابل کنترل برای تست) ====

    /** زمان جاری؛ اگر ساعت قفل (frozen) شده باشد همان زمان ثابت برمی‌گردد. */
    public function now(): \DateTimeImmutable
    {
        return $this->frozenAt ?? new \DateTimeImmutable('now', $this->timezone);
    }

    public function timestamp(): int
    {
        return $this->now()->getTimestamp();
    }

    /** قفل زمان برای تست قطعی (testable time). */
    public function freezeAt(\DateTimeImmutable $moment): void
    {
        $this->frozenAt = $moment;
    }

    public function unfreeze(): void
    {
        $this->frozenAt = null;
    }

    public function isFrozen(): bool
    {
        return $this->frozenAt !== null;
    }

    /** @param non-empty-string $tz */
    public function useTimezone(string $tz): void
    {
        $this->timezone = new \DateTimeZone($tz);
    }
}
