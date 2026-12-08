<?php

declare(strict_types=1);

namespace Tavaan\Engines\Profiler;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Config;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Profiler\Exceptions\ProfilerEngineException;

/**
 * موتور ۹۳ — Profiler: زمان‌سنج و حافظه‌سنج (فقط حالت توسعه، phase 1080).
 *
 * گروه ۹ رفع CRITICAL: دروازهٔ production. وقتی Config تزریق‌شود، `profiler.enabled`
 * (پیش‌فرض false) تعیین می‌کند که آیا start/stop/memoryDelta کاری انجام می‌دهند.
 * بدون Config (زمینهٔ توسعه)، enabled=true فرض می‌شود تا ساخت بدون وابستگی کار کند.
 *
 * بسط: استانداردسازی بر میلی‌ثانیه (نه ثانیه)؛ peakMemory()؛ aggregate(label)
 * (count/total/avg/min/max در چند چرخه)؛ profile() (عکس‌لحظهٔ کامل Profile VO)؛
 * memoryDelta روی نشان ناموجود استثنا می‌اندازد (نه ۰ خاموش)؛ سقف ۱۰۰۰۰ نشان.
 *
 * وابستگی: engine.config.
 */
final class ProfilerEngine extends AbstractEngine
{
    private const CAP = 10000;

    /** @var array<string, array{start:float, mem:int}> نشان‌های فعال */
    private array $marks = [];

    /** @var array<string, list<float>> مدت‌های ثبت‌شده برای تجمیع */
    private array $durations = [];

    private readonly bool $enabled;

    public function __construct(
        private readonly ?Config $config = null,
        private readonly ?ClockEngine $clock = null,
    ) {
        $this->enabled = $config?->get('profiler.enabled', false) ?? true;
    }

    public function start(string $label): void
    {
        if (!$this->enabled) {
            return;
        }
        $this->marks[$label] = ['start' => microtime(true), 'mem' => memory_get_usage()];
        if (count($this->marks) > self::CAP) {
            array_shift($this->marks);
        }
    }

    /** پایان نشان → مدت به میلی‌ثانیه. نشان ناموجود → استثنا. */
    public function stop(string $label): float
    {
        if (!$this->enabled) {
            return 0.0;
        }
        if (!isset($this->marks[$label])) {
            ProfilerEngineException::raise('نشان پروفایلر یافت نشد — profiler mark not found: ' . $label, ['mark' => $label]);
        }
        $start = $this->marks[$label]['start'];
        $ms = round((microtime(true) - $start) * 1000, 3);
        $this->durations[$label][] = $ms;
        unset($this->marks[$label]);

        return $ms;
    }

    /** اختلاف حافظه از نشان؛ ناموجود → استثنا (نه ۰ خاموش). */
    public function memoryDelta(string $label): int
    {
        if (!$this->enabled) {
            return 0;
        }
        if (!isset($this->marks[$label])) {
            ProfilerEngineException::raise('نشان پروفایلر یافت نشد — profiler mark not found: ' . $label, ['mark' => $label]);
        }

        return memory_get_usage() - $this->marks[$label]['mem'];
    }

    /** حافظهٔ اوج فرایند (بایت). */
    public function peakMemory(): int
    {
        return memory_get_peak_usage();
    }

    /** تجمیع یک برچسب در چند چرخه: count/total/avg/min/max. */
    public function aggregate(string $label): ?Aggregate
    {
        $values = $this->durations[$label] ?? [];
        if ($values === []) {
            return null;
        }
        $count = count($values);
        $total = round(array_sum($values), 3);

        return new Aggregate(
            label: $label,
            count: $count,
            totalMs: $total,
            avgMs: round($total / $count, 3),
            minMs: round(min($values), 3),
            maxMs: round(max($values), 3),
        );
    }

    /** عکس‌لحظهٔ کامل نشست پروفایل. */
    public function profile(): Profile
    {
        $marks = [];
        foreach ($this->marks as $label => $m) {
            $marks[] = new ProfileMark($label, $m['start'], $m['mem']);
        }
        $aggregates = [];
        foreach ($this->durations as $label => $values) {
            $agg = $this->aggregate($label);
            if ($agg !== null) {
                $aggregates[] = $agg;
            }
        }

        return new Profile($marks, $aggregates, $this->peakMemory());
    }

    /** @return list<string> */
    public function marks(): array
    {
        return array_keys($this->marks);
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.profiler',
            version: '0.1.0',
            name: 'Profiler',
            persianName: 'پروفایلر',
            contract: 'EngineContract',
            layer: 2,
            phase: 1080,
            group: 'debug',
            profile: ['full'],
            survival: 'non-vital',
            dependsOn: ['engine.config'],
            swappable: false,
            minImplementations: 1,
        );
    }
}
