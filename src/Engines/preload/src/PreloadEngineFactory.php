<?php

declare(strict_types=1);

namespace Tavaan\Engines\Preload;

final class PreloadEngineFactory
{
    public static function create(): PreloadEngine
    {
        return new PreloadEngine();
    }
}
