<?php

declare(strict_types=1);

namespace Tavaan\Engines\ServerPort;

final class ServerPortEngineFactory
{
    public static function create(): ServerPortEngine
    {
        return new ServerPortEngine();
    }
}
