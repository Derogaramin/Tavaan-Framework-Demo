<?php

declare(strict_types=1);

namespace Tavaan\Engines\SchemaBuilder;

final class SchemaBuilderEngineFactory
{
    public static function create(): SchemaBuilderEngine
    {
        return new SchemaBuilderEngine();
    }
}
