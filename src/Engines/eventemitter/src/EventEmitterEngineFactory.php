<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventEmitter;

final class EventEmitterEngineFactory
{
    public static function create(): EventEmitterEngine
    {
        return new EventEmitterEngine();
    }
}
