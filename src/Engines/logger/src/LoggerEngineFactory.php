<?php

declare(strict_types=1);

namespace Tavaan\Engines\Logger;

final class LoggerEngineFactory
{
    public static function create(): LoggerEngine
    {
        return new LoggerEngine();
    }
}
