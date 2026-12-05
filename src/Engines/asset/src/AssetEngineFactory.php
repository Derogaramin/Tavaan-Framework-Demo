<?php

declare(strict_types=1);

namespace Tavaan\Engines\Asset;

final class AssetEngineFactory
{
    public static function create(): AssetEngine
    {
        return new AssetEngine();
    }
}
