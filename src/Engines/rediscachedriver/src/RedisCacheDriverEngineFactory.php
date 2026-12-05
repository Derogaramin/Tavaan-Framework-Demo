<?php

declare(strict_types=1);

namespace Tavaan\Engines\RedisCacheDriver;

final class RedisCacheDriverEngineFactory
{
    public static function create(): RedisCacheDriverEngine
    {
        return new RedisCacheDriverEngine();
    }
}
