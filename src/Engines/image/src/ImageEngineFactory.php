<?php

declare(strict_types=1);

namespace Tavaan\Engines\Image;

final class ImageEngineFactory
{
    public static function create(): ImageEngine
    {
        return new ImageEngine();
    }
}
