<?php

declare(strict_types=1);

namespace Tavaan\Engines\FileSessionDriver;

final class FileSessionDriverEngineFactory
{
    public static function create(): FileSessionDriverEngine
    {
        return new FileSessionDriverEngine();
    }
}
