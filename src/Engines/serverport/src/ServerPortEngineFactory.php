<?php

declare(strict_types=1);

namespace Tavaan\Engines\ServerPort;

use Tavaan\Engines\Config;

final class ServerPortEngineFactory
{
    public static function create(?string $host = null, ?int $port = null, ?Config $config = null): ServerPortEngine
    {
        return new ServerPortEngine(
            $host ?? '127.0.0.1',
            $port ?? 8000,
            $config,
        );
    }
}
