<?php

declare(strict_types=1);

namespace Tavaan\Engines\Json;

final class JsonEngineFactory
{
    public static function create(): JsonEngine
    {
        return new JsonEngine();
    }
}
