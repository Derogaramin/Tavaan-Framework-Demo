<?php

declare(strict_types=1);

namespace Tavaan\Engines\EntityFactory;

use Tavaan\Engines\Hydrator\HydratorEngine;

/**
 * کارخانهٔ EntityFactoryEngine — HydratorEngine می‌سازد و تزریق می‌کند.
 */
final class EntityFactoryEngineFactory
{
    public static function create(): EntityFactoryEngine
    {
        $hydrator = new HydratorEngine();
        $hydrator->register();
        $hydrator->boot();
        $engine = new EntityFactoryEngine($hydrator);
        $engine->register();
        $engine->boot();

        return $engine;
    }
}
