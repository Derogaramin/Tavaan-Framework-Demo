<?php

declare(strict_types=1);

namespace Tavaan\Engines\RelationshipManager;

use Tavaan\Engines\OrmCore\OrmCoreEngineFactory;

/**
 * کارخانهٔ RelationshipManagerEngine — OrmCoreEngine می‌سازد و تزریق می‌کند.
 */
final class RelationshipManagerEngineFactory
{
    public static function create(): RelationshipManagerEngine
    {
        $orm = OrmCoreEngineFactory::create();
        $engine = new RelationshipManagerEngine($orm);
        $engine->register();
        $engine->boot();

        return $engine;
    }
}
