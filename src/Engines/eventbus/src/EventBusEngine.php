<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventBus;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۷۱ — Event Bus: گذار رویداد با ترتیب و idempotency (DoD #۴).
 *
 * شنوندگان به‌ترتیب ثبت اجرا می‌شوند (ordering deterministic).
 * بازارسال همان شناسهٔ رخداد → بدون اجرای دوباره (idempotency).
 * phase 700، layer 2، group event، profile shared+full، survival vital.
 */
final class EventBusEngine extends AbstractEngine
{
    /** @var array<string, list<callable>> */
    private array $listeners = [];

    /** @var array<int, true> شناسهٔ رخدادهای پیش‌تر انتشار یافته */
    private array $dispatched = [];

    private int $seq = 0;

    public function listen(string $type, callable $listener): void
    {
        $this->listeners[$type][] = $listener;
    }

    /** @param array{id?: int, type: string, payload: mixed} $event */
    public function dispatch(array $event): void
    {
        $id = $event['id'] ?? ++$this->seq;
        if (isset($this->dispatched[$id])) {
            return; // idempotent: بازارسال همان شناسه اجرا نمی‌کند
        }
        $this->dispatched[$id] = true;
        $type = $event['type'];
        foreach ($this->listeners[$type] ?? [] as $listener) {
            $listener($event);
        }
    }

    public function listenerCount(string $type): int
    {
        return count($this->listeners[$type] ?? []);
    }

    protected function isHealthyCheck(): bool
    {
        return true;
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
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
