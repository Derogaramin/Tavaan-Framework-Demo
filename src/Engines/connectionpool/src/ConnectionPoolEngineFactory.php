<?php

declare(strict_types=1);

namespace Tavaan\Engines\ConnectionPool;

use Tavaan\Engines\Database\DatabaseEngine;

/**
 * کارخانهٔ ConnectionPoolEngine — DatabaseEngine می‌سازد، بوت و تزریق.
 *
 * استخر اتصال‌ها را از DatabaseConnection->createPdo() می‌سازد (نه PDO دستی).
 * پیش‌فرض‌ها: maxSize=4، idleTimeout=30s.
 */
final class ConnectionPoolEngineFactory
{
    public static function create(): ConnectionPoolEngine
    {
        $database = new DatabaseEngine();
        $database->register();
        $database->boot();
        $engine = new ConnectionPoolEngine($database);
        $engine->register();
        $engine->boot();

        return $engine;
    }
}
