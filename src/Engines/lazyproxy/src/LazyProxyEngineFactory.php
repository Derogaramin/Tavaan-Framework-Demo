<?php

declare(strict_types=1);

namespace Tavaan\Engines\LazyProxy;

final class LazyProxyEngineFactory
{
    public static function create(): LazyProxyEngine
    {
        return new LazyProxyEngine();
    }
}
