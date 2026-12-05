<?php

declare(strict_types=1);

namespace Tavaan\Engines\Collection;

final class CollectionEngineFactory
{
    public static function create(): CollectionEngine
    {
        return new CollectionEngine();
    }
}
