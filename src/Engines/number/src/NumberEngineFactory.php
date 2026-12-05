<?php

declare(strict_types=1);

namespace Tavaan\Engines\Number;

final class NumberEngineFactory
{
    public static function create(): NumberEngine
    {
        return new NumberEngine();
    }
}
