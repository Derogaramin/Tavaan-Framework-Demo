<?php

declare(strict_types=1);

namespace Tavaan\Engines\Queue;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۶۷ — Queue: صف کارهای async با تأخیر و retry.
 *
 * ذخیرهٔ درون‌حافظه‌ای؛ هر کار دارای maxAttempts و availableAt (microtime).
 * pop کارِ آماده را برمی‌گرداند (بدون حذف)؛ ack/retry چرخهٔ عمر کار را مدیریت می‌کنند.
 * phase 650، layer 2، group queue، profile shared+full، survival vital.
 */
final class QueueEngine extends AbstractEngine
{
    private int $seq = 0;

    /** @var list<array{id:int, payload:mixed, attempts:int, maxAttempts:int, availableAt:float}> */
    private array $jobs = [];

    public function push(mixed $payload, float $delaySeconds = 0.0, int $maxAttempts = 3): int
    {
        $id = ++$this->seq;
        $this->jobs[] = [
            'id' => $id,
            'payload' => $payload,
            'attempts' => 0,
            'maxAttempts' => max(1, $maxAttempts),
            'availableAt' => microtime(true) + max(0.0, $delaySeconds),
        ];

        return $id;
    }

    public function later(mixed $payload, float $delaySeconds): int
    {
        return $this->push($payload, $delaySeconds);
    }

    /** @return array<string, mixed>|null کار آماده یا null */
    public function pop(): ?array
    {
        $now = microtime(true);
        foreach ($this->jobs as $job) {
            if ($job['availableAt'] <= $now) {
                return $job;
            }
        }

        return null;
    }

    /** حذف کار پس از موفقیت. */
    public function ack(int $id): void
    {
        $this->jobs = array_values(array_filter(
            $this->jobs,
            static fn (array $j): bool => $j['id'] !== $id,
        ));
    }

    /** بازگذاری کار با تأخیر و افزایش attempts (برای retry). */
    public function retry(int $id, float $delaySeconds): void
    {
        foreach ($this->jobs as $i => $job) {
            if ($job['id'] === $id) {
                $job['attempts']++;
                $job['availableAt'] = microtime(true) + max(0.0, $delaySeconds);
                $this->jobs[$i] = $job;

                return;
            }
        }
    }

    public function size(): int
    {
        return count($this->jobs);
    }

    public function attempts(int $id): int
    {
        foreach ($this->jobs as $j) {
            if ($j['id'] === $id) {
                return $j['attempts'];
            }
        }

        return 0;
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.queue',
            version: '0.1.0',
            name: 'Queue',
            persianName: 'صف',
            contract: 'EngineContract',
            layer: 2,
            phase: 650,
            group: 'queue',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
