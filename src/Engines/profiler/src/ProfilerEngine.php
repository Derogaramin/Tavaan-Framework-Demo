<?php

declare(strict_types=1);

namespace Tavaan\Engines\Profiler;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\InfrastructureException;

/**
 * موتور ۹۳ — Profiler: زمان‌سنج و حافظه‌سنج (فقط حالت توسعه).
 * phase 1080، layer 2، group debug، profile full، survival non-vital.
 */
final class ProfilerEngine extends AbstractEngine
{
    /** @var array<string, array{start:float, mem:int}> */
    private array $marks = [];

    public function start(string $label): void
    {
        $this->marks[$label] = ['start' => microtime(true), 'mem' => memory_get_usage()];
    }

    public function stop(string $label): float
    {
        if (!isset($this->marks[$label])) {
            InfrastructureException::raise('نشان پروفایلر یافت نشد — profiler mark not found: ' . $label, ['mark' => $label]);
        }
        $start = $this->marks[$label]['start'];

        return microtime(true) - $start;
    }

    public function memoryDelta(string $label): int
    {
        if (!isset($this->marks[$label])) {
            return 0;
        }

        return memory_get_usage() - $this->marks[$label]['mem'];
    }

    /** @return list<string> */
    public function marks(): array
    {
        return array_keys($this->marks);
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
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
