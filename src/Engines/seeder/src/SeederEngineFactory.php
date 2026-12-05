<?php

declare(strict_types=1);

namespace Tavaan\Engines\Seeder;

final class SeederEngineFactory
{
    public static function create(): SeederEngine
    {
        return new SeederEngine();
    }
}
