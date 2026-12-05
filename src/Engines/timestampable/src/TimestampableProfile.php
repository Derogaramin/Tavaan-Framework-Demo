<?php

declare(strict_types=1);

namespace Tavaan\Engines\Timestampable;

/**
 * نمایهٔ متادیتای موتور Timestampable — تغییرناپذیر.
 */
final readonly class TimestampableProfile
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
        return new self('engine.timestampable', '0.1.0', 'orm', 2, 340);
    }
}
