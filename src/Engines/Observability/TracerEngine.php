<?php

declare(strict_types=1);

namespace Tavaan\Engines\Observability;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۳۵ — Tracer: ردیابی بازه‌ای (phase 470، observability).
 *
 * span با والد (درخت) و مدت‌زمان؛ پایان‌دادن span بازی = استثنا.
 * وابستگی: engine.logger.
 */
final class TracerEngine extends AbstractEngine
{
    /** @var array<string, array{id:string, name:string, parent:?string, started:float, ended:?float}> */
    private array $spans = [];
    private int $sequence = 0;

    public function startSpan(string $name, ?string $parentId = null): string
    {
        if ($parentId !== null && !isset($this->spans[$parentId])) {
            \Tavaan\Exception\Infrastructure\Process::raise('span والد نیست — parent span missing: ' . $parentId, ['parent' => $parentId]);
        }
        $id = 'span-' . (++$this->sequence);
        $this->spans[$id] = ['id' => $id, 'name' => $name, 'parent' => $parentId, 'started' => microtime(true), 'ended' => null];

        return $id;
    }

    public function endSpan(string $spanId): float
    {
        if (!isset($this->spans[$spanId])) {
            \Tavaan\Exception\Infrastructure\Process::raise('span یافت نشد — span not found: ' . $spanId, ['span' => $spanId]);
        }
        if ($this->spans[$spanId]['ended'] !== null) {
            \Tavaan\Exception\Infrastructure\Process::raise('span بازی پایان یافته — span already ended: ' . $spanId, ['span' => $spanId]);
        }
        $this->spans[$spanId]['ended'] = microtime(true);

        return round(($this->spans[$spanId]['ended'] - $this->spans[$spanId]['started']) * 1000, 3);
    }

    /** @return list<array{id:string, name:string, parent:?string, durationMs:float}> تنها spanهای پایان‌یافته */
    public function finishedSpans(): array
    {
        $out = [];
        foreach ($this->spans as $span) {
            if ($span['ended'] !== null) {
                $out[] = ['id' => $span['id'], 'name' => $span['name'], 'parent' => $span['parent'], 'durationMs' => round(($span['ended'] - $span['started']) * 1000, 3)];
            }
        }

        return $out;
    }

    public function count(): int
    {
        return count($this->spans);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.tracer', version: '0.1.0', name: 'Tracer', persianName: 'ردیاب', layer: 2, phase: 470, group: 'observability', dependsOn: ['engine.logger']);
    }
}
