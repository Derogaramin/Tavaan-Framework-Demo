<?php

declare(strict_types=1);

namespace Tavaan\Engines\Hydrator;

final class HydratorEngineFactory
{
    public static function create(): HydratorEngine
    {
        return new HydratorEngine();
    }
}
