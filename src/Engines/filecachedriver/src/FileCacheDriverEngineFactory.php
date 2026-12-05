<?php

declare(strict_types=1);

namespace Tavaan\Engines\FileCacheDriver;

final class FileCacheDriverEngineFactory
{
    public static function create(): FileCacheDriverEngine
    {
        return new FileCacheDriverEngine();
    }
}
