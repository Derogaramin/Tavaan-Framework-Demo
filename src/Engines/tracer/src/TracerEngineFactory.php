<?php

declare(strict_types=1);

namespace Tavaan\Engines\Tracer;

final class TracerEngineFactory
{
    public static function create(): TracerEngine
    {
        return new TracerEngine();
    }
}
