<?php

declare(strict_types=1);

namespace Tavaan\Engines\Scheduler;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۶۹ — Scheduler: زمان‌بند کارهای دوره‌ای.
 *
 * schedule(task, interval) → tick() کارهای سررسیده را اجرا می‌کند.
 * phase 670، layer 2، group queue، profile shared+full، survival non-vital.
 */
final class SchedulerEngine extends AbstractEngine
{
    private int $seq = 0;

    /** @var list<array{id:string, name:string, task:callable, interval:int, lastRun:?float, runs:int}> */
    private array $tasks = [];

    public function schedule(string $name, callable $task, int $intervalSeconds): string
    {
        $id = 'sched-' . (++$this->seq);
        $this->tasks[] = [
            'id' => $id,
            'name' => $name,
            'task' => $task,
            'interval' => max(0, $intervalSeconds),
            'lastRun' => null,
            'runs' => 0,
        ];

        return $id;
    }

    public function cancel(string $id): void
    {
        $this->tasks = array_values(array_filter(
            $this->tasks,
            static fn (array $t): bool => $t['id'] !== $id,
        ));
    }

    /** اجرای کارهای سررسیده؛ برمی‌گرداند تعداد اجرا. */
    public function tick(?float $now = null): int
    {
        $now = $now ?? microtime(true);
        $ran = 0;
        foreach ($this->tasks as $i => $t) {
            $due = $t['lastRun'] === null || ($t['lastRun'] + $t['interval']) <= $now;
            if ($due) {
                ($t['task'])();
                $this->tasks[$i]['lastRun'] = $now;
                $this->tasks[$i]['runs']++;
                $ran++;
            }
        }

        return $ran;
    }

    public function runs(string $id): int
    {
        foreach ($this->tasks as $t) {
            if ($t['id'] === $id) {
                return $t['runs'];
            }
        }

        return 0;
    }

    public function count(): int
    {
        return count($this->tasks);
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.scheduler',
            version: '0.1.0',
            name: 'Scheduler',
            persianName: 'زمان‌بند',
            contract: 'EngineContract',
            layer: 2,
            phase: 670,
            group: 'queue',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
