<?php

declare(strict_types=1);

namespace Tavaan\Engines\QueryBuilder;

final class QueryBuilderEngineFactory
{
    public static function create(): QueryBuilderEngine
    {
        return new QueryBuilderEngine();
    }
}
