<?php

declare(strict_types=1);

namespace Tavaan\Engines\Request;

final class RequestEngineFactory
{
    public static function create(): RequestEngine
    {
        return new RequestEngine();
    }
}
