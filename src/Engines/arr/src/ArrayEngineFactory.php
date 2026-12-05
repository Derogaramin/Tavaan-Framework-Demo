<?php

declare(strict_types=1);

namespace Tavaan\Engines\Arr;

final class ArrayEngineFactory
{
    public static function create(): ArrayEngine
    {
        return new ArrayEngine();
    }
}
