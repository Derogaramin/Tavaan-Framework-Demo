<?php

declare(strict_types=1);

namespace Tavaan\Engines\SchemaBuilder;

use Tavaan\Engines\Database\DatabaseEngine;

/**
 * کارخانهٔ SchemaBuilderEngine — DatabaseEngine می‌سازد، بوت و تزریق.
 */
final class SchemaBuilderEngineFactory
{
    public static function create(): SchemaBuilderEngine
    {
        $database = new DatabaseEngine();
        $database->register();
        $database->boot();
        $engine = new SchemaBuilderEngine($database);
        $engine->register();
        $engine->boot();

        return $engine;
    }
}
