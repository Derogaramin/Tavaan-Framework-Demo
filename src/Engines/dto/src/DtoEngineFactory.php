<?php

declare(strict_types=1);

namespace Tavaan\Engines\Dto;

final class DtoEngineFactory
{
    public static function create(): DtoEngine
    {
        return new DtoEngine();
    }
}
