<?php

declare(strict_types=1);

namespace Tavaan\Engines\UrlGenerator;

final class UrlGeneratorEngineFactory
{
    public static function create(): UrlGeneratorEngine
    {
        return new UrlGeneratorEngine();
    }
}
