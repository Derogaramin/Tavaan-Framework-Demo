<?php

declare(strict_types=1);

namespace Tavaan\Engines\RelationshipManager;

/**
 * نمایهٔ متادیتای موتور Relationship Manager — تغییرناپذیر.
 */
final readonly class RelationshipManagerProfile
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
        return new self('engine.relationship-manager', '0.1.0', 'orm', 2, 310);
    }
}
