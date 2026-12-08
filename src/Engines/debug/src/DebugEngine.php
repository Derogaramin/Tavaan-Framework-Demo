<?php

declare(strict_types=1);

namespace Tavaan\Engines\Debug;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\AuditTrail\Redactor;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Config;

/**
 * موتور ۹۲ — Debug: کمکی دیباگ بومی (فقط حالت توسعه، phase 1070).
 *
 * گروه ۹ رفع CRITICAL: دروازهٔ production. وقتی Config تزریق‌شود، `debug.enabled`
 * (پیش‌فرض false) تعیین می‌کند که آیا dump/log/backtrace کاری انجام می‌دهند.
 * بدون Config (زمینهٔ توسعه/تست)، enabled=true فرض می‌شود تا ساخت بدون وابستگی
 * کار کند (graceful degradation).
 *
 * بسط: SafeDumper جایگزین var_export (عمق ≤۵، visited-set، Redactor)؛ backtrace()
 * پاک‌شده (basename + line + function، بدون مقدار آرگومان → بدون نشت)؛ سقف FIFO
 * ۱۰۰۰۰؛ DebugEntry VO.
 *
 * وابستگی: engine.config (پیکربندی دروازه).
 */
final class DebugEngine extends AbstractEngine
{
    private const CAP = 10000;

    /** @var list<DebugEntry> */
    private array $log = [];

    private readonly bool $enabled;
    private readonly SafeDumper $dumper;

    public function __construct(
        private readonly ?Config $config = null,
        private readonly ?ClockEngine $clock = null,
        private readonly ?Redactor $redactor = null,
    ) {
        // بدون Config → زمینهٔ توسعه → enabled=true. با Config → احترام به پرچم.
        $this->enabled = $config?->get('debug.enabled', false) ?? true;
        $this->dumper = new SafeDumper($redactor);
    }

    public function dump(mixed $value, string $label = ''): void
    {
        if (!$this->enabled) {
            return;
        }
        $content = $this->dumper->dump($value);
        $this->record($label, $content);
    }

    public function log(string $message): void
    {
        if (!$this->enabled) {
            return;
        }
        $this->record('', $message);
    }

    /**
     * backtrace پاک‌شده: basename فایل + line + function (بدون مقدار آرگومان).
     * @return list<array{file:string, line:int, function:string}>
     */
    public function backtrace(): array
    {
        if (!$this->enabled) {
            return [];
        }
        $frames = [];
        foreach (debug_backtrace(\DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            $frames[] = [
                'file' => isset($frame['file']) ? basename($frame['file']) : '<internal>',
                'line' => $frame['line'] ?? 0,
                'function' => $frame['function'] ?? '',
            ];
        }

        return $frames;
    }

    /** @return list<DebugEntry> */
    public function entries(): array
    {
        return $this->log;
    }

    public function clear(): void
    {
        $this->log = [];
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
            id: 'engine.debug',
            version: '0.1.0',
            name: 'Debug',
            persianName: 'دیباگ',
            contract: 'EngineContract',
            layer: 2,
            phase: 1070,
            group: 'debug',
            profile: ['full'],
            survival: 'non-vital',
            dependsOn: ['engine.config'],
            swappable: false,
            minImplementations: 1,
        );
    }

    private function record(string $label, string $content): void
    {
        $at = $this->clock !== null ? $this->clock->nowUtc()->format('c') : date('c');
        $this->log[] = new DebugEntry($label, $content, $at);
        if (count($this->log) > self::CAP) {
            array_shift($this->log);
        }
    }
}
