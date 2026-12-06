<?php

declare(strict_types=1);

namespace Tavaan\Engines\Outbox;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Outbox\Exceptions\OutboxEngineException;

/**
 * موتور ۷۰ — Outbox: صندوق خروجی درون‌حافظه‌ای برای تحویلِ at-least-once (volatile).
 *
 * نکتهٔ صداقت بقا: این موتور «تراکنشی/پایدار» نیست — یک بافر درون‌حافظه‌ای
 * (آرایهٔ PHP) است که پس از پایان فرایند از بین می‌رود. الگوی Outbox واقعی
 * نیازمند ثبت در همان تراکنشِ نوشتار تجاری است (پایگاه‌داده، گام ۴)؛ تا
 * آن‌گاه این موتور رابطِ یکنواخت append→pending→markSent→relay→gc را فراهم
 * می‌کند تا کنترلِ «از دست رفتن پیام در Event Bus» در طول عمر فرایند بماند.
 *
 * append(event, idempotencyKey?) → id یکتا؛ کلید یکتایی تکراری رد می‌شود.
 * relay(deliver) → تمام pending را به $deliver می‌سپارد و در موفقیت markSent.
 * gc(olderThan) → پیام‌های ارسال‌شدهٔ قدیمی‌تر از آستانه را پاک می‌کند.
 * سقف اندازه: maxRecords (پیش‌فرض ۱۰۰۰۰) — تجاوز → حذف قدیمی‌ترین ارسالی.
 * phase 680، layer 2، group queue، profile shared+full، survival non-vital.
 */
final class OutboxEngine extends AbstractEngine
{
    private int $seq = 0;

    /** @var array<string, true> کلیدهای یکتایی پیش‌تر دیده‌شده */
    private array $seenKeys = [];

    /**
     * @var list<array{id:int, event:mixed, idempotencyKey:?string, sent:bool, createdAt:float}>
     */
    private array $messages = [];

    public function __construct(
        public readonly int $maxRecords = 10000,
    ) {
    }

    /**
     * افزودن پیام به صندوق خروجی.
     *
     * @param ?string $idempotencyKey کلید یکتایی (تکرار → استثنا)
     * @return int شناسهٔ پیام
     */
    public function append(mixed $event, ?string $idempotencyKey = null): int
    {
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            if (isset($this->seenKeys[$idempotencyKey])) {
                OutboxEngineException::raise(
                    'کلید یکتایی تکراری — duplicate idempotency key',
                    ['idempotencyKey' => $idempotencyKey],
                );
            }
            $this->seenKeys[$idempotencyKey] = true;
        }
        $this->enforceCap();
        $id = ++$this->seq;
        $this->messages[] = [
            'id' => $id,
            'event' => $event,
            'idempotencyKey' => $idempotencyKey,
            'sent' => false,
            'createdAt' => microtime(true),
        ];

        return $id;
    }

    /** @return list<array{id:int, event:mixed, idempotencyKey:?string, sent:bool, createdAt:float}> */
    public function pending(): array
    {
        return array_values(array_filter(
            $this->messages,
            static fn (array $m): bool => !$m['sent'],
        ));
    }

    public function markSent(int $id): void
    {
        foreach ($this->messages as $i => $m) {
            if ($m['id'] === $id) {
                $this->messages[$i]['sent'] = true;

                return;
            }
        }
    }

    public function isSent(int $id): bool
    {
        foreach ($this->messages as $m) {
            if ($m['id'] === $id) {
                return $m['sent'];
            }
        }

        return false;
    }

    /**
     * پمپ پیام‌های pending به $deliver و markSent در موفقیت.
     *
     * @param callable(mixed): mixed $deliver برمی‌گرداند غیراستثنا در موفقیت
     * @return int تعداد پیام‌های تحویل‌داده‌شده
     */
    public function relay(callable $deliver): int
    {
        $delivered = 0;
        foreach ($this->messages as $i => $m) {
            if ($m['sent']) {
                continue;
            }
            try {
                $deliver($m['event']);
            } catch (\Throwable) {
                // شکست تحویل: پیام در pending می‌ماند برای retry بعدی (at-least-once)
                continue;
            }
            $this->messages[$i]['sent'] = true;
            $delivered++;
        }

        return $delivered;
    }

    /**
     * پاکسازی پیام‌های ارسال‌شدهٔ قدیمی‌تر از $olderThan ثانیه.
     *
     * @param float $olderThan آستانهٔ سن به ثانیه
     */
    public function gc(float $olderThan): void
    {
        $cutoff = microtime(true) - $olderThan;
        $this->messages = array_values(array_filter(
            $this->messages,
            static function (array $m) use ($cutoff): bool {
                // ارسال‌نشده همیشه نگه داشته شود؛ ارسال‌شدهٔ قدیمی پاک شود.
                return !$m['sent'] || $m['createdAt'] >= $cutoff;
            },
        ));
    }

    public function size(): int
    {
        return count($this->messages);
    }

    public function clear(): void
    {
        $this->messages = [];
        $this->seenKeys = [];
    }

    /** حذف قدیمی‌ترین ارسالی برای رعایت سقف maxRecords. */
    private function enforceCap(): void
    {
        while (count($this->messages) >= $this->maxRecords) {
            $evicted = false;
            foreach ($this->messages as $i => $m) {
                if ($m['sent']) {
                    unset($this->messages[$i]);
                    $this->messages = array_values($this->messages);
                    $evicted = true;
                    break;
                }
            }
            if (!$evicted) {
                OutboxEngineException::raise(
                    'سقف Outbox پر است و پیام ارسال‌نشده‌ای برای حذف نیست — outbox full',
                    ['maxRecords' => $this->maxRecords],
                );
            }
        }
    }

    protected function isHealthyCheck(): bool
    {
        return is_array($this->messages);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.outbox',
            version: '0.1.0',
            name: 'Outbox',
            persianName: 'صندوق خروجی',
            contract: 'EngineContract',
            layer: 2,
            phase: 680,
            group: 'queue',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
