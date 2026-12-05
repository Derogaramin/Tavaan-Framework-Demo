<?php

declare(strict_types=1);

namespace Tavaan\Engines\EntityFactory;

final class EntityFactoryEngineFactory
{
    public static function create(): EntityFactoryEngine
    {
        return new EntityFactoryEngine();
    }
}
