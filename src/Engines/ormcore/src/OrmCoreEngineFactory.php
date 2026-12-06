<?php

declare(strict_types=1);

namespace Tavaan\Engines\OrmCore;

use Tavaan\Engines\Database\DatabaseEngine;

/**
 * کارخانهٔ OrmCoreEngine — DatabaseEngine می‌سازد، بوت و تزریق.
 */
final class OrmCoreEngineFactory
{
    public static function create(): OrmCoreEngine
    {
        $database = new DatabaseEngine();
        $database->register();
        $database->boot();
        $engine = new OrmCoreEngine($database);
        $engine->register();
        $engine->boot();

        return $engine;
    }
}
