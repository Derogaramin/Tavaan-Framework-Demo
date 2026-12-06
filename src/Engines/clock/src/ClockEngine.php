<?php

declare(strict_types=1);

namespace Tavaan\Engines\Clock;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\Configuration\ConfigInvalid;

/**
 * موتور 119 — Clock: ساعت (group utility، phase 185).
 *
 * جزء تک‌وظیفهٔ کاربردی هستهٔ گام ۲؛ چرخهٔ عمر قطعی register → boot → shutdown
 * از طریق AbstractEngine. زمان قابل‌کنترل برای تست قطعی (testable time).
 * مرجع مانیفست: مانیفست بسط‌یافتهٔ رسمی در Tavaan-Docs.
 */
final class ClockEngine extends AbstractEngine
{
    private const DEFAULT_TIMEZONE = 'Asia/Tehran';

    private ?\DateTimeImmutable $frozenAt = null;

    private \DateTimeZone $timezone;

    public function __construct(?\DateTimeZone $timezone = null)
    {
        $this->timezone = $timezone ?? new \DateTimeZone(self::DEFAULT_TIMEZONE);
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
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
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

    /**
     * تنظیم منطقهٔ زمانی.
     *
     * @param non-empty-string $tz
     * @throws \Tavaan\Exception\Configuration\ConfigInvalid اگر منطقهٔ زمانی نامعتبر باشد.
     */
    public function useTimezone(string $tz): void
    {
        try {
            $this->timezone = new \DateTimeZone($tz);
        } catch (\Exception $e) {
            // PHP 8.4: DateInvalidTimeZoneException (extends Exception).
            // هر شکست ساخت → پیکربندی نامعتبر دوزبانه.
            ConfigInvalid::raise(
                'منطقهٔ زمانی نامعتبر — invalid timezone: ' . $tz,
                ['timezone' => $tz],
                $e,
            );
        }
    }

    /**
     * پاکسازی چرخهٔ عمر: رهاکردن زمان قفل‌شده و بازنشانی منطقهٔ زمانی به پیش‌فرض.
     */
    protected function doShutdown(): void
    {
        $this->unfreeze();
        $this->timezone = new \DateTimeZone(self::DEFAULT_TIMEZONE);
    }
}
