<?php

declare(strict_types=1);

namespace Tavaan\Engines\Database;

/**
 * نمایهٔ متادیتای موتور Database — تغییرناپذیر.
 */
final readonly class DatabaseProfile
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
        return new self('engine.database', '0.1.0', 'persistence', 2, 200);
    }
}
