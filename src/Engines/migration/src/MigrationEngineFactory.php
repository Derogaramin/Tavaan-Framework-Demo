<?php

declare(strict_types=1);

namespace Tavaan\Engines\Migration;

final class MigrationEngineFactory
{
    public static function create(): MigrationEngine
    {
        return new MigrationEngine();
    }
}
