<?php

declare(strict_types=1);

namespace Tavaan\Engines\Database;

final class DatabaseEngineFactory
{
    public static function create(): DatabaseEngine
    {
        return new DatabaseEngine();
    }
}
