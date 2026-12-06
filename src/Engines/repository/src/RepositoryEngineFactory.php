<?php

declare(strict_types=1);

namespace Tavaan\Engines\Repository;

use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\OrmCore\OrmCoreEngine;

/**
 * کارخانهٔ RepositoryEngine — OrmCoreEngine (و DatabaseEngine آن) را می‌سازد، بوت و تزریق.
 */
final class RepositoryEngineFactory
{
    public static function create(): RepositoryEngine
    {
        $database = new DatabaseEngine();
        $database->register();
        $database->boot();
        $orm = new OrmCoreEngine($database);
        $orm->register();
        $orm->boot();
        $engine = new RepositoryEngine($orm);
        $engine->register();
        $engine->boot();

        return $engine;
    }
}
