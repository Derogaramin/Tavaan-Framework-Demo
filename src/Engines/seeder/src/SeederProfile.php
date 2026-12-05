<?php

declare(strict_types=1);

namespace Tavaan\Engines\Seeder;

/**
 * نمایهٔ متادیتای موتور Seeder — تغییرناپذیر.
 */
final readonly class SeederProfile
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
        return new self('engine.seeder', '0.1.0', 'persistence', 2, 260);
    }
}
