<?php

declare(strict_types=1);

namespace Tavaan\Engines\Pagination;

/**
 * نمایهٔ متادیتای موتور Pagination — تغییرناپذیر.
 */
final readonly class PaginationProfile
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
        return new self('engine.pagination', '0.1.0', 'orm', 2, 360);
    }
}
