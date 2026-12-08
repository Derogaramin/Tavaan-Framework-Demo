<?php

declare(strict_types=1);

namespace Tavaan\Engines\Preload;

use Tavaan\Engines\Config;
use Tavaan\Engines\File\FileEngine;

final class PreloadEngineFactory
{
    public static function create(?Config $config = null, ?FileEngine $file = null): PreloadEngine
    {
        return new PreloadEngine($config, $file);
    }
}
