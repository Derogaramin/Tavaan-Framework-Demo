<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventDispatcher;

use Tavaan\Engines\EventBus\EventBusEngine;
use Tavaan\Engines\EventStore\EventStoreEngine;
use Tavaan\Engines\Outbox\OutboxEngine;

/**
 * کارخانهٔ EventDispatcher — بوت و تزریقِ EventBus + EventStore + Outbox.
 *
 * رفع ①: پیش‌تر create() با new EventDispatcherEngine() بدون آرگومان فراخوانی
 * می‌شد که سازنده (نیازمند Bus + Store) → TypeError می‌داد. اکنون هر سه
 * وابستگی ساخته، register و boot می‌شوند و تزریق می‌گردند.
 */
final class EventDispatcherEngineFactory
{
    public static function create(): EventDispatcherEngine
    {
        $bus = new EventBusEngine();
        $bus->register();
        $bus->boot();

        $store = new EventStoreEngine();
        $store->register();
        $store->boot();

        $outbox = new OutboxEngine();
        $outbox->register();
        $outbox->boot();

        return new EventDispatcherEngine($bus, $store, $outbox);
    }
}
