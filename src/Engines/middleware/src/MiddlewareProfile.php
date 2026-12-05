<?php

declare(strict_types=1);

namespace Tavaan\Engines\Middleware;

/**
 * نمایهٔ متادیتای موتور Middleware — تغییرناپذیر.
 */
final readonly class MiddlewareProfile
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
        return new self('engine.middleware', '0.1.0', 'presentation', 2, 520);
    }
}
