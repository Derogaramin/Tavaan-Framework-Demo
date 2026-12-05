<?php

declare(strict_types=1);

namespace Tavaan\Engines\Timestampable;

final class TimestampableEngineFactory
{
    public static function create(): TimestampableEngine
    {
        return new TimestampableEngine();
    }
}
