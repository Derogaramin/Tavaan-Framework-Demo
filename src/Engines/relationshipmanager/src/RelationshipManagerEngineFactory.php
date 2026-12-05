<?php

declare(strict_types=1);

namespace Tavaan\Engines\RelationshipManager;

final class RelationshipManagerEngineFactory
{
    public static function create(): RelationshipManagerEngine
    {
        return new RelationshipManagerEngine();
    }
}
