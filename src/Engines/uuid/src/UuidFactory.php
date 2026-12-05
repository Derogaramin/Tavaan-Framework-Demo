<?php

declare(strict_types=1);

namespace Tavaan\Engines\Uuid;

final class UuidFactory
{
    public static function create(): UuidEngine
    {
        return new UuidEngine();
    }
}
