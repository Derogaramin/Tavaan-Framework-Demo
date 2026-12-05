<?php

declare(strict_types=1);

namespace Tavaan\Engines\IdentityMap;

final class IdentityMapEngineFactory
{
    public static function create(): IdentityMapEngine
    {
        return new IdentityMapEngine();
    }
}
