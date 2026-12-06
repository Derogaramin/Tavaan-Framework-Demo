<?php

declare(strict_types=1);

namespace Tavaan\Engines\Worker;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Queue\QueueEngine;
use Tavaan\Engines\Worker\Exceptions\WorkerEngineException;

/**
 * موتور ۶۸ — Worker: پردازشگر کارهای صف با retry، backoff نمایی و lease (ADR-020).
 *
 * فقط پروفایل full. retry: maxAttempts تلاش، backoff ۱۰۰→۴۰۰→۱۶۰۰ms با
 * jitter ±۲۰٪. تجاوز از maxAttempts → dead-letter (حذف از صف با ثبت علتِ
 * بهداشتی‌شده: کلاس + کد + پیامِ کوتاه‌شده، نه stack خام).
 * از lease صف (visibility timeout) استفاده می‌کند تا دو کارگر هم‌زمان یک
 * کار را doble-execute نکنند. سقف deadLetters (آخرین ۱۰۰۰) + clearDeadLetters.
 * jobTimeout: اگر pcntl در دسترس باشد، handler در pcntl_alarm پیچیده می‌شود
 * و تجاوز → WorkerEngineException؛ در غیر این‌صورت محدودیت مستند می‌شود.
 * phase 660، layer 3، group queue، survival non-vital. وابستگی: engine.queue.
 */
final class WorkerEngine extends AbstractEngine
{
    private const DEAD_LETTER_CAP = 1000;

    /** @var list<array{id:int, payload:mixed, exceptionClass:string, code:int, message:string}> */
    private array $deadLetters = [];

    private int $processed = 0;

    /**
     * @param (?callable(int): float) $backoff تابع تأخیر سفارشی (برای تست قطعی)
     */
    public function __construct(private readonly mixed $backoff = null)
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
    public function work(QueueEngine $queue, callable $handler, int $maxIterations = 1000, float $jobTimeoutSeconds = 30.0): int
    {
        for ($i = 0; $i < $maxIterations; $i++) {
            // lease با visibility = jobTimeout: دو کارگر هم‌زمان یک کار را نمی‌گیرند.
            $job = $queue->pop($jobTimeoutSeconds);
            if ($job === null) {
                break;
            }
            try {
                $this->runGuarded($handler, $job['payload'], $jobTimeoutSeconds);
                $queue->ack((int) $job['id']);
                $this->processed++;
            } catch (\Throwable $e) {
                $this->handleFailure($queue, $job, $e);
            }
        }

        return $this->processed;
    }

    /** اجرای handler با محافظِ timeout (pcntl) در صورت دسترسی. */
    private function runGuarded(callable $handler, mixed $payload, float $timeout): void
    {
        if (!function_exists('pcntl_alarm') || !function_exists('pcntl_signal')) {
            $handler($payload); // بدون timeout سخت — محدودیت مستند شده

            return;
        }
        pcntl_async_signals(true);
        // نصبِ هندلرِ تازه برای SIGALRM (شکست سکوت با @).
        @pcntl_signal(\SIGALRM, static function (): never {
            WorkerEngineException::raise('مهلت کار سر رفت — job timeout', []);
        });
        try {
            pcntl_alarm(max(1, (int) ceil($timeout)));
            $handler($payload);
        } finally {
            pcntl_alarm(0);
            // بازگردانی به SIG_DFL (پیش‌فرض) — بازگردانیِ مقدارِ بازگشتیِ
            // pcntl_signal (که می‌تواند true/false/legacy باشد) ناپایدار است.
            @pcntl_signal(\SIGALRM, \SIG_DFL);
        }
    }

    /** مدیریت شکست: retry در سقف یا dead-letter. */
    private function handleFailure(QueueEngine $queue, array $job, \Throwable $e): void
    {
        $nextAttempts = (int) $job['attempts'] + 1;
        if ($nextAttempts < (int) $job['maxAttempts']) {
            $queue->retry((int) $job['id'], $this->backoffSeconds($nextAttempts));

            return;
        }
        $queue->ack((int) $job['id']);
        $this->pushDeadLetter($job, $e);
    }

    /** افزودن dead-letter با علتِ بهداشتی‌شده + سقف. */
    private function pushDeadLetter(array $job, \Throwable $e): void
    {
        $this->deadLetters[] = [
            'id' => (int) $job['id'],
            'payload' => $job['payload'],
            'exceptionClass' => $e::class,
            'code' => $e->getCode(),
            'message' => $this->truncate($e->getMessage()),
        ];
        if (count($this->deadLetters) > self::DEAD_LETTER_CAP) {
            array_shift($this->deadLetters);
        }
    }

    public function processedCount(): int
    {
        return $this->processed;
    }

    /** صفر کردن شمارندهٔ processed (آمار). */
    public function resetStats(): void
    {
        $this->processed = 0;
    }

    /** @return list<array{id:int, payload:mixed, exceptionClass:string, code:int, message:string}> */
    public function deadLetters(): array
    {
        return $this->deadLetters;
    }

    /** پاک کردن dead-letters. */
    public function clearDeadLetters(): void
    {
        $this->deadLetters = [];
    }

    private function truncate(string $text, int $limit = 200): string
    {
        return strlen($text) > $limit ? substr($text, 0, $limit) . '…' : $text;
    }

    protected function isHealthyCheck(): bool
    {
        return is_array($this->deadLetters);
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
