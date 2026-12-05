<?php

declare(strict_types=1);

namespace Tavaan\Engines\Auth;

final class AuthEngineFactory
{
    public static function create(): AuthEngine
    {
        return new AuthEngine();
    }
}
