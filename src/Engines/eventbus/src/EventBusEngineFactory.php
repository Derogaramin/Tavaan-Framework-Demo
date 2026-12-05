<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventBus;

final class EventBusEngineFactory
{
    public static function create(): EventBusEngine
    {
        return new EventBusEngine();
    }
}
