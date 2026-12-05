<?php

declare(strict_types=1);

namespace Tavaan\Engines\MemoryCacheDriver;

final class MemoryCacheDriverEngineFactory
{
    public static function create(): MemoryCacheDriverEngine
    {
        return new MemoryCacheDriverEngine();
    }
}
