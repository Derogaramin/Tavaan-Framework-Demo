<?php

declare(strict_types=1);

namespace Tavaan\Engines\Date;

final class DateEngineFactory
{
    public static function create(): DateEngine
    {
        return new DateEngine();
    }
}
