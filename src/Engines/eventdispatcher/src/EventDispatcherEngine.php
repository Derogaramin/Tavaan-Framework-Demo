<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventDispatcher;
use Tavaan\Engines\EventBus\EventBusEngine;
use Tavaan\Engines\EventStore\EventStoreEngine;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۷۲ — Event Dispatcher: توزیع‌کنندهٔ رخداد با ثبت پایدار.
 *
 * dispatch: ابتدا در Event Store ثبت (پایداری)، سپس در Event Bus انتشار
 * (با idempotency و ترتیب Bus). وابستگی: engine.event-bus، engine.event-store.
 * phase 710، layer 2، group event، profile shared+full، survival vital.
 */
final class EventDispatcherEngine extends AbstractEngine
{
    private int $seq = 0;

    public function __construct(
        private readonly EventBusEngine $bus,
        private readonly EventStoreEngine $store,
    ) {
    }

    public function dispatch(string $type, mixed $payload): int
    {
        $id = ++$this->seq;
        $this->store->append($type, $payload);
        $this->bus->dispatch(['id' => $id, 'type' => $type, 'payload' => $payload]);

        return $id;
    }

    protected function isHealthyCheck(): bool
    {
        return true;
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
            survival: 'vital',
            dependsOn: ['engine.event-bus', 'engine.event-store'],
            swappable: false,
            minImplementations: 1,
        );
    }
}
