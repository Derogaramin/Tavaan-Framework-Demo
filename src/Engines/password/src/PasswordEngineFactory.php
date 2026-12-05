<?php

declare(strict_types=1);

namespace Tavaan\Engines\Password;

final class PasswordEngineFactory
{
    public static function create(): PasswordEngine
    {
        return new PasswordEngine();
    }
}
