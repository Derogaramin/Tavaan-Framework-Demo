<?php

declare(strict_types=1);

namespace Tavaan\Engines\DeprecationGuard;

final class DeprecationGuardEngineFactory
{
    public static function create(): DeprecationGuardEngine
    {
        return new DeprecationGuardEngine();
    }
}
