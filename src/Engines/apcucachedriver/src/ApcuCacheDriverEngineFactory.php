<?php

declare(strict_types=1);

namespace Tavaan\Engines\ApcuCacheDriver;

final class ApcuCacheDriverEngineFactory
{
    public static function create(): ApcuCacheDriverEngine
    {
        return new ApcuCacheDriverEngine();
    }
}
