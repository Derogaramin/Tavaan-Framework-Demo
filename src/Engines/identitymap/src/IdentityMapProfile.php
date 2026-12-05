<?php

declare(strict_types=1);

namespace Tavaan\Engines\IdentityMap;

/**
 * نمایهٔ متادیتای موتور Identity Map — تغییرناپذیر.
 */
final readonly class IdentityMapProfile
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
        return new self('engine.identity-map', '0.1.0', 'orm', 2, 290);
    }
}
