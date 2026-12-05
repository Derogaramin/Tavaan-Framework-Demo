<?php

declare(strict_types=1);

namespace Tavaan\Engines\Stream;

final class StreamEngineFactory
{
    public static function create(): StreamEngine
    {
        return new StreamEngine();
    }
}
