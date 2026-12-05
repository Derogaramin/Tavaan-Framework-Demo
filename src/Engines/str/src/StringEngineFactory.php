<?php

declare(strict_types=1);

namespace Tavaan\Engines\Str;

final class StringEngineFactory
{
    public static function create(): StringEngine
    {
        return new StringEngine();
    }
}
