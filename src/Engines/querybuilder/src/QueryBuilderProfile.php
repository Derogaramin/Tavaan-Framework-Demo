<?php

declare(strict_types=1);

namespace Tavaan\Engines\QueryBuilder;

/**
 * نمایهٔ متادیتای موتور Query Builder — تغییرناپذیر.
 */
final readonly class QueryBuilderProfile
{
    public function __construct(
        public string $id,
        public string $version,
        public string $group,
        public int $layer,
        public int $phase,
    ) {
    }

    public static function fromManifest(): self
    {
        return new self('engine.query-builder', '0.1.0', 'persistence', 2, 210);
    }
}
