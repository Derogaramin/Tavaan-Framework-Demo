<?php

declare(strict_types=1);

namespace Tavaan\Engines\SoftDelete;

final class SoftDeleteEngineFactory
{
    public static function create(): SoftDeleteEngine
    {
        return new SoftDeleteEngine();
    }
}
