<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventStore;

final class EventStoreEngineFactory
{
    public static function create(): EventStoreEngine
    {
        return new EventStoreEngine();
    }
}
