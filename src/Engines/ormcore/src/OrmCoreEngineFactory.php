<?php

declare(strict_types=1);

namespace Tavaan\Engines\OrmCore;

final class OrmCoreEngineFactory
{
    public static function create(): OrmCoreEngine
    {
        return new OrmCoreEngine();
    }
}
