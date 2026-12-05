<?php

declare(strict_types=1);

namespace Tavaan\Engines\Ulid;

final class UlidEngineFactory
{
    public static function create(): UlidEngine
    {
        return new UlidEngine();
    }
}
