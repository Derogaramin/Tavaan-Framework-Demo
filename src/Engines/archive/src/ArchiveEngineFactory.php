<?php

declare(strict_types=1);

namespace Tavaan\Engines\Archive;

use Tavaan\Engines\File\FileEngine;

final class ArchiveEngineFactory
{
    public static function create(): ArchiveEngine
    {
        return new ArchiveEngine(new FileEngine());
    }
}
