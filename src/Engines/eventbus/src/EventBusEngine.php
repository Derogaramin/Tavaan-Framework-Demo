<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventBus;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\EventBus\Exceptions\EventBusEngineException;

/**
 * موتور ۷۱ — Event Bus: گذار رویداد با ترتیب، idempotency و ایزولاسیون خطا (volatile).
 *
 * نکتهٔ صداقت بقا: درون‌حافظه‌ای (آرایهٔ PHP)؛ survival از vital به non-vital
 * اصلاح شد زیرا پس از پایان فرایند هیچ‌چیز بازمانده نمی‌شود — «vital» برای
 * موتوری که وضعیتش فرّار است نادرست بود.
 *
 * شنوندگان به‌ترتیب ثبت اجرا می‌شوند (ordering deterministic). یک شنوندهٔ
 * پرتاب‌کنندهٔ استثنا بقیه را متوقف نمی‌کند — خطاها جمع و از طریق
 * lastFailures() در دسترس می‌شوند (exception isolation).
 * بازارسال همان شناسهٔ رخداد → بدون اجرای دوباره (idempotency)؛ نگاشت
 * dispatched محدود به آخرین ۱۰۰ هزار شناسه (LRU ring) — رشد نامحدود نیست.
 * reentrant dispatch از همان type در حین انتشار → skip (recursion guard).
 * شناسه‌های خودکار پیشوند auto- می‌گیرند تا با شناسه‌های عددی فراخوان
 * تصادف نکنند.
 * phase 700، layer 2، group event، profile shared+full، survival non-vital.
 */
final class EventBusEngine extends AbstractEngine
{
    private const DISPATCHED_CAP = 100000;

    /** @var array<string, list<callable>> */
    private array $listeners = [];

    /** @var array<string, true> شناسهٔ رخدادهای پیش‌تر انتشار یافته (LRU ring) */
    private array $dispatched = [];

    private int $autoSeq = 0;

    /** @var list<array<string, mixed>> خطاهای آخرین انتشار */
    private array $lastFailures = [];

    /** @var array<string, true> typeهای در حال انتشار (recursion guard) */
    private array $dispatching = [];

    public function listen(string $type, callable $listener): void
    {
        $this->listeners[$type][] = $listener;
    }

    /**
     * @param array{id?: int|string, type: string, payload?: mixed} $event
     */
    public function dispatch(array $event): void
    {
        $type = $event['type'] ?? null;
        if (!is_string($type) || $type === '') {
            EventBusEngineException::raise('نوع رخداد خالی است — event type empty', ['type' => $type]);
        }
        // شناسهٔ یکتا: اگر فراخوان نداد، خودکار با پیشوند auto- (تصادف‌ناپذیر).
        $rawId = $event['id'] ?? null;
        $id = $rawId === null ? 'auto-' . (++$this->autoSeq) : (string) $rawId;

        if (isset($this->dispatched[$id])) {
            return; // idempotent: بازارسال همان شناسه اجرا نمی‌کند
        }
        // recursion guard: reentrant dispatch از همان type در حین انتشار → skip.
        if (isset($this->dispatching[$type])) {
            return;
        }
        $this->rememberDispatched($id);
        $this->dispatching[$type] = true;
        $this->lastFailures = [];
        try {
            $this->invokeListeners($type, $event, $id);
        } finally {
            unset($this->dispatching[$type]);
        }
    }

    /** اجرای شنوندگان با ایزولاسیون خطا. */
    private function invokeListeners(string $type, array $event, string $id): void
    {
        foreach ($this->listeners[$type] ?? [] as $index => $listener) {
            try {
                $listener($event);
            } catch (\Throwable $e) {
                $this->lastFailures[] = [
                    'type' => $type,
                    'id' => $id,
                    'listenerIndex' => $index,
                    'exceptionClass' => $e::class,
                    'code' => $e->getCode(),
                    'message' => $this->truncate($e->getMessage()),
                ];
                // ادامه به شنوندهٔ بعدی — یک خطا بقیه را متوقف نمی‌کند
            }
        }
    }

    /** @return list<array<string, mixed>> خطاهای آخرین dispatch */
    public function lastFailures(): array
    {
        return $this->lastFailures;
    }

    public function listenerCount(string $type): int
    {
        return count($this->listeners[$type] ?? []);
    }

    /** ثبت شناسه در LRU ring با سقف DISPATCHED_CAP. */
    private function rememberDispatched(string $id): void
    {
        $this->dispatched[$id] = true;
        if (count($this->dispatched) > self::DISPATCHED_CAP) {
            // حذف ۱۰٪ قدیمی‌ترین برای پرهیز از shiftِ هر بار
            $drop = (int) (self::DISPATCHED_CAP / 10);
            $keys = array_keys($this->dispatched);
            for ($i = 0; $i < $drop; $i++) {
                unset($this->dispatched[$keys[$i]]);
            }
        }
    }

    private function truncate(string $text, int $limit = 200): string
    {
        return strlen($text) > $limit ? substr($text, 0, $limit) . '…' : $text;
    }

    protected function isHealthyCheck(): bool
    {
        return is_array($this->listeners);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.event-bus',
            version: '0.1.0',
            name: 'Event Bus',
            persianName: 'گذار رویداد',
            contract: 'EngineContract',
            layer: 2,
            phase: 700,
            group: 'event',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
