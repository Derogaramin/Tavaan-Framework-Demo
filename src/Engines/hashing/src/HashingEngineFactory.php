<?php

declare(strict_types=1);

namespace Tavaan\Engines\Hashing;

final class HashingEngineFactory
{
    public static function create(): HashingEngine
    {
        return new HashingEngine();
    }
}
