<?php

declare(strict_types=1);

namespace Tavaan\Engines\ConnectionPool;

/**
 * نمایهٔ متادیتای موتور Connection Pool — تغییرناپذیر.
 */
final readonly class ConnectionPoolProfile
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
        return new self('engine.connection-pool', '0.1.0', 'persistence', 2, 250);
    }
}
