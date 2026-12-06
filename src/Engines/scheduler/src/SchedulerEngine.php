<?php

declare(strict_types=1);

namespace Tavaan\Engines\Scheduler;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Scheduler\Exceptions\SchedulerEngineException;

/**
 * موتور ۶۹ — Scheduler: زمان‌بند کارهای دوره‌ای با ایزولاسیون خطا (volatile).
 *
 * schedule(task, interval) → tick() کارهای سررسیده را اجرا می‌کند. یک کارِ
 * پرتاب‌کنندهٔ استثنا بقیه را متوقف نمی‌کند — خطاها جمع و از طریق
 * lastFailures() در دسترس می‌شوند. interval باید >= ۱ باشد (interval < 1
 * رد می‌شود → SchedulerEngineException). سقف maxTasks (پیش‌فرض ۱۰۰۰) —
 * schedule() فراتر از سقف رد می‌شود. tick پیش از تکرار snapshot می‌گیرد
 * تا افزودن/حذف در حین اجرا روی مجموعهٔ ثابت اعمال شود (reentrancy guard).
 * phase 670، layer 2، group queue، profile shared+full، survival non-vital.
 */
final class SchedulerEngine extends AbstractEngine
{
    private int $seq = 0;

    /** @var list<array{id:string, name:string, task:callable, interval:int, lastRun:?float, runs:int}> */
    private array $tasks = [];

    /** @var list<array<string, mixed>> خطاهای آخرین tick */
    private array $lastFailures = [];

    public function __construct(
        public readonly int $maxTasks = 1000,
    ) {
    }

    public function schedule(string $name, callable $task, int $intervalSeconds): string
    {
        if ($intervalSeconds < 1) {
            SchedulerEngineException::raise(
                'بازهٔ زمان‌بندی باید >= ۱ ثانیه باشد — interval must be >= 1',
                ['name' => $name, 'interval' => $intervalSeconds],
            );
        }
        if (count($this->tasks) >= $this->maxTasks) {
            SchedulerEngineException::raise(
                'سقف زمان‌بند پر است — scheduler full',
                ['maxTasks' => $this->maxTasks],
            );
        }
        $id = 'sched-' . (++$this->seq);
        $this->tasks[] = [
            'id' => $id,
            'name' => $name,
            'task' => $task,
            'interval' => $intervalSeconds,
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

    /**
     * اجرای کارهای سررسیده با ایزولاسیون خطا.
     *
     * @return int تعداد کارهای اجرا‌شده (شامل شکست‌خورده)
     */
    public function tick(?float $now = null): int
    {
        $now = $now ?? microtime(true);
        $ran = 0;
        $this->lastFailures = [];
        // reentrancy guard: snapshot مجموعه پیش از تکرار.
        $snapshot = $this->tasks;
        foreach ($snapshot as $i => $t) {
            $due = $t['lastRun'] === null || ($t['lastRun'] + $t['interval']) <= $now;
            if (!$due) {
                continue;
            }
            try {
                ($t['task'])();
            } catch (\Throwable $e) {
                $this->lastFailures[] = [
                    'id' => $t['id'],
                    'name' => $t['name'],
                    'exceptionClass' => $e::class,
                    'code' => $e->getCode(),
                    'message' => $this->truncate($e->getMessage()),
                ];
                // ادامه به کارِ بعدی — یک خطا بقیه را متوقف نمی‌کند
            }
            // به‌روزرسانی روی آرایهٔ اصلی با جستجوی id (مجموعه ممکن است تغییر کرده باشد).
            foreach ($this->tasks as $j => $live) {
                if ($live['id'] === $t['id']) {
                    $this->tasks[$j]['lastRun'] = $now;
                    $this->tasks[$j]['runs']++;
                    break;
                }
            }
            $ran++;
        }

        return $ran;
    }

    /** @return list<array<string, mixed>> خطاهای آخرین tick */
    public function lastFailures(): array
    {
        return $this->lastFailures;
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

    private function truncate(string $text, int $limit = 200): string
    {
        return strlen($text) > $limit ? substr($text, 0, $limit) . '…' : $text;
    }

    protected function isHealthyCheck(): bool
    {
        return is_array($this->tasks);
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
