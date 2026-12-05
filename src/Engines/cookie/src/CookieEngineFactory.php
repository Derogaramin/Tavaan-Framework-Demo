<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cookie;

final class CookieEngineFactory
{
    public static function create(): CookieEngine
    {
        return new CookieEngine();
    }
}
