<?php

declare(strict_types=1);

namespace Tavaan\Engines\Repository;

final class RepositoryEngineFactory
{
    public static function create(): RepositoryEngine
    {
        return new RepositoryEngine();
    }
}
