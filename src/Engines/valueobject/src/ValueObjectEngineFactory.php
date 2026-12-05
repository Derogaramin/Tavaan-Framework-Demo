<?php

declare(strict_types=1);

namespace Tavaan\Engines\ValueObject;

final class ValueObjectEngineFactory
{
    public static function create(): ValueObjectEngine
    {
        return new ValueObjectEngine();
    }
}
