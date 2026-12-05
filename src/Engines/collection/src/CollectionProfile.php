<?php

declare(strict_types=1);

namespace Tavaan\Engines\Collection;

/**
 * نمایهٔ متادیتای موتور Collection — تغییرناپذیر.
 */
final readonly class CollectionProfile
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
        return new self('engine.collection', '0.1.0', 'orm', 0, 350);
    }
}
