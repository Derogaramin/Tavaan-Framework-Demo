<?php

declare(strict_types=1);

namespace Tavaan\Engines\Archive;

final class ArchiveEngineFactory
{
    public static function create(): ArchiveEngine
    {
        return new ArchiveEngine();
    }
}
