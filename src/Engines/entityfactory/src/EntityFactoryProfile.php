<?php

declare(strict_types=1);

namespace Tavaan\Engines\EntityFactory;

/**
 * نمایهٔ متادیتای موتور Entity Factory — تغییرناپذیر.
 */
final readonly class EntityFactoryProfile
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
        return new self('engine.entity-factory', '0.1.0', 'orm', 1, 380);
    }
}
