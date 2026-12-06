<?php

declare(strict_types=1);

namespace Tavaan\Engines\Stream;

use Tavaan\Engines\File\FileEngine;

final class StreamEngineFactory
{
    public static function create(): StreamEngine
    {
        return new StreamEngine(new FileEngine());
    }
}
