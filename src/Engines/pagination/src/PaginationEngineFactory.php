<?php

declare(strict_types=1);

namespace Tavaan\Engines\Pagination;

final class PaginationEngineFactory
{
    public static function create(): PaginationEngine
    {
        return new PaginationEngine();
    }
}
