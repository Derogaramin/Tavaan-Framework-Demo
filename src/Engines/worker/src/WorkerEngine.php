<?php

declare(strict_types=1);

namespace Tavaan\Engines\Worker;
use Tavaan\Engines\Queue\QueueEngine;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۶۸ — Worker: پردازشگر کارهای صف با retry و backoff نمایی (ADR-020).
 *
 * فقط پروفایل full. retry: max ۳ تلاش، backoff ۱۰۰→۴۰۰→۱۶۰۰ms با jitter ±۲۰٪.
 * تجاوز از maxAttempts → dead-letter (حذف از صف با ثبت علت).
 * phase 660، layer 3، group queue، survival non-vital. وابستگی: engine.queue.
 */
final class WorkerEngine extends AbstractEngine
{
    /** @var list<array{id:int, payload:mixed, error:string}> */
    private array $deadLetters = [];

    private int $processed = 0;

    /**
     * @param (?callable(int): float) $backoff تابع تأخیر سفارشی (برای تست قطعی)
     */
    public function __construct(private readonly ?\Closure $backoff = null)
    {
    }

    /** مدت تأخیر backoff برای تلاش n (ثانیه)؛ ADR-020: ۰.۱، ۰.۴، ۱.۶ + jitter ±۲۰٪. */
    public function backoffSeconds(int $attempt): float
    {
        if ($this->backoff !== null) {
            return (float) ($this->backoff)($attempt);
        }
        $base = 0.1 * (4 ** max(0, $attempt - 1));
        $jitter = $base * 0.2 * (mt_rand(-100, 100) / 100);

        return max(0.0, $base + $jitter);
    }

    /**
     * پردازش کارهای موجود تا خالی شدن صف یا maxIterations.
     *
     * @param callable(mixed): void $handler
     * @return int تعداد کارهای موفق
     */
    public function work(QueueEngine $queue, callable $handler, int $maxIterations = 1000): int
    {
        for ($i = 0; $i < $maxIterations; $i++) {
            $job = $queue->pop();
            if ($job === null) {
                break;
            }
            try {
                $handler($job['payload']);
                $queue->ack((int) $job['id']);
                $this->processed++;
            } catch (\Throwable $e) {
                $nextAttempts = (int) $job['attempts'] + 1;
                if ($nextAttempts < (int) $job['maxAttempts']) {
                    $queue->retry((int) $job['id'], $this->backoffSeconds($nextAttempts));
                } else {
                    $queue->ack((int) $job['id']);
                    $this->deadLetters[] = ['id' => (int) $job['id'], 'payload' => $job['payload'], 'error' => $e->getMessage()];
                }
            }
        }

        return $this->processed;
    }

    public function processedCount(): int
    {
        return $this->processed;
    }

    /** @return list<array{id:int, payload:mixed, error:string}> */
    public function deadLetters(): array
    {
        return $this->deadLetters;
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.worker',
            version: '0.1.0',
            name: 'Worker',
            persianName: 'کارگر',
            contract: 'EngineContract',
            layer: 3,
            phase: 660,
            group: 'queue',
            profile: ['full'],
            survival: 'non-vital',
            dependsOn: ['engine.queue'],
            swappable: false,
            minImplementations: 1,
        );
    }
}
