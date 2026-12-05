<?php

declare(strict_types=1);

namespace Tavaan\Engines\Router;

final class RouterEngineFactory
{
    public static function create(): RouterEngine
    {
        return new RouterEngine();
    }
}
