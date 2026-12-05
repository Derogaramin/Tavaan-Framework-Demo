<?php

declare(strict_types=1);

namespace Tavaan\Engines\Debug;

final class DebugEngineFactory
{
    public static function create(): DebugEngine
    {
        return new DebugEngine();
    }
}
