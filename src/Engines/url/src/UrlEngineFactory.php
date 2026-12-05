<?php

declare(strict_types=1);

namespace Tavaan\Engines\Url;

final class UrlEngineFactory
{
    public static function create(): UrlEngine
    {
        return new UrlEngine();
    }
}
