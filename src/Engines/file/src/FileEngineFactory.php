<?php

declare(strict_types=1);

namespace Tavaan\Engines\File;

final class FileEngineFactory
{
    public static function create(): FileEngine
    {
        return new FileEngine();
    }
}
