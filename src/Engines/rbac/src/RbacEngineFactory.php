<?php

declare(strict_types=1);

namespace Tavaan\Engines\Rbac;

final class RbacEngineFactory
{
    public static function create(): RbacEngine
    {
        return new RbacEngine();
    }
}
