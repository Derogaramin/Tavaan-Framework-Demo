<?php

declare(strict_types=1);

namespace Tavaan\Engines\ErrorBag;

final class ErrorBagEngineFactory
{
    public static function create(): ErrorBagEngine
    {
        return new ErrorBagEngine();
    }
}
