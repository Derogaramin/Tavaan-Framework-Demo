<?php

declare(strict_types=1);

namespace Tavaan\Engines\Clock;

/**
 * کارخانهٔ موتور ساعت.
 */
final class ClockEngineFactory
{
    public static function create(): ClockEngine
    {
        return new ClockEngine();
    }
}
