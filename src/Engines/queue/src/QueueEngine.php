<?php

declare(strict_types=1);

namespace Tavaan\Engines\Queue;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Queue\Exceptions\QueueEngineException;

/**
 * موتور ۶۷ — Queue: صف کارهای async با تأخیر، retry و visibility timeout (volatile).
 *
 * نکتهٔ صداقت بقا: درون‌حافظه‌ای (آرایهٔ PHP)؛ survival از vital به non-vital
 * اصلاح شد زیرا وضعیت فرّار است و پس از پایان فرایند بازمانده نمی‌شود.
 *
 * semantic at-least-once با visibility timeout: pop کارِ آماده را اتمیکاً
 * «lease» می‌کند (leasedUntil = now + visibility) تا دو کارگر هم‌زمان همان
 * کار را نگیرند. کارِ lease‌شده اما unacked در pop رد می‌شود؛ هنگام انقضای
 * lease، بررسیِ تنزلانه در pop آن را دوباره در دسترس می‌گذارد (auto-requeue).
 * ack کار را حذف می‌کند؛ retry تأخیر + افزایش attempts می‌دهد و lease را
 * پاک می‌کند. تجاوز از maxAttempts در retry → QueueEngineException.
 * phase 650، layer 2، group queue، profile shared+full، survival non-vital.
 */
final class QueueEngine extends AbstractEngine
{
    private int $seq = 0;

    /**
     * @var list<array{id:int, payload:mixed, attempts:int, maxAttempts:int, availableAt:float, leasedUntil:?float}>
     */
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
            'leasedUntil' => null,
        ];

        return $id;
    }

    public function later(mixed $payload, float $delaySeconds): int
    {
        return $this->push($payload, $delaySeconds);
    }

    /**
     * کارِ آماده را اتمیکاً lease می‌کند و برمی‌گرداند.
     *
     * @param float $visibilityTimeout مدت lease ثانیه (پیش‌فرض ۳۰)
     * @return array<string, mixed>|null کار یا null
     */
    public function pop(float $visibilityTimeout = 30.0): ?array
    {
        $now = microtime(true);
        // بررسیِ تنزلانه: کارِ lease‌شدهٔ منقضی‌شده را دوباره در دسترس بگذار.
        foreach ($this->jobs as $i => $job) {
            if ($job['leasedUntil'] !== null && $job['leasedUntil'] <= $now) {
                $this->jobs[$i]['leasedUntil'] = null;
            }
        }
        foreach ($this->jobs as $i => $job) {
            if ($job['leasedUntil'] === null && $job['availableAt'] <= $now) {
                $this->jobs[$i]['leasedUntil'] = $now + max(0.0, $visibilityTimeout);

                return $this->jobs[$i];
            }
        }

        return null;
    }

    /** تمدید lease یک کارِ در‌دست‌پردازش (یا به‌قرض‌گیری صریح). */
    public function lease(int $id, float $visibilityTimeout): bool
    {
        foreach ($this->jobs as $i => $job) {
            if ($job['id'] === $id) {
                $this->jobs[$i]['leasedUntil'] = microtime(true) + max(0.0, $visibilityTimeout);

                return true;
            }
        }

        return false;
    }

    /** حذف کار پس از موفقیت. */
    public function ack(int $id): void
    {
        $this->jobs = array_values(array_filter(
            $this->jobs,
            static fn (array $j): bool => $j['id'] !== $id,
        ));
    }

    /**
     * بازگذاری کار با تأخیر و افزایش attempts (برای retry).
     * lease پاک می‌شود تا کار فوراً دوباره pop شودنی شود.
     * تجاوز از maxAttempts → QueueEngineException.
     */
    public function retry(int $id, float $delaySeconds): void
    {
        foreach ($this->jobs as $i => $job) {
            if ($job['id'] === $id) {
                $nextAttempts = $job['attempts'] + 1;
                if ($nextAttempts >= $job['maxAttempts']) {
                    QueueEngineException::raise(
                        'تجاوز از maxAttempts — retry exceeds max attempts',
                        ['id' => $id, 'attempts' => $nextAttempts, 'maxAttempts' => $job['maxAttempts']],
                    );
                }
                $this->jobs[$i]['attempts'] = $nextAttempts;
                $this->jobs[$i]['availableAt'] = microtime(true) + max(0.0, $delaySeconds);
                $this->jobs[$i]['leasedUntil'] = null;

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
        return is_array($this->jobs);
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
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
