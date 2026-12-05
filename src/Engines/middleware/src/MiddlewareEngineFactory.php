<?php

declare(strict_types=1);

namespace Tavaan\Engines\Middleware;

final class MiddlewareEngineFactory
{
    public static function create(): MiddlewareEngine
    {
        return new MiddlewareEngine();
    }
}
