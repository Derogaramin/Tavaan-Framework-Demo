<?php

declare(strict_types=1);

namespace Tavaan\Engines\ConnectionPool;

final class ConnectionPoolEngineFactory
{
    public static function create(): ConnectionPoolEngine
    {
        return new ConnectionPoolEngine();
    }
}
