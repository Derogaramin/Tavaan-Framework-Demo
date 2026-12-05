<?php

declare(strict_types=1);

namespace Tavaan\Engines\UnitOfWork;

final class UnitOfWorkEngineFactory
{
    public static function create(): UnitOfWorkEngine
    {
        return new UnitOfWorkEngine();
    }
}
