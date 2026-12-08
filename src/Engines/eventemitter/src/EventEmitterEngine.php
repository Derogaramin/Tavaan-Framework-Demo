<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventEmitter;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\EventBus\EventBusEngine;
use Tavaan\Engines\EventEmitter\Exceptions\EventEmitterEngineException;

/**
 * موتور ۹۴ — Event Emitter: ضبط‌کنندهٔ رویداد توسعه (فقط حالت توسعه، phase 1090).
 *
 * گروه ۹ — روشن‌سازی مرز: این موتور یک «ضبط‌کنندهٔ رویداد دیباگ» است، نه
 * جایگزین EventBus/EventDispatcher. on()/off() به EventBusEngine تزریق‌شده
 * واگذار می‌کنند (اگر غایب باشد no-op). emit() رخداد را درون‌حافظه‌ای ضبط می‌کند
 * تا ابزارهای دیباگ بتوانند بازرسی کنند.
 *
 * بسط: اعتبارسنجی نوع رخداد (`[a-zA-Z0-9._:-]`، ≤۱۲۸، ناخلالی)؛ سقف FIFO
 * ۱۰۰۰۰ رخداد ضبط‌شده؛ EmittedEvent VO.
 *
 * وابستگی: هیچ (ضبط‌کنندهٔ مستقل — works standalone).
 */
final class EventEmitterEngine extends AbstractEngine
{
    private const CAP = 10000;
    private const TYPE_PATTERN = '/^[a-zA-Z0-9._:-]{1,128}$/';

    /** @var list<EmittedEvent> */
    private array $emitted = [];

    public function __construct(
        private readonly ?EventBusEngine $bus = null,
    ) {}

    public function emit(string $event, mixed $data = null): void
    {
        $this->assertType($event);
        $this->emitted[] = new EmittedEvent($event, $data, microtime(true));
        if (count($this->emitted) > self::CAP) {
            array_shift($this->emitted);
        }
        $this->bus?->dispatch(['type' => $event, 'payload' => $data]);
    }

    /** ثبت شنونده روی EventBus (اگر تزریق‌شده باشد). */
    public function on(string $event, callable $listener): void
    {
        $this->assertType($event);
        $this->bus?->listen($event, $listener);
    }

    /** حذف شنونده از EventBus (best-effort؛ EventBus فعلاً حذف‌انتخابی ندارد). */
    public function off(string $event, ?callable $listener = null): void
    {
        $this->assertType($event);
        // EventBusEngine فعلی listen-only است (حذف API ندارد)؛ این متد برای
        // تکمیل قرارداد دیباگ نگه‌داشته شده و no-op است اگر bus حذف را پشتیبانی نکند.
        // در آینده با گسترش EventBus، حذف واقعی پیاده می‌شود.
    }

    /** @return list<EmittedEvent> */
    public function emitted(): array
    {
        return $this->emitted;
    }

    public function count(): int
    {
        return count($this->emitted);
    }

    public function clear(): void
    {
        $this->emitted = [];
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.event-emitter',
            version: '0.1.0',
            name: 'Event Emitter',
            persianName: 'صدورکنندهٔ رویداد',
            contract: 'EngineContract',
            layer: 2,
            phase: 1090,
            group: 'debug',
            profile: ['full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }

    private function assertType(string $event): void
    {
        if ($event === '' || !preg_match(self::TYPE_PATTERN, $event)) {
            EventEmitterEngineException::raise(
                'نوع رویداد نامعتبر — invalid event type: ' . $event,
                ['type' => $event],
            );
        }
    }
}
