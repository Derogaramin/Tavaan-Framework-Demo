<?php

declare(strict_types=1);

namespace Tavaan\Engines\RateLimit;

final class RateLimitEngineFactory
{
    public static function create(): RateLimitEngine
    {
        return new RateLimitEngine();
    }
}
