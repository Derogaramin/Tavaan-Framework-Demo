<?php

declare(strict_types=1);

namespace Tavaan\Engines\Observability;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۳۴ — Metrics: سنجه‌ها (phase 460، observability).
 *
 * شمارنده/گس/زمان‌سنج با عکس‌لحظهٔ کامل؛ بدون silent failure.
 */
final class MetricsEngine extends AbstractEngine
{
    /** @var array<string, int|float> */
    private array $counters = [];

    /** @var array<string, int|float> */
    private array $gauges = [];

    /** @var array<string, list<float>> */
    private array $timings = [];

    public function increment(string $name, int|float $by = 1): void
    {
        $this->counters[$name] = ($this->counters[$name] ?? 0) + $by;
    }

    public function gauge(string $name, int|float $value): void
    {
        $this->gauges[$name] = $value;
    }

    public function timing(string $name, float $milliseconds): void
    {
        $this->timings[$name][] = $milliseconds;
    }

    /** @return array{counters: array<string, int|float>, gauges: array<string, int|float>, timings: array<string, array{count:int, avg:float, max:float}>} */
    public function snapshot(): array
    {
        $timings = [];
        foreach ($this->timings as $name => $values) {
            $timings[$name] = [
                'count' => count($values),
                'avg' => round(array_sum($values) / count($values), 3),
                'max' => round(max($values), 3),
            ];
        }

        return ['counters' => $this->counters, 'gauges' => $this->gauges, 'timings' => $timings];
    }

    public function counter(string $name): int|float
    {
        return $this->counters[$name] ?? 0;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.metrics', version: '0.1.0', name: 'Metrics', persianName: 'سنجه‌ها', layer: 2, phase: 460, group: 'observability', dependsOn: ['engine.cache']);
    }
}
