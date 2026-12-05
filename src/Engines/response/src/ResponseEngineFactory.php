<?php

declare(strict_types=1);

namespace Tavaan\Engines\Response;

final class ResponseEngineFactory
{
    public static function create(): ResponseEngine
    {
        return new ResponseEngine();
    }
}
