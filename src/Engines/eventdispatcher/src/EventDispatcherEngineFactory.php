<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventDispatcher;

final class EventDispatcherEngineFactory
{
    public static function create(): EventDispatcherEngine
    {
        return new EventDispatcherEngine();
    }
}
