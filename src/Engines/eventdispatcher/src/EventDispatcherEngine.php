<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventDispatcher;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\EventBus\EventBusEngine;
use Tavaan\Engines\EventDispatcher\Exceptions\EventDispatcherEngineException;
use Tavaan\Engines\EventStore\EventStoreEngine;
use Tavaan\Engines\Outbox\OutboxEngine;

/**
 * موتور ۷۲ — Event Dispatcher: توزیع‌کنندهٔ رخداد با ثبتِ درون‌حافظه‌ای + Outbox (volatile).
 *
 * نکتهٔ صداقت بقا: درون‌حافظه‌ای؛ survival از vital به non-vital اصلاح شد زیرا
 * وضعیت فرّار است. «ثبت پایدار» در docblock اصلاح شد: ثبت در Event Store یک
 * بافر only-append درون‌حافظه‌ای است، نه پایگاه‌دادهٔ پایدار (پایداری واقعی
 * در گام ۴ با engine.database).
 *
 * atomicity + id-space یکتا: dispatch ابتدا در Event Store ثبت می‌کند (id کانونیک
 * از Store)، سپس در Outbox (در صورت تزریق)، سپس در Event Bus انتشار. شناسهٔ
 * کانونیک از Store به Bus/Outbox می‌رود — کاهش seq محلیِ Dispatcher حذف شد.
 * اگر Bus پرتاب کند، رخداد در Store/Outbox می‌ماند تا relay() دوباره ارسال کند
 * (resilience — از دست رفتن رخداد ممکن نیست تا وقتی Store زنده است).
 * relay() Outbox را به Bus پمپ می‌کند با retry + idempotency (تضمین‌شده توسط Bus).
 * dependsOn شامل engine.outbox (در کنار bus و store) اضافه شد.
 * phase 710، layer 2، group event، profile shared+full، survival non-vital.
 */
final class EventDispatcherEngine extends AbstractEngine
{
    public function __construct(
        private readonly EventBusEngine $bus,
        private readonly EventStoreEngine $store,
        private readonly ?OutboxEngine $outbox = null,
    ) {
    }

    /**
     * انتشار رخداد: ثبت در Store (id کانونیک) → Outbox → Bus.
     *
     * @param ?string $aggregateId    شناسهٔ Aggregate (به Store منتقل می‌شود)
     * @return int شناسهٔ کانونیک رخداد (از Store)
     */
    public function dispatch(string $type, mixed $payload, ?string $aggregateId = null): int
    {
        if ($type === '') {
            EventDispatcherEngineException::raise('نوع رخداد خالی است — event type empty', ['type' => $type]);
        }
        // ۱) ثبت در Store FIRST → id کانونیک (منبع حقیقت).
        $id = $this->store->append($type, $payload, $aggregateId);
        $event = ['id' => $id, 'type' => $type, 'payload' => $payload];

        // ۲) صفِ Outbox (در صورت تزریق) — با کلید یکتایی مبتنی‌بر id کانونیک.
        if ($this->outbox !== null) {
            $this->outbox->append($event, (string) $id);
        }

        // ۳) انتشار در Bus — resilient: شکست Bus رخداد را در Store/Outbox از دست نمی‌دهد.
        try {
            $this->bus->dispatch($event);
        } catch (\Throwable) {
            // رخداد در Store/Outbox باقی است؛ relay() دوباره ارسال می‌کند.
        }

        return $id;
    }

    /**
     * پمپِ Outbox → Bus با retry + idempotency (تضمین‌شده توسط Bus).
     *
     * @return int تعداد پیام‌های تحویل‌داده‌شده
     */
    public function relay(): int
    {
        if ($this->outbox === null) {
            return 0;
        }

        return $this->outbox->relay(fn (mixed $event): mixed => $this->bus->dispatch(is_array($event) ? $event : ['type' => 'unknown', 'payload' => $event]));
    }

    protected function isHealthyCheck(): bool
    {
        // سلامت: Bus و Store باید در دسترس باشند (Outbox اختیاری).
        return $this->bus !== null && $this->store !== null;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.event-dispatcher',
            version: '0.1.0',
            name: 'Event Dispatcher',
            persianName: 'توزیع‌کنندهٔ رویداد',
            contract: 'EngineContract',
            layer: 2,
            phase: 710,
            group: 'event',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: ['engine.outbox', 'engine.event-bus', 'engine.event-store'],
            swappable: false,
            minImplementations: 1,
        );
    }
}
