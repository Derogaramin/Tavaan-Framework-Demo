<?php

declare(strict_types=1);

namespace Tavaan\Engines\Session;

final class SessionEngineFactory
{
    public static function create(): SessionEngine
    {
        return new SessionEngine();
    }
}
