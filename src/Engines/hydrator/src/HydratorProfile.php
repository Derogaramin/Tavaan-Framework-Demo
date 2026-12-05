<?php

declare(strict_types=1);

namespace Tavaan\Engines\Hydrator;

/**
 * نمایهٔ متادیتای موتور Hydrator — تغییرناپذیر.
 */
final readonly class HydratorProfile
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
        return new self('engine.hydrator', '0.1.0', 'orm', 2, 280);
    }
}
