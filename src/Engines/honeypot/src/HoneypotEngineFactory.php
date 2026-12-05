<?php

declare(strict_types=1);

namespace Tavaan\Engines\Honeypot;

final class HoneypotEngineFactory
{
    public static function create(): HoneypotEngine
    {
        return new HoneypotEngine();
    }
}
